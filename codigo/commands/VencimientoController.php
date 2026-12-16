<?php
namespace app\commands;
use Yii;
use yii\console\Controller;
use app\models\{Vencimiento,UsuarioAviso,GrupoMiembro};
class VencimientoController extends Controller
{
    public function actionAvisos(){
        $n=0;$hoy=date('Y-m-d');
        foreach(Vencimiento::find()->where(['pagado'=>0])->each() as $v){
            if($v->fecha_vencimiento>date('Y-m-d',strtotime($hoy.' +'.(int)$v->dias_aviso.' days')))continue;
            $tx=Yii::$app->db->beginTransaction();
            try{
                Yii::$app->db->createCommand('SELECT id FROM vencimientos WHERE id=:id FOR UPDATE',[':id'=>$v->id])->queryScalar();
                if(!$v->refresh() || $v->pagado || $v->fecha_vencimiento>date('Y-m-d',strtotime($hoy.' +'.(int)$v->dias_aviso.' days'))){$tx->commit();continue;}
                $ids = $v->grupo_id === null
                    ? (GrupoMiembro::cuentaOperativa($v->usuario_id) ? [$v->usuario_id] : [])
                    : GrupoMiembro::idsUsuariosActivosDelGrupo($v->grupo_id);
                foreach($ids as $uid){
                    $key=['clase_aviso_id'=>'V','vencimiento_id'=>$v->id,'destino_usuario_id'=>$uid];
                    if(UsuarioAviso::find()->where($key)->exists())continue;
                    $a=new UsuarioAviso($key+['grupo_id'=>$v->grupo_id,'titulo'=>'Vencimiento próximo o pendiente','texto'=>$v->concepto.' — '.$v->fecha_vencimiento,'fecha_aviso'=>date('Y-m-d H:i:s')]);
                    if(!$a->save())throw new \RuntimeException(implode('; ',$a->getFirstErrors()));
                    $n++;
                }
                $tx->commit();
            }catch(\Throwable $e){if($tx->isActive)$tx->rollBack();throw $e;}
        }
        $this->stdout("Avisos creados: $n\n");return 0;
    }
}
