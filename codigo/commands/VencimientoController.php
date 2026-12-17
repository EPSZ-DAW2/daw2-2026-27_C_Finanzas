<?php
namespace app\commands;
use Yii;
use yii\console\Controller;
use app\models\{Vencimiento,UsuarioAviso,GrupoMiembro};
/**
 * Controlador de consola para generar avisos preventivos de vencimientos.
 *
 * Se ejecuta mediante el comando yii vencimiento/avisos.
 */
class VencimientoController extends Controller
{
    /**
     * Genera avisos de vencimientos que ya han alcanzado su plazo de alerta.
     *
     * Incluye vencimientos atrasados que permanezcan pendientes.
     * Los destinatarios son el titular operativo o los miembros activos del grupo.
     * Se comprueba si ya existe un aviso V para el mismo vencimiento y destinatario.
     *
     * @return int Código de salida 0 si el proceso finaliza correctamente.
     */
    public function actionAvisos(){
        $n=0;$hoy=date('Y-m-d');
        foreach(Vencimiento::find()->where(['pagado'=>0])->each() as $v){
            // Omitir los vencimientos cuya fecha queda fuera del plazo de aviso.
            if($v->fecha_vencimiento>date('Y-m-d',strtotime($hoy.' +'.(int)$v->dias_aviso.' days')))continue;
            $tx=Yii::$app->db->beginTransaction();
            try{
                // Bloquear el vencimiento y comprobar otra vez sus datos antes de notificar.
                Yii::$app->db->createCommand('SELECT id FROM vencimientos WHERE id=:id FOR UPDATE',[':id'=>$v->id])->queryScalar();
                if(!$v->refresh() || $v->pagado || $v->fecha_vencimiento>date('Y-m-d',strtotime($hoy.' +'.(int)$v->dias_aviso.' days'))){$tx->commit();continue;}
                // Reutilizar los criterios de cuenta operativa y pertenencia activa de C1.
                $ids = $v->grupo_id === null
                    ? (GrupoMiembro::cuentaOperativa($v->usuario_id) ? [$v->usuario_id] : [])
                    : GrupoMiembro::idsUsuariosActivosDelGrupo($v->grupo_id);
                foreach($ids as $uid){
                    // La combinación tipo, vencimiento y destinatario identifica el aviso existente.
                    $key=['clase_aviso_id'=>'V','vencimiento_id'=>$v->id,'destino_usuario_id'=>$uid];
                    if(UsuarioAviso::find()->where($key)->exists())continue;
                    $a=new UsuarioAviso($key+['grupo_id'=>$v->grupo_id,'titulo'=>'Vencimiento próximo o pendiente','texto'=>$v->concepto.' — '.$v->fecha_vencimiento,'fecha_aviso'=>date('Y-m-d H:i:s')]);
                    if(!$a->save())throw new \RuntimeException(implode('; ',$a->getFirstErrors()));
                    $n++;
                }
                // Confirmar los avisos del vencimiento antes de pasar al siguiente.
                $tx->commit();
            }catch(\Throwable $e){if($tx->isActive)$tx->rollBack();throw $e;}
        }
        $this->stdout("Avisos creados: $n\n");return 0;
    }
}
