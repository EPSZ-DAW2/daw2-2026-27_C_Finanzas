<?php

namespace app\controllers;

use Yii;
use app\models\Grupo;
use app\models\GrupoMiembro;
use app\models\GrupoSearch;
use app\models\Registro;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * CRUD de grupos compartidos.
 *
 * Quién puede hacer qué:
 *  - Ver el listado y un grupo: miembros activos (L, C o G). El sysadmin ve todos (queda en el registro).
 *  - Crear un grupo: usuarios con rol "gestor" (el sysadmin también, porque hereda de gestor).
 *    Quien lo crea queda como responsable y miembro Gestor (G).
 *  - Editar: miembros con permiso G del grupo, o el sysadmin.
 *  - Borrar: solo el responsable del grupo, o el sysadmin.
 *  - Notas de administración: solo admin y sysadmin.
 */
class GrupoController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['create'],
                        'allow' => true,
                        'roles' => ['gestor'],
                    ],
                    [
                        'actions' => ['index', 'view', 'update', 'delete'],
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
        ]);
    }

    /**
     * Listado de los grupos del usuario.
     */
    public function actionIndex()
    {
        $searchModel = new GrupoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Detalle de un grupo y lista de sus integrantes.
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $this->comprobarAcceso($model, 'ver');

        $miembros = new ActiveDataProvider([
            'query' => $model->getGruposMiembros()->with('usuario'),
            'pagination' => false,
            'sort' => false,
        ]);

        return $this->render('view', [
            'model' => $model,
            'miembros' => $miembros,
        ]);
    }

    /**
     * Crear un grupo. El usuario conectado queda como responsable y Gestor (G).
     */
    public function actionCreate()
    {
        $model = new Grupo();
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->gestor_usuario_id = Yii::$app->user->id;
            if (!Yii::$app->user->can('admin')) {
                $model->notas_admin = null;
            }

            $transaccion = Yii::$app->db->beginTransaction();
            try {
                if ($model->save()) {
                    $transaccion->commit();
                    Registro::registrar(Registro::CLASE_INFO, 'grupos', 'Grupo creado: "' . $model->nombre . '" (id ' . $model->id . ').');
                    Yii::$app->session->setFlash('success', 'Grupo creado. Ya eres su gestor.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
                $transaccion->rollBack();
            } catch (\Throwable $e) {
                $transaccion->rollBack();
                Registro::registrar(Registro::CLASE_ERROR, 'grupos', 'Error al crear grupo: ' . $e->getMessage());
                Yii::$app->session->setFlash('error', 'No se ha podido crear el grupo.');
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Editar un grupo (nombre, descripción, divisa). El responsable no se cambia aquí.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $this->comprobarAcceso($model, 'gestionar');

        $responsable = $model->gestor_usuario_id;
        $notasAdmin = $model->notas_admin;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Campos protegidos aunque alguien manipule el formulario.
            $model->gestor_usuario_id = $responsable;
            if (!Yii::$app->user->can('admin')) {
                $model->notas_admin = $notasAdmin;
            }

            if ($model->save()) {
                Registro::registrar(Registro::CLASE_INFO, 'grupos', 'Grupo modificado: "' . $model->nombre . '" (id ' . $model->id . ').');
                Yii::$app->session->setFlash('success', 'Cambios guardados.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Borrar un grupo. Solo el responsable o el sysadmin.
     * Si el grupo ya tiene datos (cuentas, movimientos...), la base de datos no deja borrarlo.
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $this->comprobarAcceso($model, 'borrar');

        $nombre = $model->nombre;
        $transaccion = Yii::$app->db->beginTransaction();
        try {
            GrupoMiembro::deleteAll(['grupo_id' => $model->id]);
            $model->delete();
            $transaccion->commit();
            Registro::registrar(Registro::CLASE_AVISO, 'grupos', 'Grupo borrado: "' . $nombre . '" (id ' . $id . ').');
            Yii::$app->session->setFlash('success', 'Grupo borrado.');
        } catch (\yii\db\IntegrityException $e) {
            $transaccion->rollBack();
            Yii::$app->session->setFlash('error', 'No se puede borrar el grupo porque ya tiene datos (cuentas, movimientos, metas...).');
            return $this->redirect(['view', 'id' => $id]);
        }

        return $this->redirect(['index']);
    }

    /**
     * Comprueba si el usuario conectado puede hacer la acción sobre el grupo.
     * El sysadmin siempre puede, y si no es miembro se deja constancia en el registro.
     *
     * @param Grupo $model
     * @param string $accion 'ver', 'gestionar' o 'borrar'
     * @throws ForbiddenHttpException
     */
    protected function comprobarAcceso(Grupo $model, $accion)
    {
        switch ($accion) {
            case 'ver':
                $permitido = $model->puedeVerlo();
                break;
            case 'gestionar':
                $permitido = $model->puedeGestionarlo();
                break;
            case 'borrar':
                $permitido = $model->esResponsable();
                break;
            default:
                $permitido = false;
        }

        if ($permitido) {
            return;
        }

        if (Yii::$app->user->can('sysadmin')) {
            Registro::registrar(Registro::CLASE_SEGURIDAD, 'grupos', 'Acceso de sysadmin (' . $accion . ') al grupo id ' . $model->id . ' sin ser miembro.');
            return;
        }

        throw new ForbiddenHttpException('No tienes permiso para esta acción en este grupo.');
    }

    /**
     * Busca el grupo por id o lanza un error 404.
     */
    protected function findModel($id)
    {
        if (($model = Grupo::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('El grupo no existe.');
    }
}
