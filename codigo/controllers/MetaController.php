<?php

namespace app\controllers;

use Yii;
use app\models\C4Acceso;
use app\models\Cuenta;
use app\models\Grupo;
use app\models\GrupoMiembro;
use app\models\Meta;
use app\models\MetaAportacion;
use app\models\MetaSearch;
use app\models\Registro;
use app\models\UsuarioAviso;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Controlador CRUD de metas de ahorro y gestión transaccional de aportaciones y retiradas.
 */
class MetaController extends Controller
{
    /**
     * {@inheritdoc}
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
                    'delete' => ['POST'],
                    'aportar' => ['POST'],
                    'eliminar-aportacion' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Registra un evento en el log del sistema sin interrumpir el flujo principal.
     *
     * @param string $texto Descripción del evento.
     * @param string $clase Clase de registro (I, A, E, S, D).
     * @return void
     */
    private function registrar($texto, $clase = Registro::CLASE_INFO)
    {
        try {
            if (!Registro::registrar($clase, 'metas', $texto)) {
                Yii::warning('No se pudo guardar el registro de actividad en metas.', __METHOD__);
            }
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), __METHOD__);
        }
    }

    /**
     * Busca una meta comprobando permisos de acceso sobre su ámbito.
     *
     * @param int $id Identificador de la meta.
     * @param string $nivel 'ver', 'aportar' o 'gestionar'.
     * @return Meta
     * @throws NotFoundHttpException Si la meta no existe o el usuario no tiene acceso.
     */
    private function buscarMeta($id, $nivel = 'ver')
    {
        $meta = Meta::findOne((int) $id);
        $uid = (int) Yii::$app->user->id;
        if ($meta === null) {
            throw new NotFoundHttpException('La meta solicitada no está disponible.');
        }

        $permitido = false;
        if ($nivel === 'gestionar') {
            $permitido = $meta->puedeGestionar($uid);
        } elseif ($nivel === 'aportar') {
            $permitido = $meta->puedeAportar($uid);
        } else {
            $permitido = $meta->puedeVer($uid);
        }

        if (!$permitido) {
            throw new NotFoundHttpException('La meta solicitada no está disponible.');
        }

        return $meta;
    }

    /**
     * Lista las metas accesibles del usuario conectado junto con filtros y resumen.
     *
     * @return string
     */
    public function actionIndex()
    {
        $uid = (int) Yii::$app->user->id;
        Meta::sincronizarVencidas($uid);
        $searchModel = new MetaSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $uid);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'ambitosFiltro' => $this->obtenerAmbitosFiltro($uid),
            'puedeCrearGrupal' => !empty(GrupoMiembro::idsGruposDelUsuario($uid, GrupoMiembro::PERMISO_GESTOR)),
        ]);
    }

    /**
     * Muestra el detalle de una meta, su progreso, el formulario de aportación/retirada
     * y el historial ordenado de movimientos de ahorro.
     *
     * @param int $id Identificador de la meta.
     * @return string
     */
    public function actionView($id)
    {
        $meta = $this->buscarMeta($id, 'ver');
        $uid = (int) Yii::$app->user->id;
        if ($meta->clase_estado_id === Meta::ESTADO_EN_PROGRESO
            && $meta->fecha_limite !== null
            && $meta->fecha_limite < date('Y-m-d')) {
            Meta::sincronizarVencidas($uid);
            $meta->refresh();
        }

        $aportacionesProvider = new ActiveDataProvider([
            'query' => MetaAportacion::find()
                ->with('usuario')
                ->where(['meta_id' => (int) $meta->id])
                ->orderBy(['fecha' => SORT_DESC, 'id' => SORT_DESC]),
            'pagination' => ['pageSize' => 10],
            'sort' => false,
        ]);

        return $this->render('view', [
            'model' => $meta,
            'aportacionesProvider' => $aportacionesProvider,
            'puedeAportar' => $meta->puedeAportar($uid) && $meta->clase_estado_id !== Meta::ESTADO_CANCELADA,
            'puedeGestionar' => $meta->puedeGestionar($uid),
        ]);
    }

    /**
     * Crea una nueva meta de ahorro personal o de un grupo gestionado por el usuario.
     *
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $uid = (int) Yii::$app->user->id;
        $meta = new Meta([
            'usuario_id' => $uid,
            'clase_estado_id' => Meta::ESTADO_EN_PROGRESO,
            'crea_usuario_id' => $uid,
        ]);

        if (Yii::$app->request->isPost) {
            $this->cargarYValidarMeta($meta, $uid, true);
            if (!$meta->hasErrors()) {
                $meta->clase_estado_id = $this->calcularEstadoCoherente(
                    $meta->clase_estado_id,
                    0.0,
                    (float) $meta->importe_objetivo,
                    $meta->fecha_limite
                );
                if ($meta->save(false)) {
                    $this->registrar('Meta creada: ' . $meta->id);
                    Yii::$app->session->setFlash('success', 'Meta de ahorro creada correctamente.');
                    return $this->redirect(['view', 'id' => $meta->id]);
                }
            }
        }

        return $this->render('create', [
            'model' => $meta,
            'gruposGestionables' => $this->obtenerGruposGestionables($uid),
            'cuentasAutorizadas' => Cuenta::listaActivas($uid, null, false, GrupoMiembro::PERMISO_GESTOR),
        ]);
    }

    /**
     * Edita una meta existente (solo dueño en personal o gestor G en grupo).
     *
     * @param int $id Identificador de la meta.
     * @return string|\yii\web\Response
     */
    public function actionUpdate($id)
    {
        $meta = $this->buscarMeta($id, 'gestionar');
        $uid = (int) Yii::$app->user->id;
        $estadoAnterior = $meta->clase_estado_id;

        if (Yii::$app->request->isPost) {
            $this->cargarYValidarMeta($meta, $uid, false);
            if (!$meta->hasErrors()) {
                $saldo = $meta->getImporteAhorrado();
                if ($meta->clase_estado_id !== Meta::ESTADO_CANCELADA) {
                    $meta->clase_estado_id = $this->calcularEstadoCoherente(
                        $meta->clase_estado_id,
                        $saldo,
                        (float) $meta->importe_objetivo,
                        $meta->fecha_limite
                    );
                }

                if ($meta->save(false)) {
                    $this->registrar('Meta actualizada: ' . $meta->id);
                    if ($estadoAnterior !== Meta::ESTADO_COMPLETADA && $meta->clase_estado_id === Meta::ESTADO_COMPLETADA) {
                        $this->notificarObjetivoAlcanzadoSeguro($meta);
                    }
                    Yii::$app->session->setFlash('success', 'Meta actualizada correctamente.');
                    return $this->redirect(['view', 'id' => $meta->id]);
                }
            }
        }

        $cuentasAutorizadas = $meta->grupo_id === null
            ? Cuenta::listaActivas($uid, null, true)
            : Cuenta::listaActivas($uid, (int) $meta->grupo_id, false, GrupoMiembro::PERMISO_GESTOR);

        return $this->render('update', [
            'model' => $meta,
            'gruposGestionables' => $this->obtenerGruposGestionables($uid),
            'cuentasAutorizadas' => $cuentasAutorizadas,
        ]);
    }

    /**
     * Elimina una meta existente (y en cascada sus aportaciones en BD).
     *
     * @param int $id Identificador de la meta.
     * @return \yii\web\Response
     */
    public function actionDelete($id)
    {
        $meta = $this->buscarMeta($id, 'gestionar');
        $metaId = (int) $meta->id;
        $meta->delete();
        $this->registrar('Meta eliminada: ' . $metaId);
        Yii::$app->session->setFlash('success', 'Meta eliminada correctamente.');

        return $this->redirect(['index']);
    }

    /**
     * Registra una aportación o retirada sobre una meta dentro de una transacción con bloqueo FOR UPDATE.
     * Impide que el saldo acumulado sea negativo y actualiza el estado y aviso de objetivo.
     *
     * @param int $id Identificador de la meta.
     * @return \yii\web\Response
     */
    public function actionAportar($id)
    {
        $meta = $this->buscarMeta($id, 'aportar');
        $uid = (int) Yii::$app->user->id;

        $tipo = trim((string) Yii::$app->request->post('tipo', 'aportar'));
        $cantidadRaw = str_replace(',', '.', trim((string) Yii::$app->request->post('cantidad', '')));
        $fecha = trim((string) Yii::$app->request->post('fecha', date('Y-m-d')));
        $notas = trim((string) Yii::$app->request->post('notas', ''));

        if (!in_array($tipo, ['aportar', 'retirar'], true)) {
            Yii::$app->session->setFlash('error', 'Tipo de operación no válido.');
            return $this->redirect(['view', 'id' => $meta->id]);
        }
        if ($cantidadRaw === '' || !preg_match('/^\d+(?:\.\d{1,2})?$/', $cantidadRaw)) {
            Yii::$app->session->setFlash('error', 'Introduce un importe positivo válido (máximo 2 decimales).');
            return $this->redirect(['view', 'id' => $meta->id]);
        }

        $cantidad = (float) $cantidadRaw;
        if ($cantidad <= 0 || $cantidad > 9999999999.99) {
            Yii::$app->session->setFlash('error', 'El importe debe ser mayor que 0.');
            return $this->redirect(['view', 'id' => $meta->id]);
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
        if ($dt === false || $dt->format('Y-m-d') !== $fecha) {
            Yii::$app->session->setFlash('error', 'La fecha debe tener el formato AAAA-MM-DD.');
            return $this->redirect(['view', 'id' => $meta->id]);
        }

        $importe = $tipo === 'retirar' ? -$cantidad : $cantidad;
        $db = Yii::$app->db;
        $tx = $db->beginTransaction();
        $objetivoAlcanzado = false;

        try {
            $locked = $db->createCommand('SELECT id FROM {{%metas}} WHERE id = :id FOR UPDATE', [':id' => (int) $meta->id])->queryScalar();
            if ($locked === false || !$meta->refresh()) {
                throw new NotFoundHttpException('La meta solicitada no está disponible.');
            }
            if (!$meta->puedeAportar($uid)) {
                throw new ForbiddenHttpException('No tienes permiso para operar en esta meta.');
            }
            if ($meta->clase_estado_id === Meta::ESTADO_CANCELADA) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'No se pueden registrar aportaciones en una meta cancelada.');
                return $this->redirect(['view', 'id' => $meta->id]);
            }

            $saldoActual = (float) (MetaAportacion::find()->where(['meta_id' => (int) $meta->id])->sum('importe') ?? 0);
            $nuevoSaldo = round($saldoActual + $importe, 2);

            if ($importe < 0 && $nuevoSaldo < 0) {
                $tx->rollBack();
                // C1 - T04: Formato monetario regional con la divisa real de la meta.
                $divisa = $meta->getDivisa();
                $fmt = Yii::$app->formatter;

                Yii::$app->session->setFlash(
                    'error',
                    sprintf(
                        'No puedes retirar %s porque el saldo acumulado actual es de %s y no puede quedar negativo.',
                        $fmt->asCurrency($cantidad, $divisa),
                        $fmt->asCurrency($saldoActual, $divisa)
                    )
                );

                return $this->redirect(['view', 'id' => $meta->id]);
            }
            $aportacion = new MetaAportacion([
                'meta_id' => (int) $meta->id,
                'usuario_id' => $uid,
                'importe' => $importe,
                'fecha' => $fecha,
                'notas' => $notas !== '' ? $notas : null,
            ]);
            if (!$aportacion->save()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', implode(' ', $aportacion->getFirstErrors()));
                return $this->redirect(['view', 'id' => $meta->id]);
            }

            $estadoPrevio = $meta->clase_estado_id;
            $nuevoEstado = $this->calcularEstadoCoherente(
                $estadoPrevio,
                $nuevoSaldo,
                (float) $meta->importe_objetivo,
                $meta->fecha_limite
            );

            if ($nuevoEstado !== $estadoPrevio) {
                $meta->clase_estado_id = $nuevoEstado;
                $meta->modi_usuario_id = $uid;
                $meta->modi_fecha = date('Y-m-d H:i:s');
                if (!$meta->save(false, ['clase_estado_id', 'modi_usuario_id', 'modi_fecha'])) {
                    throw new \RuntimeException('No se pudo actualizar el estado de la meta.');
                }
            }

            $objetivoAlcanzado = ($estadoPrevio !== Meta::ESTADO_COMPLETADA && $nuevoEstado === Meta::ESTADO_COMPLETADA);
            $tx->commit();
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        }

        $this->registrar(($importe > 0 ? 'Aportación' : 'Retirada') . ' en meta #' . $meta->id . ': ' . $importe);
        if ($objetivoAlcanzado) {
            $this->notificarObjetivoAlcanzadoSeguro($meta);
        }

        Yii::$app->session->setFlash(
            'success',
            $importe > 0
                ? 'Aportación registrada correctamente.'
                : 'Retirada registrada correctamente.'
        );

        return $this->redirect(['view', 'id' => $meta->id]);
    }

    /**
     * Elimina una aportación concreta bajo bloqueo transaccional garantizando que el acumulado
     * restante de la meta nunca quede por debajo de cero.
     *
     * @param int $id Identificador de la aportación.
     * @return \yii\web\Response
     */
    public function actionEliminarAportacion($id)
    {
        $aportacion = MetaAportacion::findOne((int) $id);
        if ($aportacion === null || $aportacion->meta === null) {
            throw new NotFoundHttpException('La aportación solicitada no está disponible.');
        }

        $meta = $aportacion->meta;
        $uid = (int) Yii::$app->user->id;
        $autorizado = $meta->puedeGestionar($uid)
            || ($meta->puedeAportar($uid) && (int) $aportacion->usuario_id === $uid);
        if (!$autorizado) {
            throw new NotFoundHttpException('La aportación solicitada no está disponible.');
        }

        $db = Yii::$app->db;
        $tx = $db->beginTransaction();

        try {
            $db->createCommand('SELECT id FROM {{%metas}} WHERE id = :id FOR UPDATE', [':id' => (int) $meta->id])->queryScalar();
            $meta->refresh();
            $aportacionActual = MetaAportacion::findOne((int) $id);
            if ($aportacionActual === null) {
                $tx->commit();
                return $this->redirect(['view', 'id' => $meta->id]);
            }

            $saldoTrasBorrado = round(
                (float) (MetaAportacion::find()
                    ->where(['meta_id' => (int) $meta->id])
                    ->andWhere(['<>', 'id', (int) $aportacionActual->id])
                    ->sum('importe') ?? 0),
                2
            );

            if ($saldoTrasBorrado < 0) {
                $tx->rollBack();
                Yii::$app->session->setFlash(
                    'error',
                    'No puedes eliminar esta aportación porque el saldo acumulado quedaría en negativo por retiradas posteriores.'
                );
                return $this->redirect(['view', 'id' => $meta->id]);
            }

            $aportacionActual->delete();

            if ($meta->clase_estado_id !== Meta::ESTADO_CANCELADA) {
                $nuevoEstado = $this->calcularEstadoCoherente(
                    $meta->clase_estado_id,
                    $saldoTrasBorrado,
                    (float) $meta->importe_objetivo,
                    $meta->fecha_limite
                );
                if ($nuevoEstado !== $meta->clase_estado_id) {
                    $meta->clase_estado_id = $nuevoEstado;
                    $meta->modi_usuario_id = $uid;
                    $meta->modi_fecha = date('Y-m-d H:i:s');
                    $meta->save(false, ['clase_estado_id', 'modi_usuario_id', 'modi_fecha']);
                }
            }

            $tx->commit();
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        }

        $this->registrar('Aportación eliminada #' . (int) $id . ' de meta #' . $meta->id);
        Yii::$app->session->setFlash('success', 'Movimiento eliminado del historial de la meta.');

        return $this->redirect(['view', 'id' => $meta->id]);
    }

    /**
     * Carga explícitamente los campos permitidos de una meta, valida ámbito, cuenta y estado
     * sin permitir asignación masiva de propietario ni campos de auditoría.
     *
     * @param Meta $meta Modelo de meta a rellenar.
     * @param int $uid Usuario autenticado.
     * @param bool $esNueva True en alta, false en edición.
     * @return void
     */
    private function cargarYValidarMeta(Meta $meta, $uid, $esNueva)
    {
        $datos = Yii::$app->request->post('Meta', []);
        if (!is_array($datos)) {
            return;
        }

        $campos = ['nombre', 'descripcion', 'importe_objetivo', 'fecha_limite', 'cuenta_id'];
        if ($esNueva) {
            $campos[] = 'grupo_id';
        } else {
            $campos[] = 'clase_estado_id';
        }

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $datos) && is_scalar($datos[$campo])) {
                $valor = trim((string) $datos[$campo]);
                if ($campo === 'importe_objetivo') {
                    $valor = str_replace(',', '.', $valor);
                }
                $meta->$campo = ($valor === '') ? null : $valor;
            }
        }

        if ($esNueva) {
            $meta->usuario_id = $uid;
            $meta->crea_usuario_id = $uid;
            $meta->clase_estado_id = Meta::ESTADO_EN_PROGRESO;
        } else {
            $meta->modi_usuario_id = $uid;
            $meta->modi_fecha = date('Y-m-d H:i:s');
        }

        if ($meta->grupo_id !== null && !GrupoMiembro::puedeGestionar((int) $meta->grupo_id, $uid)) {
            throw new ForbiddenHttpException('Solo un gestor activo del grupo puede asociar metas a ese grupo.');
        }

        $meta->validate();

        if ($meta->importe_objetivo !== null && !$meta->hasErrors('importe_objetivo')) {
            $valorStr = (string) $meta->importe_objetivo;
            if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $valorStr) || (float) $meta->importe_objetivo > 9999999999.99) {
                $meta->addError('importe_objetivo', 'Importe fuera de rango o con más de dos decimales.');
            }
        }

        if ($meta->cuenta_id !== null) {
            $queryCuenta = Cuenta::find()->where([
                'id' => (int) $meta->cuenta_id,
                'activa' => Cuenta::ACTIVA_SI,
                'grupo_id' => $meta->grupo_id,
            ]);
            if ($meta->grupo_id === null) {
                $queryCuenta->andWhere(['usuario_id' => (int) $meta->usuario_id]);
            }
            if (!$queryCuenta->exists()) {
                $meta->addError('cuenta_id', 'La cuenta seleccionada no está activa o no pertenece al ámbito de la meta.');
            }
        }
    }

    /**
     * Calcula el estado coherente de una meta según su acumulado actual y fecha límite.
     *
     * @param string $estadoActual Estado actual guardado.
     * @param float $saldoAcumulado Total aportado en la meta.
     * @param float $objetivo Importe objetivo.
     * @param string|null $fechaLimite Fecha límite Y-m-d o null.
     * @return string Código de estado (P, C o V).
     */
    private function calcularEstadoCoherente($estadoActual, $saldoAcumulado, $objetivo, $fechaLimite)
    {
        if ($estadoActual === Meta::ESTADO_CANCELADA) {
            return Meta::ESTADO_CANCELADA;
        }
        if ($objetivo > 0 && $saldoAcumulado >= $objetivo) {
            return Meta::ESTADO_COMPLETADA;
        }
        if ($fechaLimite !== null && $fechaLimite < date('Y-m-d')) {
            return Meta::ESTADO_VENCIDA;
        }
        return Meta::ESTADO_EN_PROGRESO;
    }

    /**
     * Genera avisos de objetivo alcanzado después de confirmar la transacción,
     * capturando errores para no afectar a la operación ya confirmada.
     *
     * @param Meta $meta Meta completada.
     * @return void
     */
    private function notificarObjetivoAlcanzadoSeguro(Meta $meta)
    {
        try {
            $destinatarios = $meta->grupo_id === null
                ? (GrupoMiembro::cuentaOperativa((int) $meta->usuario_id) ? [(int) $meta->usuario_id] : [])
                : GrupoMiembro::idsUsuariosActivosDelGrupo((int) $meta->grupo_id);

            $titulo = 'Meta completada: ' . mb_substr((string) $meta->nombre, 0, 80);

            // C1 - T04: Unifica los importes del aviso sin convertir la divisa.
            $divisa = $meta->getDivisa();
            $fmt = Yii::$app->formatter;

            $ahorrado = $fmt->asCurrency(
                $meta->getImporteAhorrado(),
                $divisa
            );

            $objetivo = $fmt->asCurrency(
                (float) $meta->importe_objetivo,
                $divisa
            );

            $texto = sprintf(
                'Se ha alcanzado el objetivo de la meta "%s" (%s de %s).',
                $meta->nombre,
                $ahorrado,
                $objetivo
            );

            foreach ($destinatarios as $destinoId) {
                $existe = UsuarioAviso::find()->where([
                    'clase_aviso_id' => UsuarioAviso::CLASE_META,
                    'meta_id' => (int) $meta->id,
                    'destino_usuario_id' => (int) $destinoId,
                    'titulo' => $titulo,
                ])->exists();
                if ($existe) {
                    continue;
                }

                $aviso = new UsuarioAviso([
                    'clase_aviso_id' => UsuarioAviso::CLASE_META,
                    'titulo' => $titulo,
                    'texto' => $texto,
                    'destino_usuario_id' => (int) $destinoId,
                    'origen_usuario_id' => null,
                    'grupo_id' => $meta->grupo_id,
                    'meta_id' => (int) $meta->id,
                    'fecha_aviso' => date('Y-m-d H:i:s'),
                    'fecha_lectura' => null,
                ]);
                if (!$aviso->save()) {
                    Yii::warning('No se pudo guardar aviso de meta completada: ' . implode('; ', $aviso->getFirstErrors()), __METHOD__);
                }
            }
        } catch (\Throwable $e) {
            Yii::error('Error generando aviso de meta #' . $meta->id . ': ' . $e->getMessage(), __METHOD__);
        }
    }

    /**
     * Devuelve los grupos donde el usuario tiene permiso de gestor (G) para crear metas compartidas.
     *
     * @param int $uid Identificador del usuario.
     * @return array<int, string>
     */
    private function obtenerGruposGestionables($uid)
    {
        $ids = GrupoMiembro::idsGruposDelUsuario($uid, GrupoMiembro::PERMISO_GESTOR);
        if (empty($ids)) {
            return [];
        }
        return Grupo::find()
            ->select(['nombre', 'id'])
            ->where(['id' => $ids])
            ->orderBy(['nombre' => SORT_ASC])
            ->indexBy('id')
            ->column();
    }

    /**
     * Devuelve el selector de ámbitos para filtrar el listado de metas.
     *
     * @param int $uid Identificador del usuario.
     * @return array<string, string>
     */
    private function obtenerAmbitosFiltro($uid)
    {
        $opciones = ['personal' => 'Personal'];
        $ids = C4Acceso::grupos($uid);
        if (!empty($ids)) {
            $grupos = Grupo::find()
                ->select(['nombre', 'id'])
                ->where(['id' => $ids])
                ->orderBy(['nombre' => SORT_ASC])
                ->indexBy('id')
                ->column();
            foreach ($grupos as $id => $nombre) {
                $opciones[(string) $id] = 'Grupo: ' . $nombre;
            }
        }
        return $opciones;
    }
}
