<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Registro;
use app\models\Usuario;
use app\widgets\ActuarComoAviso;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Html;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * C1 (Inass) - "Actuar como".
 *
 * Requisito del enunciado: el administrador del sistema puede hacer cualquier
 * cosa e incluso actuar como un usuario que tenga un rol determinado.
 *
 * Se usa User::switchIdentity() de Yii2: el sysadmin pasa a tener la identidad
 * (y por tanto los permisos RBAC) del usuario elegido, y la sesión recuerda
 * quién era para poder volver. Las dos operaciones son POST con CSRF y quedan
 * registradas en la auditoría.
 */
class ActuarComoController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    // Solo el sysadmin real puede empezar (mientras actúa como otro ya no lo es).
                    ['actions' => ['iniciar'], 'allow' => true, 'roles' => ['sysadmin']],
                    // Volver lo comprueba la propia acción con la sesión.
                    ['actions' => ['volver'], 'allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'iniciar' => ['post'],
                    'volver' => ['post'],
                ],
            ],
        ];
    }

    /** El sysadmin empieza a usar la aplicación como el usuario indicado. */
    public function actionIniciar($id): Response
    {
        if (ActuarComoAviso::activo()) {
            throw new BadRequestHttpException('Ya estás actuando como otro usuario. Vuelve primero a tu cuenta.');
        }

        $destino = $this->buscarUsuario($id);
        $sysadminId = (int) Yii::$app->user->id;
        $auth = Yii::$app->authManager;

        if ((int) $destino->id === $sysadminId) {
            throw new BadRequestHttpException('No puedes actuar como tú mismo.');
        }
        if ($auth->checkAccess((string) $destino->id, 'sysadmin')) {
            throw new ForbiddenHttpException('No se puede actuar como otro administrador del sistema.');
        }
        if ((int) $destino->confirmado !== Usuario::CONFIRMADO_SI
            || (int) $destino->bloqueado !== Usuario::BLOQUEADO_NO
            || $destino->getBajaAceptada()) {
            Yii::$app->session->setFlash('error', 'Solo se puede actuar como una cuenta activa y confirmada.');
            return $this->redirect(['/usuario/view', 'id' => $destino->id]);
        }

        $roles = array_keys($auth->getRolesByUser((string) $destino->id));
        $registrado = Registro::registrar(
            Registro::CLASE_SEGURIDAD,
            'usuarios',
            'Inicio de "actuar como". Sysadmin ID ' . $sysadminId . ' actúa como usuario ID ' . $destino->id
                . ' (rol: ' . ($roles ? implode(', ', $roles) : 'sin rol') . ').',
            $sysadminId
        );
        if (!$registrado) {
            Yii::$app->session->setFlash('error', 'No se pudo registrar la operación en la auditoría. No se ha cambiado de usuario.');
            return $this->redirect(['/usuario/view', 'id' => $destino->id]);
        }

        // Duración 0: no se crea cookie de "recordarme" para la identidad prestada.
        Yii::$app->user->switchIdentity($destino, 0);
        // switchIdentity regenera el ID de sesión; la clave se guarda después.
        Yii::$app->session->set(ActuarComoAviso::CLAVE_SESION, $sysadminId);

        // El flash se muestra sin escapar (widgets/Alert): el nick se codifica aquí.
        Yii::$app->session->setFlash('info', 'Ahora estás usando la aplicación como '
            . Html::encode($destino->nick) . '. Para terminar pulsa "Volver a mi cuenta de sysadmin".');

        return $this->redirect(['/panel/index']);
    }

    /** Termina el modo "actuar como" y recupera la identidad del sysadmin. */
    public function actionVolver(): Response
    {
        $originalId = ActuarComoAviso::idOriginal();
        if ($originalId === null) {
            return $this->goHome();
        }

        $usuarioId = (int) Yii::$app->user->id;
        Yii::$app->session->remove(ActuarComoAviso::CLAVE_SESION);

        $original = Usuario::findIdentity($originalId);
        if ($original === null || !Yii::$app->authManager->checkAccess((string) $originalId, 'sysadmin')) {
            // La cuenta del sysadmin ya no existe o perdió el rol: se cierra la sesión por seguridad.
            Yii::$app->user->logout();
            Yii::$app->session->setFlash('error', 'Tu cuenta de administrador del sistema ya no está disponible. Inicia sesión de nuevo.');
            return $this->redirect(['/site/login']);
        }

        Registro::registrar(
            Registro::CLASE_SEGURIDAD,
            'usuarios',
            'Fin de "actuar como". Sysadmin ID ' . $originalId . ' vuelve a su cuenta tras actuar como usuario ID ' . $usuarioId . '.',
            $originalId
        );

        Yii::$app->user->switchIdentity($original, 0);
        Yii::$app->session->setFlash('success', 'Has vuelto a tu cuenta de administrador del sistema.');

        return $this->redirect(['/usuario/view', 'id' => $usuarioId]);
    }

    /** Busca el usuario por ID con la misma validación que UsuarioController. */
    protected function buscarUsuario($id): Usuario
    {
        if ((!is_string($id) && !is_int($id))
            || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new NotFoundHttpException('El usuario solicitado no existe.');
        }
        $usuario = Usuario::findOne(['id' => (int) $id]);
        if ($usuario === null) {
            throw new NotFoundHttpException('El usuario solicitado no existe.');
        }
        return $usuario;
    }
}
