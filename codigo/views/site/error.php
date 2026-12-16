<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $name */
/** @var string $message */
/** @var \Throwable $exception */

use yii\helpers\Html;
use yii\web\HttpException;

$statusCode = $exception instanceof HttpException ? (int) $exception->statusCode : 500;

$textosEstado = [
    400 => [
        'titulo' => 'Solicitud incorrecta',
        'detalle' => 'La petición enviada no es válida o faltan datos obligatorios.',
    ],
    401 => [
        'titulo' => 'Inicio de sesión requerido',
        'detalle' => 'Debes iniciar sesión con tu cuenta para acceder a esta sección.',
    ],
    403 => [
        'titulo' => 'Acceso denegado',
        'detalle' => 'No tienes permisos suficientes para consultar esta página o realizar esta acción.',
    ],
    404 => [
        'titulo' => 'Página no encontrada',
        'detalle' => 'La página o el recurso que buscas no existe o ha cambiado de ubicación.',
    ],
    405 => [
        'titulo' => 'Método no permitido',
        'detalle' => 'Esta acción no admite el método de envío utilizado.',
    ],
    409 => [
        'titulo' => 'Conflicto en la operación',
        'detalle' => 'No se ha podido completar la operación porque los datos han cambiado o existe un conflicto.',
    ],
    500 => [
        'titulo' => 'Error interno del servidor',
        'detalle' => 'Se ha producido un problema inesperado al procesar tu solicitud.',
    ],
    503 => [
        'titulo' => 'Servicio no disponible',
        'detalle' => 'El portal no está disponible temporalmente. Inténtalo de nuevo en unos minutos.',
    ],
];

$estado = $textosEstado[$statusCode] ?? [
    'titulo' => 'Ha ocurrido un error',
    'detalle' => 'No se ha podido completar tu solicitud en este momento.',
];

$this->title = $estado['titulo'] . ' (' . $statusCode . ')';

// Sustituir mensajes genéricos en inglés de Yii2 por texto claro en español,
// respetando siempre los mensajes específicos en español lanzados por la aplicación.
$mensajeLimpio = trim((string) $message);
$prefijosIngles = [
    'Page not found',
    'Not Found',
    'Forbidden',
    'You are not allowed to perform this action',
    'Bad Request',
    'Method Not Allowed',
    'Login Required',
    'Unable to verify your data submission',
    'An internal server error occurred',
    'Missing required parameters',
    'Invalid data received for parameter',
    'Conflict',
];

$esMensajeGenericoIngles = $mensajeLimpio === '';
foreach ($prefijosIngles as $prefijo) {
    if (stripos($mensajeLimpio, $prefijo) === 0) {
        $esMensajeGenericoIngles = true;
        break;
    }
}

$mensajeVisible = $esMensajeGenericoIngles ? $estado['detalle'] : $mensajeLimpio;
$mostrarAcceso = Yii::$app->user->isGuest && in_array($statusCode, [401, 403], true);
?>
<div class="site-error d-flex align-items-center justify-content-center text-center py-5">
    <div class="site-error-content mx-auto">
        <p class="display-1 fw-bold cf-error-code mb-2"><?= Html::encode((string) $statusCode) ?></p>

        <h1 class="h2 fw-bold mb-3"><?= Html::encode($estado['titulo']) ?></h1>

        <p class="lead text-body-secondary mb-3">
            <?= Html::encode($mensajeVisible) ?>
        </p>

        <p class="small text-body-secondary mb-4">
            Se ha producido este error mientras el servidor procesaba tu petición.
            Si crees que se trata de un fallo del sistema, contacta con la administración del portal.
        </p>

        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <?= Html::a(
                'Volver al inicio',
                Yii::$app->homeUrl,
                ['class' => 'btn btn-finanzas btn-lg px-4'],
            ) ?>
            <?php if ($mostrarAcceso): ?>
                <?= Html::a(
                    'Iniciar sesión',
                    ['/site/login'],
                    ['class' => 'btn btn-outline-secondary btn-lg px-4'],
                ) ?>
            <?php endif; ?>
        </div>
    </div>
</div>
