<?php

namespace app\controllers;

use Yii;
use app\models\Categoria;
use app\models\Grupo;
use app\models\Presupuesto;
use app\models\PresupuestoSearch;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Mantenimiento de Presupuestos por categoría (G2 · C2).
 * - Cualquier usuario registrado gestiona sus presupuestos personales.
 * - Los presupuestos de grupo los ven los miembros activos y los gestionan los gestores del grupo (permiso G).
 * - admin y sysadmin ven y gestionan todos.
 */
class PresupuestoController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Listado de los presupuestos que el usuario puede ver, con su consumo.
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new PresupuestoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        if (!$this->esAdmin()) {
            $uid = Yii::$app->user->id;
            $dataProvider->query->andWhere(['or',
                ['presupuestos.usuario_id' => $uid, 'presupuestos.grupo_id' => null],
                ['presupuestos.grupo_id' => Presupuesto::idsGruposDelUsuario($uid) ?: [0]],
            ]);
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'listaCategorias' => $this->listaCategorias(),
            'listaGruposVisibles' => $this->listaGrupos(false),
        ]);
    }

    /**
     * Detalle de un presupuesto con su consumo del periodo actual.
     * @param int $id
     * @return string
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        if (!$this->puedeVer($model)) {
            throw new ForbiddenHttpException('No puedes ver este presupuesto.');
        }

        return $this->render('view', [
            'model' => $model,
            'puedeEditar' => $this->puedeEditar($model),
        ]);
    }

    /**
     * Alta de un presupuesto (personal o de un grupo que gestiona el usuario).
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Presupuesto();
        $model->loadDefaultValues();
        $model->usuario_id = Yii::$app->user->id;
        $model->fecha_inicio = date('Y-m-01');

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->usuario_id = Yii::$app->user->id;
            if ($this->validarGrupo($model) && $model->save()) {
                Yii::$app->session->setFlash('success', 'Presupuesto creado correctamente.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'listaCategorias' => $this->listaCategorias(),
            'listaGrupos' => $this->listaGrupos(true),
        ]);
    }

    /**
     * Modificación de un presupuesto.
     * @param int $id
     * @return string|\yii\web\Response
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        if (!$this->puedeEditar($model)) {
            throw new ForbiddenHttpException('No puedes modificar este presupuesto.');
        }

        if ($this->request->isPost && $model->load($this->request->post()) && $this->validarGrupo($model) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Presupuesto modificado correctamente.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'listaCategorias' => $this->listaCategorias(),
            'listaGrupos' => $this->listaGrupos(true),
        ]);
    }

    /**
     * Borrado de un presupuesto.
     * @param int $id
     * @return \yii\web\Response
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        if (!$this->puedeEditar($model)) {
            throw new ForbiddenHttpException('No puedes eliminar este presupuesto.');
        }
        $model->delete();
        Yii::$app->session->setFlash('success', 'Presupuesto eliminado.');

        return $this->redirect(['index']);
    }

    // =====================================================================
    // Permisos
    // =====================================================================

    /** @return bool */
    protected function esAdmin()
    {
        return Yii::$app->user->can('admin');
    }

    /**
     * Ver: admin, el dueño de un presupuesto personal o un miembro activo del grupo.
     * @param Presupuesto $model
     * @return bool
     */
    protected function puedeVer(Presupuesto $model)
    {
        if ($this->esAdmin()) {
            return true;
        }
        $uid = Yii::$app->user->id;
        if ($model->grupo_id === null) {
            return (int)$model->usuario_id === (int)$uid;
        }
        return in_array((int)$model->grupo_id, Presupuesto::idsGruposDelUsuario($uid), true);
    }

    /**
     * Editar o borrar: admin, el dueño de un presupuesto personal o un gestor (G) del grupo.
     * @param Presupuesto $model
     * @return bool
     */
    protected function puedeEditar(Presupuesto $model)
    {
        if ($this->esAdmin()) {
            return true;
        }
        $uid = Yii::$app->user->id;
        if ($model->grupo_id === null) {
            return (int)$model->usuario_id === (int)$uid;
        }
        return in_array((int)$model->grupo_id, Presupuesto::idsGruposDelUsuario($uid, true), true);
    }

    /**
     * Un presupuesto de grupo solo se puede poner en un grupo que el usuario gestiona.
     * @param Presupuesto $model
     * @return bool
     */
    protected function validarGrupo(Presupuesto $model)
    {
        if ($model->grupo_id === '' ) {
            $model->grupo_id = null;
        }
        if ($model->grupo_id !== null && !$this->esAdmin()
            && !in_array((int)$model->grupo_id, Presupuesto::idsGruposDelUsuario(Yii::$app->user->id, true), true)) {
            $model->addError('grupo_id', 'Solo puedes crear presupuestos en grupos que gestionas.');
            return false;
        }
        return true;
    }

    // =====================================================================
    // Listas para los desplegables
    // =====================================================================

    /**
     * Categorías de gasto activas, con las hijas debajo de su padre.
     * @return array id => nombre
     */
    protected function listaCategorias()
    {
        $lista = [];
        $principales = Categoria::find()->where(['categoria_id' => null, 'clase_movimiento_id' => Categoria::CLASE_GASTO, 'activa' => 1])
            ->orderBy(['nombre' => SORT_ASC])->all();
        foreach ($principales as $p) {
            $lista[$p->id] = $p->nombre;
            foreach ($p->getHijas()->andWhere(['activa' => 1])->orderBy(['nombre' => SORT_ASC])->all() as $h) {
                $lista[$h->id] = '— ' . $h->nombre;
            }
        }
        return $lista;
    }

    /**
     * Grupos del usuario (todos si es admin).
     * @param bool $soloGestion true = solo los grupos donde puede crear presupuestos
     * @return array id => nombre
     */
    protected function listaGrupos($soloGestion)
    {
        $query = Grupo::find()->orderBy(['nombre' => SORT_ASC]);
        if (!$this->esAdmin()) {
            $query->where(['id' => Presupuesto::idsGruposDelUsuario(Yii::$app->user->id, $soloGestion) ?: [0]]);
        }
        return ArrayHelper::map($query->all(), 'id', 'nombre');
    }

    /**
     * @param int $id
     * @return Presupuesto
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Presupuesto::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('El presupuesto solicitado no existe.');
    }
}
