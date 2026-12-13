<?php
namespace app\controllers;
use Yii;
use app\models\Registro;
use app\models\{Vencimiento,VencimientoSearch,C4Acceso,Cuenta,Categoria,Transaccion};
use yii\web\{Controller,NotFoundHttpException,ForbiddenHttpException,ConflictHttpException};
use yii\filters\{AccessControl,VerbFilter};
class VencimientoController extends Controller
{
    private function registrar($texto, $clase = Registro::CLASE_INFO){
        try {
            if (!Registro::registrar($clase, 'vencimientos', $texto)) Yii::warning('No se pudo guardar el registro de actividad.', __METHOD__);
        } catch (\Throwable $e) { Yii::error($e->getMessage(), __METHOD__); }
    }
    public function behaviors(){return [
        'access'=>['class'=>AccessControl::class,'rules'=>[['allow'=>true,'roles'=>['@']]]],
        'verbs'=>['class'=>VerbFilter::class,'actions'=>['delete'=>['POST'],'pagar'=>['GET','POST']]]];}
    private function uid(){return Yii::$app->user->id;}
    private function buscar($id,$permisos=['L','C','G']){
        $m=Vencimiento::findOne($id);
        if(!$m || !C4Acceso::permite($m,$this->uid(),$permisos)) throw new NotFoundHttpException('Vencimiento no disponible.');
        return $m;
    }
    private function pendiente($m){if($m->pagado || $m->transaccion_id) throw new ConflictHttpException('El vencimiento ya está pagado.');}
    private function cargar($m,$campos){$data=Yii::$app->request->post('Vencimiento',[]); if(!is_array($data)) return; foreach($campos as $c) if(isset($data[$c]) && is_scalar($data[$c])) $m->$c=$data[$c]===''?null:$data[$c];}
    private function referencias($m){
        $ok=true;
        if($m->importe!==null && ($m->importe>9999999999.99 || !preg_match('/^\d+(?:\.\d{1,2})?$/',(string)$m->importe))){$m->addError('importe','Importe fuera de rango o con más de dos decimales.');$ok=false;}
        if($m->cuenta_id!==null && !Cuenta::find()->where(['id'=>$m->cuenta_id,'activa'=>1,'grupo_id'=>$m->grupo_id])->andWhere($m->grupo_id===null?['usuario_id'=>$m->usuario_id]:[])->exists()){$m->addError('cuenta_id','Cuenta no autorizada o inactiva.');$ok=false;}
        if($m->categoria_id!==null && !Categoria::find()->where(['id'=>$m->categoria_id,'activa'=>1,'clase_movimiento_id'=>'G'])->exists()){$m->addError('categoria_id','Seleccione una categoría de gasto activa.');$ok=false;}
        return $ok;
    }
    public function actionIndex(){ $s=new VencimientoSearch();return $this->render('index',['searchModel'=>$s,'dataProvider'=>$s->search(Yii::$app->request->queryParams,$this->uid())]);}
    public function actionView($id){return $this->render('view',['model'=>$this->buscar($id)]);}
    public function actionCreate(){return $this->editar(new Vencimiento(['usuario_id'=>$this->uid(),'pagado'=>0,'dias_aviso'=>3,'clase_periodicidad_id'=>'U','crea_usuario_id'=>$this->uid()]));}
    public function actionUpdate($id){return $this->editar($this->buscar($id,['G']));}
    private function editar($m){
        $this->pendiente($m);
        if(Yii::$app->request->isPost){
            $campos=['concepto','importe','fecha_vencimiento','clase_periodicidad_id','dias_aviso','cuenta_id','categoria_id'];
            if($m->isNewRecord)$campos[]='grupo_id';
            $this->cargar($m,$campos);
            if(!C4Acceso::permite($m,$this->uid(),['G'])) throw new ForbiddenHttpException();
            $m->modi_usuario_id=$this->uid();$m->modi_fecha=date('Y-m-d H:i:s');
            if($m->validate() && $this->referencias($m)){
                $nuevo=$m->isNewRecord;
                if($nuevo){if(!$m->save(false))throw new \RuntimeException('No se pudo guardar.');}else{
                    $dirty=$m->getDirtyAttributes();
                    if(!Vencimiento::updateAll($dirty,['id'=>$m->id,'pagado'=>0,'transaccion_id'=>null]) && $dirty) { $m->refresh();$this->pendiente($m); }
                }
                $this->registrar(($nuevo?'Vencimiento creado: ':'Vencimiento editado: ').$m->id);
                return $this->redirect(['view','id'=>$m->id]);
            }
        }
        return $this->render('form',['model'=>$m,'pago'=>false]);
    }
    public function actionDelete($id){$m=$this->buscar($id,['G']);$this->pendiente($m);if(!Vencimiento::deleteAll(['id'=>$id,'pagado'=>0,'transaccion_id'=>null]))throw new ConflictHttpException();$this->registrar('Vencimiento eliminado: '.$id);return $this->redirect(['index']);}
    public function actionPagar($id){
        $m=$this->buscar($id,['C','G']);$this->pendiente($m);
        if(Yii::$app->request->isPost){
            $this->cargar($m,['importe','cuenta_id','categoria_id']);
            if($m->validate() && $this->referencias($m)){
                foreach(['importe','cuenta_id','categoria_id'] as $c) if($m->$c===null)$m->addError($c,'Campo obligatorio para pagar.');
                if(!$m->hasErrors()){
                    $db=Yii::$app->db;$tx=$db->beginTransaction();
                    try{
                        $locked=$db->createCommand('SELECT id FROM vencimientos WHERE id=:id FOR UPDATE',[':id'=>$id])->queryScalar();
                        $actual=$this->buscar($id,['C','G']);$this->pendiente($actual);
                        if(!$locked || $actual->getOldAttributes()!==$m->getOldAttributes())throw new ConflictHttpException('Registro modificado; vuelva a cargar.');
                        $t=new Transaccion(['usuario_id'=>$this->uid(),'grupo_id'=>$m->grupo_id,'cuenta_id'=>$m->cuenta_id,'categoria_id'=>$m->categoria_id,'clase_movimiento_id'=>'G','importe'=>$m->importe,'fecha'=>date('Y-m-d'),'descripcion'=>$m->concepto,'crea_usuario_id'=>$this->uid()]);
                        if(!$t->save())throw new \RuntimeException('Transacción no válida: '.implode('; ',$t->getFirstErrors()));
                        $m->pagado=1;$m->fecha_pago=date('Y-m-d');$m->transaccion_id=$t->id;$m->modi_usuario_id=$this->uid();$m->modi_fecha=date('Y-m-d H:i:s');
                        if(!$m->save())throw new \RuntimeException('No se pudo guardar el pago.');
                        $tx->commit();
                    }catch(\Throwable $e){if($tx->isActive)$tx->rollBack();$this->registrar('Pago fallido del vencimiento: '.$id, Registro::CLASE_ERROR);throw $e;}
                    $this->registrar('Vencimiento pagado: '.$id.'; transacción: '.$t->id);
                    // PENDIENTE C2/C1: invocar el disparador de presupuestos acordado después del commit.
                    return $this->redirect(['view','id'=>$id]);
                }
            }
        }
        return $this->render('form',['model'=>$m,'pago'=>true]);
    }
}
