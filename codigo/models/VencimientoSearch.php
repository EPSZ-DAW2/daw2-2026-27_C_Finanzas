<?php
namespace app\models;
use yii\data\ActiveDataProvider;
class VencimientoSearch extends Vencimiento
{
    public function rules(){return [[['concepto'],'string'],[['pagado'],'in','range'=>[0,1]],[['fecha_vencimiento'],'date','format'=>'php:Y-m-d']];}
    public function search($params,$uid){
        $q=Vencimiento::find()->where(C4Acceso::ambito($uid));
        $p=new ActiveDataProvider(['query'=>$q,'pagination'=>['pageSize'=>max(1, Configuracion::getEntero(Configuracion::PAGINACION, 10)),'pageSizeLimit'=>false],'sort'=>['defaultOrder'=>['fecha_vencimiento'=>SORT_ASC]]]);
        $this->load($params);
        if($this->validate()) $q->andFilterWhere(['like','concepto',$this->concepto])->andFilterWhere(['pagado'=>$this->pagado,'fecha_vencimiento'=>$this->fecha_vencimiento]);
        else $q->andWhere('0=1');
        return $p;
    }
}
