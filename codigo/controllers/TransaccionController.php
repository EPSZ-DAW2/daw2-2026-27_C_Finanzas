<?php

namespace app\controllers;

use Yii;
use app\models\Transaccion;
use app\models\TransaccionSearch;
use app\models\TransaccionEtiquetasForm;
use app\models\GrupoMiembro;
use app\models\AlertaPresupuesto;
use app\models\Registro;
use app\models\Configuracion;
use app\models\Vencimiento;
use app\models\TransaccionRecibo;
use app\models\TransaccionRecibosForm;
use app\models\ReciboAlmacen;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\ServerErrorHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

class TransaccionController extends Controller
{
    /**
     * Control de acceso y métodos HTTP permitidos.
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],

            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET'],
                    'view' => ['GET'],
                    'create' => ['GET', 'POST'],
                    'update' => ['GET', 'POST'],
                    'delete' => ['POST'],
                    'ver-recibo' => ['GET'],
                    'descargar-recibo' => ['GET'],
                    'eliminar-recibo' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Comprueba que la cuenta del usuario está operativa.
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (Yii::$app->user->isGuest
            || !GrupoMiembro::cuentaOperativa(Yii::$app->user->id)) {

            throw new ForbiddenHttpException(
                'Tu cuenta no está autorizada para realizar esta operación.'
            );
        }

        return true;
    }

    /**
     * Listado de movimientos autorizados.
     */
    public function actionIndex()
    {
        $usuarioId = (int) Yii::$app->user->id;
        $accesoGlobal = Yii::$app->user->can('sysadmin');

        if ($accesoGlobal) {
            $this->registrarConsultaGlobal(
                'Consulta global del listado de transacciones.'
            );
        }

        $paginacion = Configuracion::getEntero(Configuracion::PAGINACION, 10);

        $searchModel = new TransaccionSearch();

        $dataProvider = $searchModel->search(
            Yii::$app->request->queryParams,
            $usuarioId,
            $accesoGlobal,
            max(1, min(100, (int) ($paginacion ?: 10)))
        );

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'accesoGlobal' => $accesoGlobal,
        ]);
    }

    /**
     * Consulta de un movimiento.
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        if (!$this->puedeVer($model)) {

            if (!Yii::$app->user->can('sysadmin')) {
                throw new NotFoundHttpException(
                    'El movimiento solicitado no está disponible.'
                );
            }

            $this->registrarConsultaGlobal(
                'Consulta global de la transacción ID: ' . $model->id
            );
        }

        return $this->render('view', [
            'model' => $model,
            'puedeEditar' => $this->puedeEditar($model),
            'puedeBorrar' => $this->puedeBorrar($model),
            'puedeConsultarRecibos' => $this->puedeVer($model),
        ]);
    }

    /**
     * Alta de un ingreso o gasto.
     */
    public function actionCreate()
    {
        $model = new Transaccion();

        $usuarioId = (int) Yii::$app->user->id;

        $model->usuario_id = $usuarioId;
        $model->fecha = date('Y-m-d');
        $model->clase_movimiento_id = 'G';

        // Preparar el formulario de etiquetas.
        $etiquetasForm = new TransaccionEtiquetasForm();
        $etiquetasForm->preparar($model);
        $recibosForm = new TransaccionRecibosForm();

        if (Yii::$app->request->isPost) {

            $formularioValido = $this->cargarFormulario(
                $model,
                true
            );

            $etiquetasValidas = $this->cargarEtiquetas(
                $etiquetasForm
            );

            $recibosValidos = $recibosForm->cargar();
            if ($recibosForm->archivos && $model->clase_movimiento_id !== 'G') {
                $recibosForm->addError('archivos', 'Solo puedes adjuntar recibos a gastos.');
                $recibosValidos = false;
            }

            if ($formularioValido && $etiquetasValidas && $recibosValidos) {

                $model->usuario_id = $usuarioId;
                $model->crea_usuario_id = $usuarioId;
                $model->crea_fecha = date('Y-m-d H:i:s');

                $model->modi_usuario_id = null;
                $model->modi_fecha = null;

                if ($model->grupo_id !== null) {

                    $grupoId = filter_var(
                        $model->grupo_id,
                        FILTER_VALIDATE_INT
                    );

                    if ($grupoId === false
                        || $grupoId <= 0
                        || !GrupoMiembro::puedeColaborar($grupoId)) {

                        throw new ForbiddenHttpException(
                            'No tienes permiso para crear movimientos en ese grupo.'
                        );
                    }
                }

                if ($this->guardarMovimiento(
                    $model,
                    $etiquetasForm,
                    $recibosForm
                )) {

                    Yii::$app->session->setFlash(
                        'success',
                        'Movimiento registrado correctamente.'
                    );

                    return $this->redirect([
                        'view',
                        'id' => $model->id,
                    ]);
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
            'etiquetasForm' => $etiquetasForm,
            'recibosForm' => $recibosForm,
        ]);
    }

    /**
     * Edición de un movimiento autorizado.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if (!$this->puedeEditar($model)) {
            throw new ForbiddenHttpException(
                'No tienes permiso para modificar este movimiento.'
            );
        }

        // Conservar los valores originales.
        $anteriores = $model->getOldAttributes();

        // Recuperar las etiquetas ya asociadas.
        $etiquetasForm = new TransaccionEtiquetasForm();
        $etiquetasForm->preparar($model);
        $recibosForm = new TransaccionRecibosForm();

        if (Yii::$app->request->isPost) {

            $formularioValido = $this->cargarFormulario(
                $model,
                false
            );

            $etiquetasValidas = $this->cargarEtiquetas(
                $etiquetasForm
            );

            $recibosValidos = $recibosForm->cargar();
            if ($recibosForm->archivos && $model->clase_movimiento_id !== 'G') {
                $recibosForm->addError('archivos', 'Solo puedes adjuntar recibos a gastos.');
                $recibosValidos = false;
            }

            if ($formularioValido && $etiquetasValidas && $recibosValidos) {

                // Proteger propietario, ámbito y auditoría.
                $model->usuario_id = $anteriores['usuario_id'];
                $model->grupo_id = $anteriores['grupo_id'];
                $model->crea_usuario_id = $anteriores['crea_usuario_id'];
                $model->crea_fecha = $anteriores['crea_fecha'];

                $model->modi_usuario_id = (int) Yii::$app->user->id;
                $model->modi_fecha = date('Y-m-d H:i:s');

                if ($this->guardarMovimiento(
                    $model,
                    $etiquetasForm,
                    $recibosForm,
                    $anteriores
                )) {

                    Yii::$app->session->setFlash(
                        'success',
                        'Movimiento actualizado correctamente.'
                    );

                    return $this->redirect([
                        'view',
                        'id' => $model->id,
                    ]);
                }
            }
        }

        // Si hubo una petición manipulada, mostrar los valores protegidos reales.
        if ($model->getVencimientos()->exists()) {
            foreach (['cuenta_id', 'categoria_id', 'fecha', 'clase_movimiento_id', 'importe'] as $campo) {
                $model->$campo = $anteriores[$campo];
            }
        }

        return $this->render('update', [
            'model' => $model,
            'etiquetasForm' => $etiquetasForm,
            'recibosForm' => $recibosForm,
        ]);
    }

    /**
     * Borrado autorizado por POST. Protege los pagos de vencimientos y
     * elimina las asociaciones por CASCADE. Los archivos se limpian tras el commit.
     */
    public function actionDelete($id)
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new NotFoundHttpException('El movimiento solicitado no está disponible.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        $rutas = [];

        try {
            // Bloquear el movimiento mientras se comprueban las dependencias.
            $model = Transaccion::findBySql(
                'SELECT * FROM {{%transacciones}} WHERE id = :id FOR UPDATE',
                [':id' => $id]
            )->one();

            if ($model === null) {
                throw new NotFoundHttpException('El movimiento solicitado no está disponible.');
            }
            if (!$this->puedeBorrar($model)) {
                throw new ForbiddenHttpException('No tienes permiso para borrar este movimiento.');
            }

            if (Vencimiento::find()->where(['transaccion_id' => $model->id])->exists()) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error',
                    'No se puede borrar un movimiento vinculado a un vencimiento.');
                return $this->redirect(['view', 'id' => $id]);
            }

            // Conservar los nombres internos antes de que CASCADE borre las filas.
            $nombres = TransaccionRecibo::find()->select('nombre')
                ->where(['transaccion_id' => $id])->distinct()->column();
            foreach ($nombres as $nombre) {
                // No eliminar un archivo si otra transacción todavía lo referencia.
                if (TransaccionRecibo::find()->where(['nombre' => $nombre])
                    ->andWhere(['<>', 'transaccion_id', $id])->exists()) {
                    continue;
                }
                $rutas[] = $this->rutaRecibo((string) $nombre);
            }

            if ($model->delete() !== 1) {
                throw new \RuntimeException('No se pudo borrar el movimiento.');
            }
            $transaction->commit();
        } catch (\yii\web\HttpException $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($transaction->isActive) {
                $transaction->rollBack();
            }
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido borrar el movimiento.');
            return $this->redirect(['view', 'id' => $id]);
        }

        // No borrar archivos antes del commit: un rollback dejaría recibos sin fichero.
        $fallos = false;
        foreach ($rutas as $ruta) {
            try {
                ReciboAlmacen::eliminarRuta($ruta);
            } catch (\Throwable $e) {
                $fallos = true;
                Yii::error(['movimiento' => $id, 'archivo' => $ruta, 'error' => $e->getMessage()], __METHOD__);
            }
        }

        Yii::$app->session->setFlash('success', 'Movimiento eliminado correctamente.');
        if ($fallos) {
            Yii::$app->session->setFlash('warning',
                'El movimiento se ha eliminado, pero queda pendiente la limpieza de algún archivo de recibo.');
        }
        return $this->redirect(['index']);
    }

    /**
     * Carpeta custodiada común para la subida y el borrado de recibos.
     * El entorno local de pruebas puede definir un alias independiente.
     */
    private function rutaRecibo(string $nombre): string
    {
        return ReciboAlmacen::ruta($nombre);
    }

    /** Entrega un recibo solo a quien pueda consultar su movimiento. */
    public function actionVerRecibo($id)
    {
        return $this->enviarRecibo($id, true);
    }

    public function actionDescargarRecibo($id)
    {
        return $this->enviarRecibo($id, false);
    }

    private function enviarRecibo($id, bool $inline)
    {
        $recibo = $this->buscarRecibo($id);
        if (!$recibo->transaccion || !$this->puedeVer($recibo->transaccion)) {
            // Los comprobantes no tienen excepción administrativa de lectura global.
            throw new NotFoundHttpException('El recibo solicitado no está disponible.');
        }
        try {
            $ruta = $this->rutaRecibo((string) $recibo->nombre);
            if (!isset(TransaccionRecibosForm::MIME_EXTENSION[$recibo->tipo_mime])
                || is_link($ruta) || !is_file($ruta) || !is_readable($ruta)) {
                throw new \RuntimeException('Fichero de recibo ausente o inválido.');
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($ruta);
            if ($mime !== $recibo->tipo_mime || filesize($ruta) !== (int) $recibo->tamanio) {
                throw new \RuntimeException('El fichero no coincide con sus metadatos.');
            }
        } catch (\Throwable $e) {
            Yii::error($e, __METHOD__);
            throw new NotFoundHttpException('El archivo del recibo no está disponible.');
        }
        // Nombre de descarga sin caracteres de control ni rutas.
        $nombre = basename(str_replace('\\', '/', (string) $recibo->nombre_original));
        $nombre = preg_replace('/[\x00-\x1F\x7F]/', '', $nombre);
        if ($nombre === '' || !mb_check_encoding($nombre, 'UTF-8')) {
            $nombre = 'recibo.' . TransaccionRecibosForm::MIME_EXTENSION[$mime];
        }
        $respuesta = Yii::$app->response->sendFile($ruta, $nombre, [
            'mimeType' => $mime,
            'inline' => $inline,
        ]);
        $respuesta->headers->set('Cache-Control', 'private, no-store');
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        return $respuesta;
    }

    private function buscarRecibo($id): TransaccionRecibo
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0 || !($recibo = TransaccionRecibo::findOne($id))) {
            throw new NotFoundHttpException('El recibo solicitado no está disponible.');
        }
        return $recibo;
    }

    /** Elimina un recibo individual con el mismo permiso que la edición. */
    public function actionEliminarRecibo($id)
    {
        $recibo = $this->buscarRecibo($id);
        $movimientoId = (int) $recibo->transaccion_id;
        $tx = Yii::$app->db->beginTransaction();
        $ruta = null;
        try {
            // Orden de bloqueo común con el borrado y la edición del movimiento.
            $model = Transaccion::findBySql(
                'SELECT * FROM {{%transacciones}} WHERE id = :id FOR UPDATE',
                [':id' => $movimientoId]
            )->one();
            if ($model === null) {
                throw new NotFoundHttpException('El movimiento solicitado no está disponible.');
            }
            if (!$this->puedeEditar($model)) {
                throw new ForbiddenHttpException('No tienes permiso para eliminar este recibo.');
            }
            $recibo = TransaccionRecibo::findBySql(
                'SELECT * FROM {{%transacciones_recibos}} WHERE id = :id AND transaccion_id = :mov FOR UPDATE',
                [':id' => $recibo->id, ':mov' => $movimientoId]
            )->one();
            if ($recibo === null) {
                throw new NotFoundHttpException('El recibo solicitado no está disponible.');
            }
            if (!TransaccionRecibo::find()->where(['nombre' => $recibo->nombre])
                ->andWhere(['<>', 'id', $recibo->id])->exists()) {
                $ruta = $this->rutaRecibo((string) $recibo->nombre);
            }
            if ($recibo->delete() !== 1) {
                throw new \RuntimeException('No se pudo eliminar el recibo.');
            }
            $tx->commit();
        } catch (\yii\web\HttpException $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido eliminar el recibo.');
            return $this->redirect(['view', 'id' => $movimientoId]);
        }
        Yii::$app->session->setFlash('success', 'Recibo eliminado correctamente.');
        if ($ruta !== null) {
            try {
                ReciboAlmacen::eliminarRuta($ruta);
            } catch (\Throwable $e) {
                Yii::error($e, __METHOD__);
                Yii::$app->session->setFlash('warning', 'El recibo se ha eliminado, pero queda pendiente la limpieza del archivo.');
            }
        }
        return $this->redirect(['view', 'id' => $movimientoId]);
    }

    /**
     * Carga exclusivamente los campos permitidos.
     */
    private function cargarFormulario(Transaccion $model, $esAlta)
    {
        $datos = Yii::$app->request->post('Transaccion', []);

        if (!is_array($datos)) {

            $model->addError(
                'descripcion',
                'Los datos del formulario no son válidos.'
            );

            return false;
        }

        $permitidos = [
            'cuenta_id',
            'categoria_id',
            'clase_movimiento_id',
            'importe',
            'fecha',
            'descripcion',
            'notas',
        ];

        if ($esAlta) {
            $permitidos[] = 'grupo_id';
        }

        foreach ($permitidos as $campo) {

            if (!array_key_exists($campo, $datos)) {
                continue;
            }

            $valor = $datos[$campo];

            if ($valor !== null
                && !is_string($valor)
                && !is_int($valor)
                && !is_float($valor)) {

                $model->addError(
                    $campo,
                    'El valor introducido no es válido.'
                );

                return false;
            }

            $model->$campo = $valor;
        }

        if ($esAlta && $model->grupo_id === '') {
            $model->grupo_id = null;
        }

        return true;
    }

    /**
     * Carga y valida la selección de etiquetas.
     */
    private function cargarEtiquetas(
        TransaccionEtiquetasForm $etiquetasForm
    ) {
        $datos = Yii::$app->request->post(
            'TransaccionEtiquetasForm'
        );

        if (!is_array($datos)
            || !array_key_exists('etiquetaIds', $datos)) {

            $etiquetasForm->addError(
                'etiquetaIds',
                'No se ha recibido correctamente la selección de etiquetas.'
            );

            return false;
        }

        $etiquetasForm->etiquetaIds = $datos['etiquetaIds'];

        return $etiquetasForm->validate();
    }

    /**
     * Guarda el movimiento, las etiquetas y los metadatos de recibos de forma atómica.
     */
    private function guardarMovimiento(
        Transaccion $model,
        TransaccionEtiquetasForm $etiquetasForm,
        TransaccionRecibosForm $recibosForm,
        $anteriores = null
    ) {
        $eraNuevo = $model->isNewRecord;

        $estadoAnterior = $eraNuevo
            ? null
            : $model->getOldAttributes();

        $transaction = null;
        $rutasNuevas = [];

        try {

            $transaction = Yii::$app->db->beginTransaction();

            if (!$eraNuevo) {
                $actual = Transaccion::findBySql(
                    'SELECT * FROM {{%transacciones}} WHERE id = :id FOR UPDATE',
                    [':id' => $model->id]
                )->one();
                if ($actual === null || !$this->puedeEditar($actual)
                    || $actual->getAttributes() != $estadoAnterior) {
                    $transaction->rollBack();
                    $model->addError('descripcion', 'El movimiento ha cambiado o ya no está autorizado. Recarga la ficha.');
                    return false;
                }
                if ($model->clase_movimiento_id !== 'G' && $actual->getTransaccionesRecibos()->exists()) {
                    $transaction->rollBack();
                    $model->addError('clase_movimiento_id', 'Elimina antes los recibos para convertir el gasto en ingreso.');
                    return false;
                }
            }

            // Guardar primero el movimiento.
            if (!$model->save()) {

                $transaction->rollBack();

                return false;
            }

            // Guardar las asociaciones con etiquetas.
            if (!$etiquetasForm->sincronizar()) {

                $transaction->rollBack();

                $this->restaurarEstadoModelo(
                    $model,
                    $eraNuevo,
                    $estadoAnterior
                );

                return false;
            }

            // Registrar los archivos y sus metadatos dentro de la misma operación.
            $orden = (int) $model->getTransaccionesRecibos()->max('orden');
            foreach ($recibosForm->getMetadatos() as $datos) {
                $nombre = ReciboAlmacen::guardar($datos, $rutasNuevas);
                $recibo = new TransaccionRecibo([
                    'transaccion_id' => $model->id,
                    'nombre' => $nombre,
                    'nombre_original' => $datos['original'],
                    'tipo_mime' => $datos['mime'],
                    'tamanio' => $datos['bytes'],
                    'orden' => ++$orden,
                    'crea_usuario_id' => (int) Yii::$app->user->id,
                    'crea_fecha' => date('Y-m-d H:i:s'),
                ]);
                if (!$recibo->save()) {
                    throw new \RuntimeException('No se pudieron guardar los metadatos del recibo.');
                }
            }
            $transaction->commit();

        } catch (\Throwable $e) {

            if ($transaction !== null
                && $transaction->isActive) {

                $transaction->rollBack();
            }

            foreach ($rutasNuevas as $rutaNueva) {
                try {
                    ReciboAlmacen::eliminarRuta($rutaNueva);
                } catch (\Throwable $limpieza) {
                    Yii::error($limpieza, __METHOD__);
                }
            }
            $this->restaurarEstadoModelo(
                $model,
                $eraNuevo,
                $estadoAnterior
            );

            Yii::error($e, __METHOD__);

            $model->addError(
                'descripcion',
                'No se ha podido guardar el movimiento, sus etiquetas o sus recibos.'
            );

            return false;
        }

        // Evaluar las alertas después del commit.
        try {

            if ($anteriores === null) {

                AlertaPresupuesto::evaluar($model);

            } else {

                AlertaPresupuesto::evaluar(
                    $model,
                    $anteriores
                );
            }

        } catch (\Throwable $e) {

            Yii::error($e, __METHOD__);

            Yii::$app->session->setFlash(
                'warning',
                'El movimiento se ha guardado, pero no se ha podido evaluar la alerta de presupuesto.'
            );
        }

        return true;
    }

    /**
     * Restaura el estado del modelo después de un rollback.
     */
    private function restaurarEstadoModelo(
        Transaccion $model,
        $eraNuevo,
        $estadoAnterior
    ) {
        if ($eraNuevo) {

            $model->id = null;
            $model->setOldAttributes(null);

        } else {

            $model->setOldAttributes($estadoAnterior);
        }
    }

    /**
     * No permite consultar datos globales si no se confirma su auditoría.
     */
    private function registrarConsultaGlobal(string $texto): void
    {
        try {
            if (Registro::registrar(
                Registro::CLASE_SEGURIDAD,
                'transacciones',
                $texto
            )) {
                return;
            }
            Yii::error('No se pudo guardar la auditoría de acceso global.', __METHOD__);
        } catch (\Throwable $e) {
            Yii::error($e, __METHOD__);
        }

        throw new ServerErrorHttpException(
            'No se ha podido registrar la auditoría del acceso global.'
        );
    }

    /**
     * Comprueba el permiso de lectura.
     */
    private function puedeVer(Transaccion $model)
    {
        if ($model->grupo_id === null) {

            return (int) $model->usuario_id
                === (int) Yii::$app->user->id;
        }

        return GrupoMiembro::puedeVer($model->grupo_id);
    }

    /**
     * Comprueba el permiso de edición.
     */
    private function puedeEditar(Transaccion $model)
    {
        // Misma regla acordada para editar y borrar movimientos.
        return $this->puedeBorrar($model);
    }

    /**
     * Personal: dueño. Grupo: G cualquiera, C solo los creados por él.
     * No hay excepción administrativa global para el borrado.
     */
    private function puedeBorrar(Transaccion $model): bool
    {
        $usuarioId = (int) Yii::$app->user->id;
        if ($model->grupo_id === null) {
            return (int) $model->usuario_id === $usuarioId;
        }
        if (GrupoMiembro::puedeGestionar($model->grupo_id)) {
            return true;
        }
        return GrupoMiembro::puedeColaborar($model->grupo_id)
            && $model->crea_usuario_id !== null
            && (int) $model->crea_usuario_id === $usuarioId;
    }

    /**
     * Localiza una transacción por su identificador.
     */
    protected function findModel($id)
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);

        if ($id === false || $id <= 0) {

            throw new NotFoundHttpException(
                'El movimiento solicitado no está disponible.'
            );
        }

        $model = Transaccion::findOne($id);

        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException(
            'El movimiento solicitado no está disponible.'
        );
    }
}
