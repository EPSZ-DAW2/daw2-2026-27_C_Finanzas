<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\Registro;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Parámetros globales de la aplicación (tabla configuraciones).
 *  - Ver y editar valores: admin (y sysadmin, que hereda de admin).
 *  - Crear y borrar parámetros: solo sysadmin.
 */
class ConfiguracionController extends Controller
{
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['create', 'delete'],
                        'allow' => true,
                        'roles' => ['sysadmin'],
                    ],
                    [
                        'actions' => ['index', 'update'],
                        'allow' => true,
                        'roles' => ['admin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ]);
    }

    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Configuracion::find(),
            'pagination' => false,
            'sort' => ['defaultOrder' => ['variable' => SORT_ASC]],
        ]);

        return $this->render('index', ['dataProvider' => $dataProvider]);
    }

    public function actionCreate()
    {
        $model = new Configuracion();

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Registro::registrar(Registro::CLASE_AVISO, 'configuracion', 'Parámetro creado: ' . $model->variable . ' = ' . $model->valor);
            Yii::$app->session->setFlash('success', 'Parámetro creado.');
            return $this->redirect(['index']);
        }

        return $this->render('create', ['model' => $model]);
    }

    /**
     * Editar el valor y la descripción. El nombre de la variable no se cambia.
     */
    public function actionUpdate($variable)
    {
        $model = $this->findModel($variable);
        $anterior = $model->valor;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->variable = $variable;
            if ($model->save()) {
                Registro::registrar(Registro::CLASE_AVISO, 'configuracion',
                    'Parámetro ' . $variable . ' cambiado: "' . $anterior . '" -> "' . $model->valor . '".');
                Yii::$app->session->setFlash('success', 'Parámetro "' . $variable . '" guardado.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete($variable)
    {
        $model = $this->findModel($variable);
        $model->delete();
        Registro::registrar(Registro::CLASE_AVISO, 'configuracion', 'Parámetro borrado: ' . $variable);
        Yii::$app->session->setFlash('success', 'Parámetro borrado. Se usará el valor por defecto.');
        return $this->redirect(['index']);
    }

    protected function findModel($variable)
    {
        if (($model = Configuracion::findOne($variable)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('El parámetro no existe.');
    }
}
