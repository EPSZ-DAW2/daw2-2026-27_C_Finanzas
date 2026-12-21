<?php

namespace app\controllers;

use Yii;
use app\models\Categoria;
use app\models\Grupo;
use app\models\Presupuesto;
use app\models\SimuladorForm;
use app\models\PresupuestoSearch;
use app\models\Registro;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Mantenimiento de Presupuestos por categoría (G2 · C2).
 *
 * Política de acceso (plan del Sprint 1, página 8):
 * - Cualquier usuario registrado gestiona sus presupuestos personales.
 * - Los presupuestos de grupo los ven los miembros activos (L, C o G) y los gestionan los gestores activos (G).
 * - admin NO tiene acceso automático a las finanzas ajenas.
 * - sysadmin tiene acceso global, y cada acceso a un presupuesto ajeno queda registrado en el log (Registro).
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
                        // El simulador es público: lo puede usar cualquier visitante sin iniciar sesión.
                        'actions' => ['simulador'],
                        'allow' => true,
                    ],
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
        $dataProvider->query->with(['categoria', 'grupo']);

        if (!$this->esSysadmin()) {
            $uid = Yii::$app->user->id;
            $dataProvider->query->andWhere(['or',
                ['presupuestos.usuario_id' => $uid, 'presupuestos.grupo_id' => null],
                ['presupuestos.grupo_id' => Presupuesto::idsGruposDelUsuario($uid) ?: [0]],
            ]);
        }

        // Tarjetas de resumen: se cuentan todos los presupuestos activos que el usuario puede ver
        // (sin aplicar los filtros del buscador).
        $visibles = Presupuesto::find()->with('categoria')->where(['activo' => 1]);
        if (!$this->esSysadmin()) {
            $uid = Yii::$app->user->id;
            $visibles->andWhere(['or',
                ['usuario_id' => $uid, 'grupo_id' => null],
                ['grupo_id' => Presupuesto::idsGruposDelUsuario($uid) ?: [0]],
            ]);
        }
        $resumen = ['activos' => 0, 'aviso' => 0, 'superado' => 0];
        foreach ($visibles->all() as $p) {
            if (!$p->estaVigente()) {
                continue;
            }
            $resumen['activos']++;
            $estado = $p->getEstadoConsumo();
            if (isset($resumen[$estado])) {
                $resumen[$estado]++;
            }
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'listaCategorias' => $this->listaCategorias(),
            'listaGruposVisibles' => $this->listaGrupos(false),
            'resumen' => $resumen,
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
        $this->comprobarAcceso($model, 'ver');

        return $this->render('view', [
            'model' => $model,
            'puedeEditar' => $model->puedeEditar(Yii::$app->user->id, $this->esSysadmin()),
        ]);
    }

    /**
     * Simulador público de presupuestos (no necesita iniciar sesión).
     * El visitante pone sus ingresos y el % para cada categoría y ve el reparto,
     * el ahorro y unas recomendaciones. No se guarda nada en la BD.
     * El formulario va por GET para que el resultado se pueda volver a abrir o compartir.
     * @return string
     */
    public function actionSimulador()
    {
        $model = new SimuladorForm();
        $calculado = $model->load($this->request->get()) && $model->validate();

        return $this->render('simulador', [
            'model' => $model,
            'calculado' => $calculado,
        ]);
    }

    /**
     * Alta de un presupuesto (personal o de un grupo que gestiona el usuario).
     * El dueño (usuario_id) es SIEMPRE el usuario conectado, aunque llegue otro valor en el POST.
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
     * El dueño (usuario_id) y el ámbito (grupo_id) NO se pueden cambiar al editar,
     * aunque se manipule el POST: se restauran los valores guardados.
     * @param int $id
     * @return string|\yii\web\Response
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $this->comprobarAcceso($model, 'editar');
        $usuarioOriginal = $model->usuario_id;
        $grupoOriginal = $model->grupo_id;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->usuario_id = $usuarioOriginal;
            $model->grupo_id = $grupoOriginal;
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Presupuesto modificado correctamente.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'listaCategorias' => $this->listaCategorias($model->getOldAttribute('categoria_id')),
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
        $this->comprobarAcceso($model, 'borrar');
        $model->delete();
        Yii::$app->session->setFlash('success', 'Presupuesto eliminado.');

        return $this->redirect(['index']);
    }

    // =====================================================================
    // Permisos
    // =====================================================================

    /** @return bool */
    protected function esSysadmin()
    {
        return Yii::$app->user->can('sysadmin');
    }

    /**
     * Comprueba el permiso sobre un presupuesto concreto. Si es un sysadmin accediendo a un
     * presupuesto ajeno, lo deja pasar pero lo registra en el log (acceso global auditable).
     * @param Presupuesto $model
     * @param string $accion 'ver', 'editar' o 'borrar'
     * @throws ForbiddenHttpException
     */
    protected function comprobarAcceso(Presupuesto $model, $accion)
    {
        $uid = Yii::$app->user->id;
        $permitidoNormal = $accion === 'ver' ? $model->puedeVer($uid) : $model->puedeEditar($uid);
        if ($permitidoNormal) {
            return;
        }
        if ($this->esSysadmin()) {
            Registro::registrar(Registro::CLASE_SEGURIDAD, 'presupuestos',
                "Acceso de sysadmin para $accion el presupuesto #{$model->id} (dueño #{$model->usuario_id}"
                . ($model->grupo_id ? ", grupo #{$model->grupo_id}" : '') . ').');
            return;
        }
        throw new ForbiddenHttpException('No tienes permiso para ' . $accion . ' este presupuesto.');
    }

    /**
     * Al crear, un presupuesto de grupo solo se puede poner en un grupo que el usuario gestiona (G activo).
     * @param Presupuesto $model
     * @return bool
     */
    protected function validarGrupo(Presupuesto $model)
    {
        if ($model->grupo_id === '') {
            $model->grupo_id = null;
        }
        if ($model->grupo_id !== null && !$this->esSysadmin()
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
     * Al editar, si la categoría actual del presupuesto está desactivada, se añade al final
     * marcada como desactivada para que el formulario no la pierda.
     * @param int|null $categoriaActual
     * @return array id => nombre
     */
    protected function listaCategorias($categoriaActual = null)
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
        if ($categoriaActual !== null && !isset($lista[$categoriaActual])) {
            $actual = Categoria::findOne($categoriaActual);
            if ($actual !== null) {
                $lista[$actual->id] = $actual->nombre . ' (desactivada)';
            }
        }
        return $lista;
    }

    /**
     * Grupos del usuario (todos si es sysadmin).
     * @param bool $soloGestion true = solo los grupos donde puede crear presupuestos (G)
     * @return array id => nombre
     */
    protected function listaGrupos($soloGestion)
    {
        $query = Grupo::find()->orderBy(['nombre' => SORT_ASC]);
        if (!$this->esSysadmin()) {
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
