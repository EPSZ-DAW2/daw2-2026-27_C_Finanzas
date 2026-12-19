<?php
namespace app\models;
use yii\data\ActiveDataProvider;
/**
 * Modelo de búsqueda de vencimientos con filtros y paginación.
 *
 * Mantiene los criterios de acceso del usuario al construir la consulta.
 */
class VencimientoSearch extends Vencimiento
{
    /**
     * Define las reglas de validación de los filtros del listado.
     *
     * @return array Reglas para concepto, estado de pago y fecha de vencimiento.
     */
    public function rules(){return [[['concepto'],'string'],[['pagado'],'in','range'=>[0,1]],[['fecha_vencimiento'],'date','format'=>'php:Y-m-d']];}
    /**
     * Prepara la consulta de vencimientos autorizados y aplica los filtros válidos.
     *
     * Utiliza la configuración común de paginación y ordena por fecha ascendente.
     * Si los filtros no son válidos, el listado queda vacío.
     *
     * @param array $params Parámetros de búsqueda de la petición.
     * @param int|string $uid Identificador del usuario.
     * @return ActiveDataProvider Proveedor de datos para GridView.
     */
    public function search($params,$uid){
        // Aplicar primero el ámbito autorizado, independientemente de los filtros.
        $q=Vencimiento::find()->where(C4Acceso::ambito($uid));
        $p=new ActiveDataProvider(['query'=>$q,'pagination'=>['pageSize'=>max(1, Configuracion::getEntero(Configuracion::PAGINACION, 10)),'pageSizeLimit'=>false],'sort'=>['defaultOrder'=>['fecha_vencimiento'=>SORT_ASC]]]);
        $this->load($params);
        // Añadir los filtros sin sustituir la condición de seguridad inicial.
        if($this->validate()) $q->andFilterWhere(['like','concepto',$this->concepto])->andFilterWhere(['pagado'=>$this->pagado,'fecha_vencimiento'=>$this->fecha_vencimiento]);
        else $q->andWhere('0=1');
        return $p;
    }
}
