<?php

declare(strict_types=1);

namespace app\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;

/**
 * C1 (Inass) - Aviso de "Actuar como".
 *
 * Cuando el administrador del sistema está usando la aplicación como otro
 * usuario, muestra arriba de cada página quién es ese usuario y un botón
 * para volver a su cuenta. También guarda en qué clave de sesión se
 * recuerda el administrador original.
 */
class ActuarComoAviso extends Widget
{
    /** Clave de sesión con el ID del sysadmin que está actuando como otro usuario. */
    public const CLAVE_SESION = 'cf_actuar_como_original';

    /** Nombres de los roles para mostrarlos al usuario. */
    private const ETIQUETAS_ROLES = [
        'normal' => 'Normal',
        'gestor' => 'Gestor',
        'admin' => 'Administrador',
        'sysadmin' => 'Administrador del sistema',
    ];

    /** Indica si la sesión actual es de un sysadmin actuando como otro usuario. */
    public static function activo(): bool
    {
        if (Yii::$app->user->isGuest) {
            return false;
        }
        return self::idOriginal() !== null;
    }

    /** ID del sysadmin original o null si no se está actuando como nadie. */
    public static function idOriginal(): ?int
    {
        if (Yii::$app->user->isGuest || !Yii::$app->has('session')) {
            return null;
        }
        $id = Yii::$app->session->get(self::CLAVE_SESION);
        if ((!is_int($id) && !is_string($id))
            || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return null;
        }
        return (int) $id;
    }

    public function run(): string
    {
        if (!self::activo()) {
            return '';
        }

        $usuario = Yii::$app->user->identity;
        $nick = $usuario !== null && isset($usuario->nick) ? (string) $usuario->nick : ('ID ' . Yii::$app->user->id);

        $roles = [];
        foreach (Yii::$app->authManager->getRolesByUser((string) Yii::$app->user->id) as $rol) {
            $roles[] = self::ETIQUETAS_ROLES[$rol->name] ?? $rol->name;
        }
        $textoRoles = $roles ? implode(', ', $roles) : 'sin rol';

        $texto = Html::tag('strong', 'Modo "actuar como"')
            . ' · Estás usando la aplicación como '
            . Html::tag('strong', Html::encode($nick))
            . ' (' . Html::encode($textoRoles) . '). '
            . 'Lo que hagas se guardará en su cuenta.';

        $boton = Html::beginForm(['/actuar-como/volver'], 'post', ['class' => 'm-0'])
            . Html::submitButton('Volver a mi cuenta de sysadmin', ['class' => 'btn btn-sm btn-dark'])
            . Html::endForm();

        return Html::tag(
            'div',
            Html::tag('div', $texto, ['class' => 'me-auto']) . $boton,
            [
                'class' => 'alert alert-warning d-flex flex-wrap align-items-center gap-2 mt-3',
                'role' => 'status',
            ]
        );
    }
}
