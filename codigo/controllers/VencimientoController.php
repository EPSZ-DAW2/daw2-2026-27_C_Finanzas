<?php
namespace app\controllers;
use Yii;
use app\models\Registro;
use app\models\{Vencimiento,VencimientoSearch,C4Acceso,Cuenta,Categoria,Transaccion,AlertaPresupuesto};
use yii\web\{Controller,NotFoundHttpException,ForbiddenHttpException,ConflictHttpException};
use yii\filters\{AccessControl,VerbFilter};
/**
 * Controlador web de vencimientos personales y de grupo.
 *
 * Gestiona el listado, el alta, la edición, la eliminación y el registro de pagos.
 * Delega el ámbito de acceso en C4Acceso y reutiliza los modelos del proyecto.
 */
class VencimientoController extends Controller
{
    /**
     * Registra una operación del módulo en la auditoría del sistema.
     *
     * Si falla el registro, deja constancia en el log de Yii sin interrumpir la operación.
     *
     * @param string $texto Descripción de la operación.
     * @param string $clase Clase de registro (información por defecto).
     * @return void
     */
    private function registrar($texto, $clase = Registro::CLASE_INFO){
        try {
            if (!Registro::registrar($clase, 'vencimientos', $texto)) Yii::warning('No se pudo guardar el registro de actividad.', __METHOD__);
        } catch (\Throwable $e) { Yii::error($e->getMessage(), __METHOD__); }
    }
    /**
     * Configura los filtros de autenticación y de métodos HTTP.
     *
     * Solo permite usuarios autenticados; eliminar requiere POST y pagar admite GET y POST.
     *
     * @return array Configuración de los filtros de Yii2.
     */
    public function behaviors(){return [
        'access'=>['class'=>AccessControl::class,'rules'=>[['allow'=>true,'roles'=>['@']]]],
        'verbs'=>['class'=>VerbFilter::class,'actions'=>['delete'=>['POST'],'pagar'=>['GET','POST']]]];}
    /**
     * Obtiene el identificador del usuario autenticado.
     *
     * @return int|string Identificador del usuario conectado.
     */
    private function uid(){return Yii::$app->user->id;}
    /**
     * Busca un vencimiento y comprueba el permiso sobre su ámbito.
     *
     * Devuelve 404 tanto si no existe como si no está autorizado, sin revelar datos ajenos.
     *
     * @param int|string $id Identificador del vencimiento.
     * @param string[] $permisos Permisos de grupo admitidos (L, C o G).
     * @return Vencimiento Modelo localizado y autorizado.
     * @throws NotFoundHttpException Si el registro no está disponible.
     */
    private function buscar($id,$permisos=['L','C','G']){
        $m=Vencimiento::findOne($id);
        if(!$m || !C4Acceso::permite($m,$this->uid(),$permisos)) throw new NotFoundHttpException('Vencimiento no disponible.');
        return $m;
    }
    /**
     * Comprueba que el vencimiento todavía no esté pagado.
     *
     * También rechaza los registros que ya tengan una transacción asociada.
     *
     * @param Vencimiento $m Vencimiento que se va a comprobar.
     * @return void
     * @throws ConflictHttpException Si ya está pagado o vinculado a una transacción.
     */
    private function pendiente($m){if($m->pagado || $m->transaccion_id) throw new ConflictHttpException('El vencimiento ya está pagado.');}
    /**
     * Carga del POST únicamente los atributos permitidos.
     *
     * Los valores no escalares se descartan y las cadenas vacías se convierten en NULL.
     * El propietario, el estado del pago y otros campos internos no se aceptan desde el formulario.
     *
     * @param Vencimiento $m Modelo que recibe los datos.
     * @param string[] $campos Lista de atributos autorizados.
     * @return void
     */
    private function cargar($m,$campos){$data=Yii::$app->request->post('Vencimiento',[]); if(!is_array($data)) return; foreach($campos as $c) if(isset($data[$c]) && is_scalar($data[$c])) $m->$c=$data[$c]===''?null:$data[$c];}
    /**
     * Valida la coherencia de las referencias y el importe previsto.
     *
     * Comprueba el rango y los decimales del importe, que la cuenta esté activa y pertenezca
     * al ámbito del vencimiento, y que la categoría esté activa y sea de gasto.
     * Los valores nulos son admisibles mientras se trate de una previsión.
     *
     * @param Vencimiento $m Modelo que se está validando.
     * @return bool True si no se han detectado errores adicionales.
     */
    private function referencias($m){
        $ok=true;
        if($m->importe!==null && ($m->importe>9999999999.99 || !preg_match('/^\d+(?:\.\d{1,2})?$/',(string)$m->importe))){$m->addError('importe','Importe fuera de rango o con más de dos decimales.');$ok=false;}
        if($m->cuenta_id!==null && !Cuenta::find()->where(['id'=>$m->cuenta_id,'activa'=>1,'grupo_id'=>$m->grupo_id])->andWhere($m->grupo_id===null?['usuario_id'=>$m->usuario_id]:[])->exists()){$m->addError('cuenta_id','Cuenta no autorizada o inactiva.');$ok=false;}
        if($m->categoria_id!==null && !Categoria::find()->where(['id'=>$m->categoria_id,'activa'=>1,'clase_movimiento_id'=>'G'])->exists()){$m->addError('categoria_id','Seleccione una categoría de gasto activa.');$ok=false;}
        return $ok;
    }
    /**
     * Muestra los vencimientos autorizados con búsqueda y paginación.
     *
     * @return string Vista del listado.
     */
    public function actionIndex(){ $s=new VencimientoSearch();return $this->render('index',['searchModel'=>$s,'dataProvider'=>$s->search(Yii::$app->request->queryParams,$this->uid())]);}
    /**
     * Muestra el detalle de un vencimiento autorizado.
     *
     * @param int|string $id Identificador del vencimiento.
     * @return string Vista de detalle.
     */
    public function actionView($id){return $this->render('view',['model'=>$this->buscar($id)]);}
    /**
     * Crea un vencimiento pendiente con valores iniciales del servidor.
     *
     * Por defecto se configura como único, con tres días de aviso.
     *
     * @return string|\yii\web\Response Formulario o redirección al detalle.
     */
    public function actionCreate(){return $this->editar(new Vencimiento(['usuario_id'=>$this->uid(),'pagado'=>0,'dias_aviso'=>3,'clase_periodicidad_id'=>'U','crea_usuario_id'=>$this->uid()]));}
    /**
     * Abre la edición de un vencimiento existente con permiso de gestión.
     *
     * @param int|string $id Identificador del vencimiento.
     * @return string|\yii\web\Response Formulario o redirección al detalle.
     */
    public function actionUpdate($id){return $this->editar($this->buscar($id,['G']));}
    /**
     * Centraliza el alta y la edición de vencimientos pendientes.
     *
     * En GET muestra el formulario; en POST valida los datos y guarda los cambios.
     * El grupo solo se acepta al crear el registro; la auditoría se rellena en el servidor.
     *
     * @param Vencimiento $m Modelo nuevo o existente.
     * @return string|\yii\web\Response Formulario o redirección al detalle.
     */
    private function editar($m){
        $this->pendiente($m);
        if(Yii::$app->request->isPost){
            $campos=['concepto','importe','fecha_vencimiento','clase_periodicidad_id','dias_aviso','cuenta_id','categoria_id'];
            // El ámbito de un vencimiento existente no se cambia desde el formulario.
            if($m->isNewRecord)$campos[]='grupo_id';
            $this->cargar($m,$campos);
            if(!C4Acceso::permite($m,$this->uid(),['G'])) throw new ForbiddenHttpException();
            $m->modi_usuario_id=$this->uid();$m->modi_fecha=date('Y-m-d H:i:s');
            if($m->validate() && $this->referencias($m)){
                $nuevo=$m->isNewRecord;
                if($nuevo){if(!$m->save(false))throw new \RuntimeException('No se pudo guardar.');}else{
                    // Actualizar solo los atributos modificados si el vencimiento sigue pendiente.
                    $dirty=$m->getDirtyAttributes();
                    if(!Vencimiento::updateAll($dirty,['id'=>$m->id,'pagado'=>0,'transaccion_id'=>null]) && $dirty) { $m->refresh();$this->pendiente($m); }
                }
                $this->registrar(($nuevo?'Vencimiento creado: ':'Vencimiento editado: ').$m->id);
                return $this->redirect(['view','id'=>$m->id]);
            }
        }
        return $this->render('form',['model'=>$m,'pago'=>false]);
    }
    /**
     * Elimina un vencimiento pendiente con permiso de gestión.
     *
     * La condición de borrado vuelve a exigir que no haya sido pagado ni tenga gasto asociado.
     *
     * @param int|string $id Identificador del vencimiento.
     * @return \yii\web\Response Redirección al listado.
     * @throws ConflictHttpException Si el registro ya no puede eliminarse.
     */
    public function actionDelete($id){$m=$this->buscar($id,['G']);$this->pendiente($m);if(!Vencimiento::deleteAll(['id'=>$id,'pagado'=>0,'transaccion_id'=>null]))throw new ConflictHttpException();$this->registrar('Vencimiento eliminado: '.$id);return $this->redirect(['index']);}
    /**
     * Registra el pago de un vencimiento como un movimiento de gasto.
     *
     * En GET muestra el formulario y en POST exige importe, cuenta y categoría.
     * Guarda el gasto y el estado del vencimiento dentro de una transacción de base de datos.
     * Después de confirmar el pago, evalúa las alertas de presupuesto del equipo C1.
     *
     * @param int|string $id Identificador del vencimiento.
     * @return string|\yii\web\Response Formulario de pago o redirección al detalle.
     */
    public function actionPagar($id){
        $m=$this->buscar($id,['C','G']);$this->pendiente($m);
        if(Yii::$app->request->isPost){
            $this->cargar($m,['importe','cuenta_id','categoria_id']);
            if($m->validate() && $this->referencias($m)){
                // A diferencia de una previsión, un pago necesita los tres datos.
                foreach(['importe','cuenta_id','categoria_id'] as $c) if($m->$c===null)$m->addError($c,'Campo obligatorio para pagar.');
                if(!$m->hasErrors()){
                    // El gasto y el cambio de estado deben quedar confirmados juntos.
                    $db=Yii::$app->db;$tx=$db->beginTransaction();
                    try{
                        // Bloquea la fila y comprueba de nuevo su estado ante pagos simultáneos.
                        $locked=$db->createCommand('SELECT id FROM vencimientos WHERE id=:id FOR UPDATE',[':id'=>$id])->queryScalar();
                        $actual=$this->buscar($id,['C','G']);$this->pendiente($actual);
                        if(!$locked || $actual->getOldAttributes()!==$m->getOldAttributes())throw new ConflictHttpException('Registro modificado; vuelva a cargar.');
                        // Genera el movimiento de gasto con los datos ya validados.
                        $t=new Transaccion(['usuario_id'=>$this->uid(),'grupo_id'=>$m->grupo_id,'cuenta_id'=>$m->cuenta_id,'categoria_id'=>$m->categoria_id,'clase_movimiento_id'=>'G','importe'=>$m->importe,'fecha'=>date('Y-m-d'),'descripcion'=>$m->concepto,'crea_usuario_id'=>$this->uid()]);
                        if(!$t->save())throw new \RuntimeException('Transacción no válida: '.implode('; ',$t->getFirstErrors()));
                        // Relaciona el vencimiento con el gasto recién guardado.
                        $m->pagado=1;$m->fecha_pago=date('Y-m-d');$m->transaccion_id=$t->id;$m->modi_usuario_id=$this->uid();$m->modi_fecha=date('Y-m-d H:i:s');
                        if(!$m->save())throw new \RuntimeException('No se pudo guardar el pago.');
                        // Confirma ambas escrituras; si alguna falla, el catch ejecuta rollback.
                        $tx->commit();
                    }catch(\Throwable $e){if($tx->isActive)$tx->rollBack();$this->registrar('Pago fallido del vencimiento: '.$id, Registro::CLASE_ERROR);throw $e;}
                    $this->registrar('Vencimiento pagado: '.$id.'; transacción: '.$t->id);
                    // El pago ya está confirmado: un fallo de avisos no debe deshacerlo.
                    try {
                        AlertaPresupuesto::evaluar($t);
                    } catch (\Throwable $e) {
                        Yii::error($e, __METHOD__);
                        $this->registrar('Error al evaluar alertas del pago: '.$id, Registro::CLASE_ERROR);
                    }
                    return $this->redirect(['view','id'=>$id]);
                }
            }
        }
        return $this->render('form',['model'=>$m,'pago'=>true]);
    }
}
