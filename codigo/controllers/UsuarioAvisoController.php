<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\GrupoMiembro;
use app\models\Registro;
use app\models\UsuarioAviso;
use app\models\UsuarioAvisoSearch;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Controlador de avisos personales, consultas e incidencias y gestión administrativa.
 * Garantiza aislamiento estricto por destinatario en toda la bandeja personal.
 */
class UsuarioAvisoController extends Controller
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
                        'actions' => ['index', 'view', 'marcar-leido', 'marcar-no-leido', 'marcar-todos-leidos', 'crear-consulta'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        'actions' => ['admin', 'ver-admin', 'aceptar', 'responder', 'purgar-leidos'],
                        'allow' => true,
                        'roles' => ['admin', 'sysadmin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'marcar-leido' => ['POST'],
                    'marcar-no-leido' => ['POST'],
                    'marcar-todos-leidos' => ['POST'],
                    'aceptar' => ['POST'],
                    'responder' => ['POST'],
                    'purgar-leidos' => ['POST'],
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
            if (!Registro::registrar($clase, 'avisos', $texto)) {
                Yii::warning('No se pudo guardar el registro de actividad en avisos.', __METHOD__);
            }
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), __METHOD__);
        }
    }

    /**
     * Busca un aviso personal cuyo destinatario sea exclusivamente el usuario conectado.
     *
     * @param int $id Identificador del aviso.
     * @return UsuarioAviso
     * @throws NotFoundHttpException Si no existe o pertenece a otro usuario.
     */
    private function buscarAvisoPropio($id)
    {
        $aviso = UsuarioAviso::findOne([
            'id' => (int) $id,
            'destino_usuario_id' => (int) Yii::$app->user->id,
        ]);
        if ($aviso === null) {
            throw new NotFoundHttpException('El aviso solicitado no está disponible.');
        }
        return $aviso;
    }

    /**
     * Busca una consulta o incidencia dirigida a administración (destino_usuario_id IS NULL).
     *
     * @param int $id Identificador de la consulta o incidencia.
     * @return UsuarioAviso
     * @throws NotFoundHttpException Si no existe o no es una consulta/incidencia administrativa.
     */
    private function buscarAvisoAdmin($id)
    {
        $aviso = UsuarioAviso::findOne((int) $id);
        if ($aviso === null || !$aviso->esConsultaOIncidenciaAdmin()) {
            throw new NotFoundHttpException('La consulta o incidencia solicitada no está disponible.');
        }
        return $aviso;
    }
    public function actionIndex()
    {
        $uid = (int) Yii::$app->user->id;
        $searchModel = new UsuarioAvisoSearch();

        $enviadasProvider = $searchModel->searchEnviadas($uid);

        // Contar todas las consultas e incidencias pendientes
        // sin modificar la consulta original del proveedor.
        $pendientesQuery = clone $enviadasProvider->query;

        $pendientesRevision = (int) $pendientesQuery
            ->andWhere(['fecha_aceptado' => null])
            ->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->searchBandeja(
                Yii::$app->request->queryParams,
                $uid
            ),
            'enviadasProvider' => $enviadasProvider,
            'noLeidos' => UsuarioAviso::contarNoLeidos($uid),
            'pendientesRevision' => $pendientesRevision,
        ]);
    }

    /**
     * Muestra el detalle de un aviso personal o de una consulta/incidencia propia enviada.
     * No modifica la base de datos en peticiones GET.
     *
     * @param int $id Identificador del aviso.
     * @return string
     * @throws NotFoundHttpException Si el aviso no pertenece al usuario.
     */
    public function actionView($id)
    {
        $uid = (int) Yii::$app->user->id;
        $aviso = UsuarioAviso::findOne((int) $id);

        $esDestinatario = $aviso !== null && (int) $aviso->destino_usuario_id === $uid;
        $esRemitenteAdmin = $aviso !== null
            && $aviso->esConsultaOIncidenciaAdmin()
            && (int) $aviso->origen_usuario_id === $uid;

        if (!$esDestinatario && !$esRemitenteAdmin) {
            throw new NotFoundHttpException('El aviso solicitado no está disponible.');
        }

        return $this->render('view', [
            'model' => $aviso,
            'esDestinatario' => $esDestinatario,
        ]);
    }

    /**
     * Marca como leído por POST un único aviso perteneciente al usuario autenticado.
     *
     * @param int $id Identificador del aviso.
     * @return \yii\web\Response
     */
    public function actionMarcarLeido($id)
    {
        $aviso = $this->buscarAvisoPropio($id);
        $uid = (int) Yii::$app->user->id;

        if ($aviso->fecha_lectura === null) {
            $ahora = date('Y-m-d H:i:s');
            $actualizados = UsuarioAviso::updateAll(
                ['fecha_lectura' => $ahora],
                ['id' => (int) $aviso->id, 'destino_usuario_id' => $uid, 'fecha_lectura' => null]
            );
            if ($actualizados > 0) {
                $this->registrar('Aviso marcado como leído: ' . $aviso->id);
                Yii::$app->session->setFlash('success', 'Aviso marcado como leído.');
            }
        }

        return $this->redirect(Yii::$app->request->post('volver') === 'view' ? ['view', 'id' => $aviso->id] : ['index']);
    }

    /**
     * Marca como no leído por POST un único aviso perteneciente al usuario autenticado.
     *
     * @param int $id Identificador del aviso.
     * @return \yii\web\Response
     */
    public function actionMarcarNoLeido($id)
    {
        $aviso = $this->buscarAvisoPropio($id);
        $uid = (int) Yii::$app->user->id;

        if ($aviso->fecha_lectura !== null) {
            $actualizados = UsuarioAviso::updateAll(
                ['fecha_lectura' => null],
                ['id' => (int) $aviso->id, 'destino_usuario_id' => $uid]
            );
            if ($actualizados > 0) {
                $this->registrar('Aviso marcado como no leído: ' . $aviso->id);
                Yii::$app->session->setFlash('success', 'Aviso marcado como no leído.');
            }
        }

        return $this->redirect(Yii::$app->request->post('volver') === 'view' ? ['view', 'id' => $aviso->id] : ['index']);
    }

    /**
     * Marca como leídos por POST todos los avisos pendientes del usuario autenticado.
     *
     * @return \yii\web\Response
     */
    public function actionMarcarTodosLeidos()
    {
        $uid = (int) Yii::$app->user->id;
        $ahora = date('Y-m-d H:i:s');
        $actualizados = UsuarioAviso::updateAll(
            ['fecha_lectura' => $ahora],
            ['destino_usuario_id' => $uid, 'fecha_lectura' => null]
        );

        if ($actualizados > 0) {
            $this->registrar("Avisos marcados como leídos en lote ($actualizados) para usuario $uid.");
            Yii::$app->session->setFlash('success', "Se han marcado $actualizados avisos como leídos.");
        } else {
            Yii::$app->session->setFlash('info', 'No tienes avisos pendientes de lectura.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Permite a cualquier usuario autenticado enviar una consulta o incidencia al equipo administrador.
     *
     * @return string|\yii\web\Response
     */
    public function actionCrearConsulta()
    {
        $uid = (int) Yii::$app->user->id;
        $model = new UsuarioAviso([
            'clase_aviso_id' => UsuarioAviso::CLASE_CONSULTA,
            'origen_usuario_id' => $uid,
            'destino_usuario_id' => null,
        ]);

        if (Yii::$app->request->isPost) {
            $datos = Yii::$app->request->post('UsuarioAviso', []);
            if (is_array($datos)) {
                $clase = isset($datos['clase_aviso_id']) ? trim((string) $datos['clase_aviso_id']) : '';
                $model->clase_aviso_id = in_array($clase, [UsuarioAviso::CLASE_CONSULTA, UsuarioAviso::CLASE_INCIDENCIA], true)
                    ? $clase
                    : '';
                $model->titulo = isset($datos['titulo']) && is_scalar($datos['titulo']) ? trim((string) $datos['titulo']) : '';
                $model->texto = isset($datos['texto']) && is_scalar($datos['texto']) ? trim((string) $datos['texto']) : '';
            }

            if ($model->clase_aviso_id === '') {
                $model->addError('clase_aviso_id', 'Selecciona si deseas enviar una consulta o una incidencia.');
            }
            if ($model->titulo === null || $model->titulo === '') {
                $model->addError('titulo', 'El título es obligatorio.');
            }
            if ($model->texto === null || $model->texto === '') {
                $model->addError('texto', 'Describe el detalle de tu consulta o incidencia.');
            }

            $model->origen_usuario_id = $uid;
            $model->destino_usuario_id = null;
            $model->fecha_aviso = date('Y-m-d H:i:s');
            $model->fecha_lectura = null;
            $model->fecha_aceptado = null;

            if (!$model->hasErrors() && $model->save()) {
                $this->registrar('Consulta/incidencia enviada: ' . $model->id);
                Yii::$app->session->setFlash('success', 'Tu mensaje se ha enviado al equipo de administración.');
                return $this->redirect(['index']);
            }
        }

        return $this->render('crear-consulta', ['model' => $model]);
    }

    /**
     * Muestra el panel de administración de consultas, incidencias y purga de avisos leídos.
     *
     * @return string
     */
    public function actionAdmin()
    {
        $searchModel = new UsuarioAvisoSearch();
        $diasRetencion = max(1, Configuracion::getEntero(Configuracion::DIAS_RETENCION_AVISOS, 30));

        return $this->render('admin', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->searchAdmin(Yii::$app->request->queryParams),
            'diasRetencion' => $diasRetencion,
        ]);
    }

    /**
     * Muestra el detalle administrativo de una consulta o incidencia y las acciones de respuesta.
     *
     * @param int $id Identificador de la consulta o incidencia.
     * @return string
     */
    public function actionVerAdmin($id)
    {
        return $this->render('ver-admin', [
            'model' => $this->buscarAvisoAdmin($id),
        ]);
    }

    /**
     * Marca una consulta o incidencia como aceptada por el administrador mediante POST.
     *
     * @param int $id Identificador de la consulta o incidencia.
     * @return \yii\web\Response
     */
    public function actionAceptar($id)
    {
        $aviso = $this->buscarAvisoAdmin($id);
        $ahora = date('Y-m-d H:i:s');

        $campos = [];
        if ($aviso->fecha_aceptado === null) {
            $campos['fecha_aceptado'] = $ahora;
        }
        if ($aviso->fecha_lectura === null) {
            $campos['fecha_lectura'] = $ahora;
        }

        if (!empty($campos)) {
            UsuarioAviso::updateAll($campos, ['id' => (int) $aviso->id, 'destino_usuario_id' => null]);
            $this->registrar('Consulta/incidencia aceptada: ' . $aviso->id);
            Yii::$app->session->setFlash('success', 'La solicitud ha sido marcada como aceptada para gestión.');
        }

        return $this->redirect(['ver-admin', 'id' => $aviso->id]);
    }

    /**
     * Responde por POST a una consulta o incidencia enviando una notificación al usuario remitente.
     *
     * @param int $id Identificador de la consulta o incidencia original.
     * @return \yii\web\Response
     */
    public function actionResponder($id)
    {
        $aviso = $this->buscarAvisoAdmin($id);
        $respuesta = trim((string) Yii::$app->request->post('respuesta', ''));

        if ($respuesta === '') {
            Yii::$app->session->setFlash('error', 'Debes escribir un texto de respuesta antes de enviarla.');
            return $this->redirect(['ver-admin', 'id' => $aviso->id]);
        }

        $uidAdmin = (int) Yii::$app->user->id;
        $ahora = date('Y-m-d H:i:s');

        $tx = Yii::$app->db->beginTransaction();
        try {
            $campos = ['fecha_lectura' => $aviso->fecha_lectura ?? $ahora];
            if ($aviso->fecha_aceptado === null) {
                $campos['fecha_aceptado'] = $ahora;
            }
            UsuarioAviso::updateAll($campos, ['id' => (int) $aviso->id, 'destino_usuario_id' => null]);

            $notificado = false;
            if ($aviso->origen_usuario_id !== null && GrupoMiembro::cuentaOperativa((int) $aviso->origen_usuario_id)) {
                $tituloBase = 'Respuesta: ' . ($aviso->titulo ?: 'Tu consulta');
                $notificacion = new UsuarioAviso([
                    'clase_aviso_id' => UsuarioAviso::CLASE_NOTIFICACION,
                    'titulo' => mb_substr($tituloBase, 0, 100),
                    'texto' => $respuesta,
                    'destino_usuario_id' => (int) $aviso->origen_usuario_id,
                    'origen_usuario_id' => $uidAdmin,
                    'fecha_aviso' => $ahora,
                    'fecha_lectura' => null,
                ]);
                if (!$notificacion->save()) {
                    throw new \RuntimeException('No se pudo enviar la respuesta al usuario.');
                }
                $notificado = true;
            }

            $tx->commit();
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        }

        $this->registrar('Respuesta administrativa enviada para aviso #' . $aviso->id);
        Yii::$app->session->setFlash(
            $notificado ? 'success' : 'warning',
            $notificado
                ? 'Respuesta enviada a la bandeja del usuario y solicitud marcada como gestionada.'
                : 'Solicitud marcada como gestionada (el remitente no tiene la cuenta operativa para recibir notificaciones).'
        );

        return $this->redirect(['ver-admin', 'id' => $aviso->id]);
    }

    /**
     * Ejecuta por POST la limpieza de avisos leídos según la retención configurada.
     *
     * @return \yii\web\Response
     */
    public function actionPurgarLeidos()
    {
        $resultado = UsuarioAviso::purgarLeidos();
        $this->registrar(sprintf(
            'Purga de avisos leídos (> %d días): eliminados=%d, protegidos=%d.',
            $resultado['dias'],
            $resultado['eliminados'],
            $resultado['protegidos']
        ));

        Yii::$app->session->setFlash(
            'success',
            sprintf(
                'Purga completada (retención: %d días). Eliminados: %d. Conservados por vigencia/deduplicación: %d.',
                $resultado['dias'],
                $resultado['eliminados'],
                $resultado['protegidos']
            )
        );

        return $this->redirect(['admin']);
    }
}
