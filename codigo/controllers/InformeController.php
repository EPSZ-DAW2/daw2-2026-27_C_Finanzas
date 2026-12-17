<?php
namespace app\controllers;
use Yii;
use app\models\Configuracion;
use app\models\Registro;
use app\models\{Informe,ResumenFinanciero,C4Acceso};
use yii\web\{Controller,NotFoundHttpException,ForbiddenHttpException};
use yii\filters\{AccessControl,VerbFilter};
use yii\data\ActiveDataProvider;
/**
 * Controlador de informes financieros personales y compartidos.
 *
 * Permite generar, consultar y exportar informes guardados en formato CSV.
 * Reutiliza el motor de cálculo ResumenFinanciero y las comprobaciones de C4Acceso.
 */
class InformeController extends Controller
{
    /**
     * Registra la actividad del módulo de informes.
     *
     * Un fallo de auditoría se registra en el log de Yii sin interrumpir la operación.
     *
     * @param string $texto Descripción de la operación.
     * @param string $clase Clase de registro (información por defecto).
     * @return void
     */
    private function registrar($texto, $clase = Registro::CLASE_INFO){
        try {
            if (!Registro::registrar($clase, 'informes', $texto)) Yii::warning('No se pudo guardar el registro de actividad.', __METHOD__);
        } catch (\Throwable $e) { Yii::error($e->getMessage(), __METHOD__); }
    }
    /**
     * Configura los filtros de autenticación y de métodos HTTP.
     *
     * Solo permite usuarios autenticados; crear admite GET y POST, y exportar requiere GET.
     *
     * @return array Configuración de los filtros de Yii2.
     */
    public function behaviors(){return ['access'=>['class'=>AccessControl::class,'rules'=>[['allow'=>true,'roles'=>['@']]]],'verbs'=>['class'=>VerbFilter::class,'actions'=>['create'=>['GET','POST'],'exportar'=>['GET']]]];}
    /**
     * Recupera un informe si el usuario tiene acceso a su ámbito.
     *
     * Los informes compartidos pueden consultarse con L, C o G.
     *
     * @param int|string $id Identificador del informe.
     * @return Informe Modelo localizado y autorizado.
     * @throws NotFoundHttpException Si el informe no está disponible.
     */
    private function buscar($id){$m=Informe::findOne($id);if(!$m || !C4Acceso::permite($m,Yii::$app->user->id))throw new NotFoundHttpException();return $m;}
    /**
     * Muestra los informes del ámbito autorizado con paginación configurable.
     *
     * @return string Vista del listado.
     */
    public function actionIndex(){return $this->render('index',['dataProvider'=>new ActiveDataProvider(['query'=>Informe::find()->where(C4Acceso::ambito(Yii::$app->user->id)),'pagination'=>['pageSize'=>max(1, Configuracion::getEntero(Configuracion::PAGINACION, 10)),'pageSizeLimit'=>false],'sort'=>['defaultOrder'=>['id'=>SORT_DESC]]])]);}
    /**
     * Genera un informe financiero del periodo solicitado.
     *
     * El mes actual es el periodo inicial. Normaliza los intervalos mensual, trimestral y anual,
     * valida la petición y solicita los totales al motor común de C1.
     * Guarda los importes calculados como un resumen del momento de generación.
     *
     * @return string|\yii\web\Response Formulario o redirección al informe generado.
     */
    public function actionCreate(){
        $uid=Yii::$app->user->id;$m=new Informe(['usuario_id'=>$uid,'clase_periodo_id'=>'M','fecha_desde'=>date('Y-m-01'),'fecha_hasta'=>date('Y-m-t')]);
        if(Yii::$app->request->isPost){
            $d=Yii::$app->request->post('Informe',[]);
            if (!is_array($d)) $d = [];
            // Aceptar solo el ámbito y las fechas, no el propietario ni los totales.
            foreach(['grupo_id','clase_periodo_id','fecha_desde','fecha_hasta'] as $c)if(isset($d[$c]) && is_scalar($d[$c]))$m->$c=$d[$c]===''?null:$d[$c];
            if(!C4Acceso::permite($m,$uid))throw new ForbiddenHttpException();
            // Normalizar los periodos automáticos antes de validar el intervalo.
            if (in_array($m->clase_periodo_id, ['M','T','A'], true)) {
                $inicio = preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string) $m->fecha_desde)
                    ? \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $m->fecha_desde)
                    : false;
                // Comprobar el resultado del parseo para evitar fechas normalizadas no válidas.
                if ($inicio && $inicio->format('Y-m-d') === $m->fecha_desde) {
                    switch ($m->clase_periodo_id) {
                        case 'M': $inicio = $inicio->modify('first day of this month'); $fin = $inicio->modify('+1 month -1 day'); break;
                        // La división entera identifica el primer mes del trimestre natural.
                        case 'T': $inicio = $inicio->setDate((int)$inicio->format('Y'), 1+3*intdiv((int)$inicio->format('n')-1,3), 1); $fin = $inicio->modify('+3 months -1 day'); break;
                        case 'A': $inicio = $inicio->setDate((int)$inicio->format('Y'),1,1); $fin = $inicio->modify('+1 year -1 day'); break;
                    }
                    $m->fecha_desde = $inicio->format('Y-m-d');
                    $m->fecha_hasta = $fin->format('Y-m-d');
                }
            }
            if ($m->validate()) {
                // El motor común calcula los importes de los movimientos del ámbito y periodo.
                $totales = ResumenFinanciero::totales($uid, $m->grupo_id, $m->fecha_desde, $m->fecha_hasta);
                $m->total_ingresos = $totales['ingresos'];
                $m->total_gastos = $totales['gastos'];
                $m->balance_neto = $totales['balance'];
                $m->fecha_generacion = date('Y-m-d H:i:s');
                if($m->save()){ $this->registrar('Informe generado: '.$m->id); return $this->redirect(['view','id'=>$m->id]); }
            }
        }
        return $this->render('create',['model'=>$m]);
    }
    /**
     * Muestra un informe previamente generado y autorizado.
     *
     * @param int|string $id Identificador del informe.
     * @return string Vista de detalle.
     */
    public function actionView($id){return $this->render('view',['model'=>$this->buscar($id)]);}
    /**
     * Descarga un informe autorizado como fichero CSV.
     *
     * Escribe la cabecera y los datos guardados en un flujo temporal, separados por punto y coma.
     * No recalcula los totales ni genera un nuevo registro de informe.
     *
     * @param int|string $id Identificador del informe.
     * @return \yii\web\Response Respuesta de descarga del fichero.
     */
    public function actionExportar($id){$m=$this->buscar($id);$f=fopen('php://temp','w+');fputcsv($f,['Ámbito','Periodo','Desde','Hasta','Ingresos','Gastos','Balance','Divisa'],';','"','');fputcsv($f,[$m->grupo_id === null ? 'Personal' : 'Grupo #'.$m->grupo_id,$m->clasePeriodoNombre,$m->fecha_desde,$m->fecha_hasta,$m->total_ingresos,$m->total_gastos,$m->balance_neto,$m->grupo->divisa ?? 'EUR'],';','"','');rewind($f);$csv=stream_get_contents($f);fclose($f);$this->registrar('Informe exportado: '.$m->id);return Yii::$app->response->sendContentAsFile($csv,'informe-'.$m->id.'.csv',['mimeType'=>'text/csv']);}
}
