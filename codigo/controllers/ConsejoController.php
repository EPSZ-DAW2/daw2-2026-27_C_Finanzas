<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\Consejo;
use app\models\ConsejoSearch;
use app\models\Registro;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Consejos de educación financiera (G3/W3 · C3).
 *  - Parte pública (cualquier visitante): publicos, ver. Solo consejos visibles.
 *  - Mantenimiento (admin; sysadmin lo hereda): index, view, create, update, delete, publicar.
 */
class ConsejoController extends Controller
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
                        'actions' => ['publicos', 'ver'],
                        'allow' => true,
                    ],
                    [
                        'allow' => true,
                        'roles' => ['admin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'publicar' => ['POST'],
                ],
            ],
        ];
    }

    /* ---------------------------------------------------------------------
     * PARTE PÚBLICA
     * --------------------------------------------------------------------- */

    /**
     * Listado público de consejos visibles con búsqueda por texto y temática.
     * @return string
     */
    public function actionPublicos()
    {
        $searchModel = new ConsejoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams, true, 9);

        return $this->render('publicos', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'listaCategorias' => Consejo::listaCategorias(true),
        ]);
    }

    /**
     * Detalle público de un consejo. Un borrador responde 404 aunque exista.
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionVer($id)
    {
        $model = Consejo::findPublicos()->andWhere(['id' => (int) $id])->one();
        if ($model === null) {
            throw new NotFoundHttpException('El consejo solicitado no existe o no está publicado.');
        }

        $relacionados = Consejo::findPublicos()
            ->andWhere(['categoria' => $model->categoria])
            ->andWhere(['<>', 'id', $model->id])
            ->orderBy(['fecha_publicacion' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(3)
            ->all();

        return $this->render('ver', [
            'model' => $model,
            'relacionados' => $relacionados,
        ]);
    }

    /* ---------------------------------------------------------------------
     * MANTENIMIENTO (admin / sysadmin)
     * --------------------------------------------------------------------- */

    /**
     * Listado de administración con filtros.
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new ConsejoSearch();
        $dataProvider = $searchModel->search(
            $this->request->queryParams,
            false,
            Configuracion::getEntero(Configuracion::PAGINACION, 10)
        );

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'listaCategorias' => Consejo::listaCategorias(),
        ]);
    }

    /**
     * Detalle de administración (incluye borradores y datos de auditoría).
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Alta de un consejo.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Consejo();
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            $this->registrar('Consejo creado: #' . $model->id . ' "' . $model->titulo . '"'
                . ($model->visible ? ' (publicado).' : ' (borrador).'));
            Yii::$app->session->setFlash('success', 'Consejo creado correctamente.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
            'listaCategorias' => Consejo::listaCategorias(),
        ]);
    }

    /**
     * Modificación de un consejo.
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            $this->registrar('Consejo modificado: #' . $model->id . ' "' . $model->titulo . '".');
            Yii::$app->session->setFlash('success', 'Consejo modificado correctamente.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
            'listaCategorias' => Consejo::listaCategorias(),
        ]);
    }

    /**
     * Publica o retira (borrador) un consejo sin abrir el formulario.
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionPublicar($id)
    {
        $model = $this->findModel($id);
        $model->visible = $model->visible ? Consejo::VISIBLE_NO : Consejo::VISIBLE_SI;

        if ($model->save(true, ['visible', 'fecha_publicacion', 'modi_usuario_id', 'modi_fecha'])) {
            $accion = $model->visible ? 'publicado' : 'retirado del portal (borrador)';
            $this->registrar('Consejo ' . $accion . ': #' . $model->id . ' "' . $model->titulo . '".');
            Yii::$app->session->setFlash('success', 'Consejo ' . $accion . '.');
        } else {
            Yii::$app->session->setFlash('error', 'No se ha podido cambiar el estado del consejo.');
        }

        return $this->redirect($this->request->referrer ?: ['index']);
    }

    /**
     * Borrado de un consejo (no tiene dependencias en la BD).
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $titulo = \yii\helpers\Html::encode($model->titulo);

        if ($model->delete() !== false) {
            $this->registrar('Consejo eliminado: #' . (int) $id . ' "' . $titulo . '".');
            Yii::$app->session->setFlash('success', 'Consejo "' . $titulo . '" eliminado.');
        } else {
            Yii::$app->session->setFlash('error', 'No se ha podido eliminar el consejo.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Busca un consejo por su id (cualquier estado).
     * @param int $id
     * @return Consejo
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Consejo::findOne(['id' => (int) $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('El consejo solicitado no existe.');
    }

    /** Deja constancia en el log del sistema sin interrumpir la operación si falla. */
    private function registrar(string $texto): void
    {
        try {
            if (Registro::registrar(Registro::CLASE_INFO, 'consejos', $texto)) {
                return;
            }
        } catch (\Throwable $e) {
            // El fallo del log no debe deshacer una operación ya guardada.
        }
        Yii::error('No se pudo registrar en el log: ' . $texto, __METHOD__);
    }
}
