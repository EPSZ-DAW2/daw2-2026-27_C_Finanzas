<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\Registro;
use app\models\RegistroSearch;
use app\models\Usuario;
use yii\db\Expression;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Registro de actividad (log) para administradores.
 *  - Ver, filtrar y limpiar registros antiguos (según dias_retencion_registros): solo sysadmin
 *    (Análisis Inicial, Roles / Perfiles: la consulta y limpieza de registros LOG es del sysadmin).
 *  - Esto solo limita la pantalla: Registro::registrar() lo siguen usando todos los módulos.
 * Los registros no se editan: solo se consultan y se limpian.
 */
class RegistroController extends Controller
{
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'view', 'limpiar'],
                        'allow' => true,
                        'roles' => ['sysadmin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['limpiar' => ['POST']],
            ],
        ]);
    }

    public function actionIndex()
    {
        $searchModel = new RegistroSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        // Nicks de los usuarios que salen en esta página (una sola consulta).
        $ids = array_filter(array_unique(array_map(function ($r) {
            return $r->usuario_id;
        }, $dataProvider->getModels())));
        $nicks = $ids ? Usuario::find()->select(['nick', 'id'])->where(['id' => $ids])->indexBy('id')->column() : [];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'nicks' => $nicks,
            'diasRetencion' => Configuracion::getEntero(Configuracion::DIAS_RETENCION_REGISTROS, 90),
        ]);
    }

    public function actionView($id)
    {
        $model = Registro::findOne(['id' => $id]);
        if ($model === null) {
            throw new NotFoundHttpException('El registro no existe.');
        }
        $usuario = $model->usuario_id ? Usuario::findOne($model->usuario_id) : null;

        return $this->render('view', ['model' => $model, 'usuario' => $usuario]);
    }

    /**
     * Borra los registros más antiguos que los días de retención configurados.
     */
    public function actionLimpiar()
    {
        $dias = Configuracion::getEntero(Configuracion::DIAS_RETENCION_REGISTROS, 90);
        if ($dias < 1) {
            $dias = 90;
        }

        $borrados = Registro::deleteAll(['<', 'fecha_registro', new Expression('DATE_SUB(NOW(), INTERVAL :dias DAY)', [':dias' => $dias])]);

        Registro::registrar(Registro::CLASE_AVISO, 'registro',
            'Limpieza del registro: ' . $borrados . ' registros de más de ' . $dias . ' días borrados.');
        Yii::$app->session->setFlash('success', 'Limpieza hecha: ' . $borrados . ' registros de más de ' . $dias . ' días borrados.');

        return $this->redirect(['index']);
    }
}
