<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Usuario;
use app\models\GrupoMiembro;
use app\models\UsuarioSearch;
use app\models\Configuracion;
use app\models\Registro;
use app\models\CambiarPasswordForm;
use app\models\RestablecerPasswordForm;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\BadRequestHttpException;

class UsuarioController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['registro'], 'allow' => true, 'roles' => ['?']],
                    ['actions' => ['perfil', 'editar-perfil', 'cambiar-password', 'solicitar-baja'], 'allow' => true, 'roles' => ['@']],
                    ['actions' => ['index', 'view', 'confirmar', 'bloquear', 'desbloquear', 'create', 'update', 'aceptar-baja', 'rechazar-baja', 'restablecer-password'], 'allow' => true, 'roles' => ['admin']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'registro' => ['get', 'post'],
                    'perfil' => ['get'],
                    'editar-perfil' => ['get', 'post'],
                    'cambiar-password' => ['get', 'post'],
                    'restablecer-password' => ['get', 'post'],
                    'solicitar-baja' => ['get', 'post'],
                    'index' => ['get'],
                    'view' => ['get'],
                    'create' => ['get', 'post'],
                    'update' => ['get', 'post'],
                    'confirmar' => ['post'],
                    'bloquear' => ['post'],
                    'desbloquear' => ['post'],
                    'aceptar-baja' => ['post'],
                    'rechazar-baja' => ['post'],
                ],
            ],
        ];
    }

    public function actionRegistro(): Response|string
    {
        $model = new Usuario(['scenario' => Usuario::SCENARIO_REGISTRO]);
        $requiereValidacion = Configuracion::getValidarNuevosUsuarios();
        // Un valor desconocido nunca debe desactivar la validación.
        $valor = mb_strtolower(trim((string) Configuracion::getValor(
            Configuracion::VALIDAR_NUEVOS_USUARIOS, '1'
        )));
        if (!in_array($valor, ['0', '1', 'si', 'sí', 'no', 'true', 'false', 'yes'], true)) {
            $requiereValidacion = true;
        }

        if ($model->load(Yii::$app->request->post())) {
            $model->confirmado = $requiereValidacion ? Usuario::CONFIRMADO_NO : Usuario::CONFIRMADO_SI;
            $model->bloqueado = Usuario::BLOQUEADO_NO;
            $model->num_accesos = 0;
            $model->fecha_registro = date('Y-m-d H:i:s');

            if ($model->validate()) {
                $auth = Yii::$app->authManager;
                $transaccion = Usuario::getDb()->beginTransaction();
                try {
                    $rol = $auth->getRole('normal');
                    if ($rol === null) {
                        throw new \RuntimeException('No existe el rol normal.');
                    }
                    if (!$model->save(false)) {
                        throw new \RuntimeException('No se pudo guardar el usuario.');
                    }
                    $auth->assign($rol, (string) $model->id);
                    if (!Registro::registrar(
                        Registro::CLASE_INFO,
                        'usuarios',
                        $requiereValidacion ? 'Nueva cuenta pendiente de validación.' : 'Nueva cuenta registrada y confirmada.',
                        $model->id
                    )) {
                        throw new \RuntimeException('No se pudo registrar el alta.');
                    }
                    $transaccion->commit();
                } catch (\Throwable $e) {
                    if ($transaccion->isActive) {
                        $transaccion->rollBack();
                    }
                    // No registrar datos del formulario ni contraseñas.
                    Yii::error('Error al completar el alta: ' . get_class($e), __METHOD__);
                    $model->setIsNewRecord(true);
                    $model->id = null;
                    $model->addError('email', 'No se pudo completar el registro. Comprueba los datos o inténtalo de nuevo.');
                    return $this->render('registro', compact('model', 'requiereValidacion'));
                }
                Yii::$app->session->setFlash('success', $requiereValidacion
                    ? 'Tu cuenta se ha creado. Un administrador deberá validarla antes de que puedas iniciar sesión.'
                    : 'Tu cuenta se ha creado correctamente. Ya puedes iniciar sesión.');
                return $this->redirect(['/site/login']);
            }
        }
        return $this->render('registro', compact('model', 'requiereValidacion'));
    }

    /**
     * Listado administrativo de usuarios con filtros y paginación.
     */
    public function actionIndex(): string
    {
        $searchModel = new UsuarioSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', compact('searchModel', 'dataProvider'));
    }

    /**
     * Consulta administrativa de una cuenta.
     */
    public function actionView($id): string
    {
        $model = $this->findModel($id);
        $roles = Yii::$app->authManager->getRolesByUser((string) $model->id);

        $puedeGestionar = $this->puedeGestionarCuenta($model);
        return $this->render('view', compact('model', 'roles', 'puedeGestionar'));
    }

    /** Alta administrativa con rol normal y cuenta confirmada. */
    public function actionCreate(): Response|string
    {
        $model = new Usuario(['scenario' => Usuario::SCENARIO_REGISTRO]);
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post())) {
            $model->confirmado = Usuario::CONFIRMADO_SI;
            $model->bloqueado = Usuario::BLOQUEADO_NO;
            $model->num_accesos = 0;
            $model->fecha_registro = date('Y-m-d H:i:s');
            if ($model->validate()) {
                $tx = Usuario::getDb()->beginTransaction();
                try {
                    $auth = Yii::$app->authManager;
                    $rol = $auth->getRole('normal');
                    if ($rol === null || !$model->save(false)) {
                        throw new \RuntimeException('No se pudo crear la cuenta.');
                    }
                    $auth->assign($rol, (string) $model->id);
                    if (!Registro::registrar(Registro::CLASE_SEGURIDAD, 'usuarios',
                        'Alta administrativa. Usuario afectado ID ' . $model->id . '.', (int) Yii::$app->user->id)) {
                        throw new \RuntimeException('No se pudo auditar el alta.');
                    }
                    $tx->commit();
                    Yii::$app->session->setFlash('success', 'Usuario creado correctamente.');
                    return $this->redirect(['view', 'id' => $model->id]);
                } catch (\Throwable $e) {
                    if ($tx->isActive) {
                        $tx->rollBack();
                    }
                    Yii::error('Error en alta administrativa: ' . get_class($e), __METHOD__);
                    $model->setIsNewRecord(true);
                    $model->id = null;
                    $model->addError('email', 'No se pudo crear la cuenta. Comprueba los datos.');
                }
            }
        }
        return $this->render('create', compact('model'));
    }

    /** Edita exclusivamente datos personales; no modifica credenciales ni roles. */
    public function actionUpdate($id): Response|string
    {
        $model = $this->findModel($id);
        if (!$this->puedeGestionarCuenta($model) || $model->getBajaAceptada()) {
            throw new ForbiddenHttpException('No tienes permiso para modificar esta cuenta.');
        }
        $model->scenario = Usuario::SCENARIO_EDICION_ADMIN;
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $tx = Usuario::getDb()->beginTransaction();
            try {
                $actual = Usuario::findBySql('SELECT * FROM usuarios WHERE id = :id FOR UPDATE',
                    [':id' => $model->id])->one();
                if ($actual === null) {
                    throw new NotFoundHttpException('El usuario solicitado no existe.');
                }
                if (!$this->puedeGestionarCuenta($actual) || $actual->getBajaAceptada()) {
                    throw new ForbiddenHttpException('No tienes permiso para modificar esta cuenta.');
                }
                $campos = ['email', 'nick', 'nombre', 'apellidos'];
                $actual->scenario = Usuario::SCENARIO_EDICION_ADMIN;
                $actual->setAttributes($model->getAttributes($campos));
                if (!$actual->validate()) {
                    $model->addErrors($actual->getErrors());
                    $tx->rollBack();
                    return $this->render('update', compact('model'));
                }
                $cambios = $actual->getDirtyAttributes($campos);
                if ($cambios !== []) {
                    if (!$actual->save(false, $campos) || !Registro::registrar(
                        Registro::CLASE_SEGURIDAD, 'usuarios',
                        'Edición administrativa. Usuario afectado ID ' . $actual->id . '. Campos: ' . implode(', ', array_keys($cambios)),
                        (int) Yii::$app->user->id)) {
                        throw new \RuntimeException('No se pudo guardar la edición y su auditoría.');
                    }
                }
                $tx->commit();
                Yii::$app->session->setFlash('success', $cambios === [] ? 'No hay cambios.' : 'Datos actualizados.');
                return $this->redirect(['view', 'id' => $model->id]);
            } catch (\yii\web\HttpException $e) {
                if ($tx->isActive) { $tx->rollBack(); }
                throw $e;
            } catch (\Throwable $e) {
                if ($tx->isActive) { $tx->rollBack(); }
                Yii::error('Error en edición administrativa: ' . get_class($e), __METHOD__);
                $model->addError('email', 'No se pudieron guardar los cambios.');
            }
        }
        return $this->render('update', compact('model'));
    }

    /** Consulta exclusivamente la cuenta autenticada. */
    public function actionPerfil(): string
    {
        $model = $this->usuarioDelPerfil();
        $roles = Yii::$app->authManager->getRolesByUser((string) $model->id);
        return $this->render('perfil', compact('model', 'roles'));
    }

    /** Modifica exclusivamente los datos personales del usuario conectado. */
    public function actionEditarPerfil(): Response|string
    {
        $model = $this->usuarioDelPerfil();
        $model->scenario = Usuario::SCENARIO_PERFIL;
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $tx = Usuario::getDb()->beginTransaction();
            try {
                $actual = $this->usuarioDelPerfil(true);
                $campos = ['email', 'nick', 'nombre', 'apellidos'];
                $actual->scenario = Usuario::SCENARIO_PERFIL;
                $actual->setAttributes($model->getAttributes($campos));
                if (!$actual->validate()) {
                    $model->addErrors($actual->getErrors());
                    $tx->rollBack();
                    return $this->render('editar-perfil', compact('model'));
                }
                $cambios = $actual->getDirtyAttributes($campos);
                if ($cambios !== []) {
                    if (!$actual->save(false, $campos) || !Registro::registrar(
                        Registro::CLASE_SEGURIDAD, 'usuarios',
                        'Edición de perfil personal. Usuario ID ' . $actual->id . '. Campos: ' . implode(', ', array_keys($cambios)),
                        (int) $actual->id)) {
                        throw new \RuntimeException('No se pudo guardar el perfil y su auditoría.');
                    }
                }
                $tx->commit();
                Yii::$app->session->setFlash('success', $cambios === [] ? 'No hay cambios.' : 'Perfil actualizado.');
                return $this->redirect(['perfil']);
            } catch (\yii\web\HttpException $e) {
                if ($tx->isActive) { $tx->rollBack(); }
                throw $e;
            } catch (\Throwable $e) {
                if ($tx->isActive) { $tx->rollBack(); }
                Yii::error('Error en edición de perfil: ' . get_class($e), __METHOD__);
                $model->addError('email', 'No se pudieron guardar los cambios.');
            }
        }
        return $this->render('editar-perfil', compact('model'));
    }

    /** Delega la validación y actualización de credenciales al formulario. */
    public function actionCambiarPassword(): Response|string
    {
        // C1: mientras el sysadmin actúa como otro usuario no puede hacer esto en su nombre.
        if (\app\widgets\ActuarComoAviso::activo()) {
            Yii::$app->session->setFlash('error', 'No se puede cambiar la contraseña mientras actúas como otro usuario.');
            return $this->redirect(['perfil']);
        }
        $this->usuarioDelPerfil();
        $model = new CambiarPasswordForm();
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->cambiarPassword()) {
            Yii::$app->user->logout();
            Yii::$app->session->setFlash('success', 'Contraseña actualizada. Inicia sesión de nuevo.');
            return $this->redirect(['/site/login']);
        }
        return $this->render('cambiar-password', compact('model'));
    }

    /** Restablece credenciales sin modificar el estado ni los roles de la cuenta. */
    public function actionRestablecerPassword($id): Response|string
    {
        $usuario = $this->findModel($id);
        if (!$this->puedeGestionarCuenta($usuario) || $usuario->getBajaAceptada()) {
            throw new ForbiddenHttpException('No tienes permiso para restablecer las credenciales de esta cuenta.');
        }

        $model = new RestablecerPasswordForm();
        if (Yii::$app->request->isPost && $model->load(Yii::$app->request->post()) && $model->validate()) {
            $tx = null;
            try {
                $tx = Usuario::getDb()->beginTransaction();
                $actual = Usuario::findBySql('SELECT * FROM usuarios WHERE id = :id FOR UPDATE',
                    [':id' => $usuario->id])->one();
                if ($actual === null) {
                    throw new NotFoundHttpException('El usuario solicitado no existe.');
                }
                if (!$this->puedeGestionarCuenta($actual) || $actual->getBajaAceptada()) {
                    throw new ForbiddenHttpException('No tienes permiso para restablecer las credenciales de esta cuenta.');
                }
                if ($actual->validatePassword($model->password1)) {
                    $tx->rollBack();
                    $model->addError('password1', 'La nueva contraseña debe ser diferente de la actual.');
                } else {
                    if ($actual->updateAttributes([
                        'password' => Yii::$app->security->generatePasswordHash($model->password1),
                        'auth_key' => Yii::$app->security->generateRandomString(32),
                        'access_token' => null,
                    ]) !== 1) {
                        throw new \RuntimeException('No se pudieron actualizar las credenciales.');
                    }
                    if (!Registro::registrar(Registro::CLASE_SEGURIDAD, 'usuarios',
                        'Restablecimiento administrativo de credenciales. Usuario afectado ID ' . $actual->id
                        . '. Motivo: ' . $model->motivo, (int) Yii::$app->user->id)) {
                        throw new \RuntimeException('No se pudo guardar la auditoría.');
                    }
                    $tx->commit();
                    Yii::$app->session->setFlash('success', 'Credenciales restablecidas correctamente.');
                    return $this->redirect(['view', 'id' => $actual->id]);
                }
            } catch (\yii\web\HttpException $e) {
                if ($tx !== null && $tx->isActive) { $tx->rollBack(); }
                throw $e;
            } catch (\Throwable $e) {
                if ($tx !== null && $tx->isActive) { $tx->rollBack(); }
                Yii::error('Error en restablecimiento administrativo: ' . get_class($e), __METHOD__);
                $model->addError('password1', 'No se pudieron restablecer las credenciales.');
            }
        }
        // No devolver las contraseñas introducidas al navegador.
        $model->password1 = null;
        $model->password2 = null;
        return $this->render('restablecer-password', compact('model', 'usuario'));
    }

    /** Registra una solicitud de baja sin borrar ni bloquear la cuenta. */
    public function actionSolicitarBaja(): Response|string
    {
        // C1: mientras el sysadmin actúa como otro usuario no puede hacer esto en su nombre.
        if (\app\widgets\ActuarComoAviso::activo()) {
            Yii::$app->session->setFlash('error', 'No se puede solicitar la baja mientras actúas como otro usuario.');
            return $this->redirect(['perfil']);
        }
        $model = $this->usuarioDelPerfil();
        if (!Yii::$app->request->isPost) {
            return $this->render('solicitar-baja', compact('model'));
        }
        // Admite el nombre original y el utilizado por la vista de solicitud.
        $confirmacion = Yii::$app->request->post('confirmar',
            Yii::$app->request->post('confirmacion'));
        if ($confirmacion !== '1') {
            Yii::$app->session->setFlash('error', 'Debes confirmar la solicitud de baja.');
            return $this->redirect(['solicitar-baja']);
        }
        $tx = Usuario::getDb()->beginTransaction();
        try {
            $actual = $this->usuarioDelPerfil(true);
            if ($actual->fecha_baja_solicitada !== null) {
                $tx->commit();
                Yii::$app->session->setFlash('info', 'Ya existe una solicitud de baja.');
                return $this->redirect(['perfil']);
            }
            if ($actual->updateAttributes(['fecha_baja_solicitada' => date('Y-m-d H:i:s')]) !== 1
                || !Registro::registrar(Registro::CLASE_SEGURIDAD, 'usuarios',
                    'Solicitud de baja personal. Usuario ID ' . $actual->id . '.', (int) $actual->id)) {
                throw new \RuntimeException('No se pudo guardar la solicitud y su auditoría.');
            }
            $tx->commit();
            Yii::$app->session->setFlash('success', 'Solicitud de baja registrada.');
            return $this->redirect(['perfil']);
        } catch (\yii\web\HttpException $e) {
            if ($tx->isActive) { $tx->rollBack(); }
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) { $tx->rollBack(); }
            Yii::error('Error en solicitud de baja: ' . get_class($e), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se pudo registrar la solicitud.');
            return $this->redirect(['solicitar-baja']);
        }
    }

    /** Obtiene la identidad desde la sesión, nunca desde un ID enviado por el cliente. */
    protected function usuarioDelPerfil(bool $bloquearFila = false): Usuario
    {
        $id = Yii::$app->user->id;
        if (Yii::$app->user->isGuest || $id === null) {
            throw new ForbiddenHttpException('Debes iniciar sesión.');
        }
        $model = $bloquearFila
            ? Usuario::findBySql('SELECT * FROM usuarios WHERE id = :id FOR UPDATE', [':id' => $id])->one()
            : Usuario::findIdentity($id);
        if ($model === null || (int) $model->bloqueado !== Usuario::BLOQUEADO_NO
            || (int) $model->confirmado !== Usuario::CONFIRMADO_SI) {
            throw new ForbiddenHttpException('La cuenta no está disponible.');
        }
        return $model;
    }

    /** Política provisional: no actuar sobre uno mismo ni sobre sysadmin. */
    protected function puedeGestionarCuenta(Usuario $model): bool
    {
        $actor = Yii::$app->user;
        if (!$actor->can('admin') || (int) $actor->id === (int) $model->id) {
            return false;
        }
        $auth = Yii::$app->authManager;
        $id = (string) $model->id;
        if ($auth->checkAccess($id, 'sysadmin')) {
            return false;
        }
        return !$auth->checkAccess($id, 'admin') || $actor->can('sysadmin');
    }

    public function actionConfirmar($id): Response
    {
        return $this->cambiarEstadoCuenta($id, 'confirmar');
    }

    public function actionBloquear($id): Response
    {
        $motivo = Yii::$app->request->post('motivo');
        if (!is_string($motivo) || trim($motivo) === '' || mb_strlen(trim($motivo)) > 500) {
            throw new BadRequestHttpException('Indica un motivo de bloqueo de 1 a 500 caracteres.');
        }
        if (trim($motivo) === Usuario::MOTIVO_BAJA_ACEPTADA) {
            throw new BadRequestHttpException('Ese motivo está reservado para la resolución de bajas.');
        }
        return $this->cambiarEstadoCuenta($id, 'bloquear', trim($motivo));
    }

    public function actionDesbloquear($id): Response
    {
        return $this->cambiarEstadoCuenta($id, 'desbloquear');
    }

    /** Acepta una solicitud pendiente sin eliminar datos financieros. */
    public function actionAceptarBaja($id): Response
    {
        return $this->cambiarEstadoCuenta($id, 'aceptar-baja', $this->motivoResolucionBaja());
    }

    /** Rechaza una solicitud pendiente sin cambiar el bloqueo existente. */
    public function actionRechazarBaja($id): Response
    {
        return $this->cambiarEstadoCuenta($id, 'rechazar-baja', $this->motivoResolucionBaja());
    }

    protected function motivoResolucionBaja(): ?string
    {
        $motivo = Yii::$app->request->post('motivo');
        if (!is_string($motivo) || trim($motivo) === '' || mb_strlen(trim($motivo)) > 500) {
            return null;
        }
        return trim($motivo);
    }

    /** Serializa las modificaciones con LoginForm y audita al administrador que las realiza. */
    protected function cambiarEstadoCuenta($id, string $accion, ?string $motivo = null): Response
    {
        $model = $this->findModel($id);
        $usuarioId = (int) $model->id;
        $actorId = (int) Yii::$app->user->id;
        $tx = Usuario::getDb()->beginTransaction();
        try {
            $model = Usuario::findBySql(
                'SELECT * FROM usuarios WHERE id = :id FOR UPDATE',
                [':id' => $usuarioId]
            )->one();
            if ($model === null) {
                throw new NotFoundHttpException('El usuario solicitado no existe.');
            }
            if (!$this->puedeGestionarCuenta($model)) {
                throw new ForbiddenHttpException('No tienes permiso para modificar esta cuenta.');
            }

            // Una baja aceptada no se puede reactivar mediante el desbloqueo ordinario.
            if ($model->bajaAceptada) {
                throw new ForbiddenHttpException('La cuenta tiene una baja aceptada.');
            }

            $atributos = [];
            $mensaje = '';
            switch ($accion) {
                case 'aceptar-baja':
                case 'rechazar-baja':
                    // Validación del motivo después de comprobar permisos y estado.
                    if ($motivo === null) {
                        $tx->rollBack();
                        Yii::$app->session->setFlash('error', 'Indica un motivo de resolución de 1 a 500 caracteres.');
                        return $this->redirect(['view', 'id' => $usuarioId]);
                    }
                    if (!$model->bajaPendiente) {
                        break;
                    }
                    $fechaSolicitud = $model->fecha_baja_solicitada;
                    $atributos = ['fecha_baja_solicitada' => null];
                    if ($accion === 'aceptar-baja') {
                        // Política conservadora: resolver antes cualquier responsabilidad de grupo.
                        if ($model->getGruposGestionados()->exists()
                            || $model->getGrupoMiembros()->andWhere([
                                'clase_permiso_id' => GrupoMiembro::PERMISO_GESTOR,
                                'clase_estado_id' => GrupoMiembro::ESTADO_ACTIVO,
                            ])->exists()) {
                            $tx->rollBack();
                            Yii::$app->session->setFlash('error', 'No se puede aceptar la baja. Resuelve primero las responsabilidades de gestión de grupos.');
                            return $this->redirect(['view', 'id' => $usuarioId]);
                        }
                        $atributos += [
                            'bloqueado' => Usuario::BLOQUEADO_ADMIN,
                            'fecha_bloqueo' => date('Y-m-d H:i:s'),
                            'notas_bloqueo' => Usuario::MOTIVO_BAJA_ACEPTADA,
                            'auth_key' => Yii::$app->security->generateRandomString(32),
                            'access_token' => null,
                        ];
                        $mensaje = 'Baja aceptada.';
                    } else {
                        $mensaje = 'Solicitud de baja rechazada.';
                    }
                    break;
                case 'confirmar':
                    if ((int) $model->confirmado !== Usuario::CONFIRMADO_SI) {
                        $atributos = ['confirmado' => Usuario::CONFIRMADO_SI];
                        $mensaje = 'Cuenta confirmada.';
                    }
                    break;
                case 'bloquear':
                    if ((int) $model->bloqueado !== Usuario::BLOQUEADO_ADMIN) {
                        $atributos = [
                            'bloqueado' => Usuario::BLOQUEADO_ADMIN,
                            'fecha_bloqueo' => date('Y-m-d H:i:s'),
                            'notas_bloqueo' => $motivo,
                            'auth_key' => Yii::$app->security->generateRandomString(32),
                            'access_token' => null,
                        ];
                        $mensaje = 'Cuenta bloqueada administrativamente.';
                    }
                    break;
                case 'desbloquear':
                    if ((int) $model->bloqueado !== Usuario::BLOQUEADO_NO) {
                        $atributos = [
                            'bloqueado' => Usuario::BLOQUEADO_NO,
                            'num_accesos' => 0,
                            'fecha_bloqueo' => null,
                            'notas_bloqueo' => null,
                            'auth_key' => Yii::$app->security->generateRandomString(32),
                            'access_token' => null,
                        ];
                        $mensaje = 'Cuenta desbloqueada.';
                    }
                    break;
                default:
                    throw new BadRequestHttpException('Operación no válida.');
            }

            if ($atributos === []) {
                $tx->commit();
                Yii::$app->session->setFlash('info', 'La cuenta ya se encuentra en ese estado.');
                return $this->redirect(['view', 'id' => $usuarioId]);
            }
            // Solo se escriben los atributos fijados por el servidor.
            if ($model->updateAttributes($atributos) !== 1) {
                throw new \RuntimeException('No se pudo actualizar la cuenta.');
            }
            $texto = $mensaje . ' Usuario afectado ID ' . $usuarioId . '.';
            if ($accion === 'aceptar-baja' && isset($fechaSolicitud)) {
                // C1 (Inass): cancelar invitaciones pendientes y pasar pertenencias L/C a B, en esta misma transacción.
                $cierre = GrupoMiembro::cerrarPertenenciasPorBaja($usuarioId);
                $texto .= ' Invitaciones canceladas: ' . $cierre['invitaciones']
                    . '. Pertenencias a grupos pasadas a baja: ' . $cierre['pertenencias'] . '.';
            }
            if ($accion === 'bloquear' || in_array($accion, ['aceptar-baja', 'rechazar-baja'], true)) {
                $texto .= ' Motivo: ' . $motivo;
            }
            if (isset($fechaSolicitud)) {
                $texto .= ' Fecha de solicitud: ' . $fechaSolicitud . '.';
            }
            if (!Registro::registrar(Registro::CLASE_SEGURIDAD, 'usuarios', $texto, $actorId)) {
                throw new \RuntimeException('No se pudo guardar la auditoría.');
            }
            $tx->commit();
            Yii::$app->session->setFlash('success', $mensaje);
        } catch (\yii\web\HttpException $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error('Error al cambiar estado de usuario: ' . get_class($e), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se pudo modificar la cuenta.');
        }
        return $this->redirect(['view', 'id' => $usuarioId]);
    }

    /**
     * Busca un usuario por ID, incluidos los pendientes y bloqueados.
     */
    protected function findModel($id): Usuario
    {
        if ((!is_string($id) && !is_int($id)) ||
            filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new NotFoundHttpException('El usuario solicitado no existe.');
        }

        $model = Usuario::findOne(['id' => (int) $id]);
        if ($model === null) {
            throw new NotFoundHttpException('El usuario solicitado no existe.');
        }

        return $model;
    }
}
