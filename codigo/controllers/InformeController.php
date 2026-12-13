<?php
namespace app\controllers;
use Yii;
use app\models\Configuracion;
use app\models\Registro;
use app\models\{Informe,Transaccion,C4Acceso};
use yii\web\{Controller,NotFoundHttpException,ForbiddenHttpException};
use yii\filters\{AccessControl,VerbFilter};
use yii\data\ActiveDataProvider;
class InformeController extends Controller
{
    private function registrar($texto, $clase = Registro::CLASE_INFO){
        try {
            if (!Registro::registrar($clase, 'informes', $texto)) Yii::warning('No se pudo guardar el registro de actividad.', __METHOD__);
        } catch (\Throwable $e) { Yii::error($e->getMessage(), __METHOD__); }
    }
    public function behaviors(){return ['access'=>['class'=>AccessControl::class,'rules'=>[['allow'=>true,'roles'=>['@']]]],'verbs'=>['class'=>VerbFilter::class,'actions'=>['create'=>['GET','POST'],'exportar'=>['GET']]]];}
    private function buscar($id){$m=Informe::findOne($id);if(!$m || !C4Acceso::permite($m,Yii::$app->user->id))throw new NotFoundHttpException();return $m;}
    public function actionIndex(){return $this->render('index',['dataProvider'=>new ActiveDataProvider(['query'=>Informe::find()->where(C4Acceso::ambito(Yii::$app->user->id)),'pagination'=>['pageSize'=>max(1, Configuracion::getEntero(Configuracion::PAGINACION, 10)),'pageSizeLimit'=>false],'sort'=>['defaultOrder'=>['id'=>SORT_DESC]]])]);}
    public function actionCreate(){
        $uid=Yii::$app->user->id;$m=new Informe(['usuario_id'=>$uid,'clase_periodo_id'=>'M','fecha_desde'=>date('Y-m-01'),'fecha_hasta'=>date('Y-m-t')]);
        if(Yii::$app->request->isPost){
            $d=Yii::$app->request->post('Informe',[]);
            foreach(['grupo_id','clase_periodo_id','fecha_desde','fecha_hasta'] as $c)if(isset($d[$c]) && is_scalar($d[$c]))$m->$c=$d[$c]===''?null:$d[$c];
            if(!C4Acceso::permite($m,$uid))throw new ForbiddenHttpException();
            if($m->validate()){
                $inicio=new \DateTimeImmutable($m->fecha_desde);
                switch($m->clase_periodo_id){
                    case 'M':$inicio=$inicio->modify('first day of this month');$fin=$inicio->modify('+1 month -1 day');break;
                    case 'T':$inicio=$inicio->setDate((int)$inicio->format('Y'),1+3*intdiv((int)$inicio->format('n')-1,3),1);$fin=$inicio->modify('+3 months -1 day');break;
                    case 'A':$inicio=$inicio->setDate((int)$inicio->format('Y'),1,1);$fin=$inicio->modify('+1 year -1 day');break;
                    default:$fin=new \DateTimeImmutable($m->fecha_hasta);
                }
                $m->fecha_desde=$inicio->format('Y-m-d');$m->fecha_hasta=$fin->format('Y-m-d');
                $q=Transaccion::find()->where($m->grupo_id===null?['usuario_id'=>$uid,'grupo_id'=>null]:['grupo_id'=>$m->grupo_id])->andWhere(['>=','fecha',$m->fecha_desde])->andWhere(['<','fecha',$fin->modify('+1 day')->format('Y-m-d')]);
                // Sustituir por consulta común de C1 cuando se publique su contrato.
                $totales=(clone $q)->select(['clase_movimiento_id','total'=>new \yii\db\Expression('SUM(importe)')])->groupBy('clase_movimiento_id')->asArray()->all();
                $sum=array_column($totales,'total','clase_movimiento_id');$m->total_ingresos=$sum['I']??0;$m->total_gastos=$sum['G']??0;$m->balance_neto=round($m->total_ingresos-$m->total_gastos,2);$m->fecha_generacion=date('Y-m-d H:i:s');
                if($m->save()){ $this->registrar('Informe generado: '.$m->id); return $this->redirect(['view','id'=>$m->id]); }
            }
        }
        return $this->render('create',['model'=>$m]);
    }
    public function actionView($id){return $this->render('view',['model'=>$this->buscar($id)]);}
    public function actionExportar($id){$m=$this->buscar($id);$f=fopen('php://temp','w+');fputcsv($f,['Desde','Hasta','Ingresos','Gastos','Balance'],';','"','');fputcsv($f,[$m->fecha_desde,$m->fecha_hasta,$m->total_ingresos,$m->total_gastos,$m->balance_neto],';','"','');rewind($f);$csv=stream_get_contents($f);fclose($f);$this->registrar('Informe exportado: '.$m->id);return Yii::$app->response->sendContentAsFile($csv,'informe-'.$m->id.'.csv',['mimeType'=>'text/csv']);}
}
