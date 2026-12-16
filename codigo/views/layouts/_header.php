<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

//--->>>
// Menú principal adaptado al rol del usuario (RBAC de Yii2).
// Roles: invitado (sin sesión), normal, gestor, admin y sysadmin.
// sysadmin hereda de gestor y admin, así que ve todos los menús.
// Rutas coordinadas con cada subgrupo:
// - C1: /grupo/index, /usuario/*, /rbac/index, /configuracion/index,
//       /registro/index, /copia-seguridad/index, /site/login, /site/logout
// - C2: /presupuesto/simulador, /presupuesto/index, /transaccion/index, /categoria/index
// - C3: /site/index, /panel/index, /cuenta/index, /etiqueta/index,
//       /consejo/publicos, /consejo/index
// - C4: /meta/index, /vencimiento/index, /informe/index,
//       /usuario-aviso/index, /usuario-aviso/admin
//--->>>

$usuario = Yii::$app->user;
$esInvitado = $usuario->isGuest;
$esAdmin = !$esInvitado && $usuario->can('admin');
$esSysadmin = !$esInvitado && $usuario->can('sysadmin');

$itemsPrincipales = [
    // Parte pública (todos).
    ['label' => 'Inicio', 'url' => ['/site/index']],
    ['label' => 'Consejos', 'url' => ['/consejo/publicos']],
    ['label' => 'Simulador', 'url' => ['/presupuesto/simulador']],

    // Área privada del usuario registrado (normal, gestor, admin, sysadmin).
    [
        'label' => 'Mis finanzas',
        'visible' => !$esInvitado,
        'items' => [
            ['label' => 'Panel de flujo de caja', 'url' => ['/panel/index']],
            ['label' => 'Movimientos', 'url' => ['/transaccion/index']],
            ['label' => 'Cuentas', 'url' => ['/cuenta/index']],
            ['label' => 'Presupuestos', 'url' => ['/presupuesto/index']],
            ['label' => 'Metas de ahorro', 'url' => ['/meta/index']],
            ['label' => 'Vencimientos', 'url' => ['/vencimiento/index']],
            ['label' => 'Informes', 'url' => ['/informe/index']],
        ],
    ],
    ['label' => 'Mis grupos', 'url' => ['/grupo/index'], 'visible' => !$esInvitado],
    ['label' => 'Avisos', 'url' => ['/usuario-aviso/index'], 'visible' => !$esInvitado],

    // Administración del portal (admin y sysadmin).
    [
        'label' => 'Administración',
        'visible' => $esAdmin,
        'items' => [
            ['label' => 'Usuarios', 'url' => ['/usuario/index']],
            ['label' => 'Categorías', 'url' => ['/categoria/index']],
            ['label' => 'Etiquetas', 'url' => ['/etiqueta/index']],
            ['label' => 'Consejos', 'url' => ['/consejo/index']],
            ['label' => 'Consultas e incidencias', 'url' => ['/usuario-aviso/admin']],
        ],
    ],

    // Sistema (solo sysadmin).
    [
        'label' => 'Sistema',
        'visible' => $esSysadmin,
        'items' => [
            ['label' => 'Roles y permisos', 'url' => ['/rbac/index']],
            ['label' => 'Configuración', 'url' => ['/configuracion/index']],
            ['label' => 'Registros (log)', 'url' => ['/registro/index']],
            ['label' => 'Copias de seguridad', 'url' => ['/copia-seguridad/index']],
        ],
    ],
];

$itemsCuenta = [
    // Acceso para visitantes.
    ['label' => 'Iniciar sesión', 'url' => ['/site/login'], 'visible' => $esInvitado],
    ['label' => 'Registrarse', 'url' => ['/usuario/registro'], 'visible' => $esInvitado],
    // C1: menú personal para todos los usuarios autenticados (preserva Mi Perfil y logout POST).
    [
        'label' => Html::encode($usuario->identity?->username ?? 'Mi cuenta'),
        'visible' => !$esInvitado,
        'dropdownOptions' => ['class' => 'dropdown-menu-end'],
        'items' => [
            ['label' => 'Mi perfil', 'url' => ['/usuario/perfil']],
            ['label' => 'Editar perfil', 'url' => ['/usuario/editar-perfil']],
            ['label' => 'Cambiar contraseña', 'url' => ['/usuario/cambiar-password']],
            '<hr class="dropdown-divider">',
            [
                'label' => 'Cerrar sesión',
                'url' => ['/site/logout'],
                'linkOptions' => [
                    'data-method' => 'post',
                    'class' => 'dropdown-item logout',
                ],
            ],
        ],
    ],
];

?>
<header id="header" class="sticky-top">
    <?php NavBar::begin(
        [
            'brandLabel' => Html::encode(Yii::$app->name),
            'brandUrl' => Yii::$app->homeUrl,
            'options' => ['class' => 'navbar navbar-expand-xl navbar-dark bg-finanzas cf-navbar'],
        ],
    ) ?>
    <?= Nav::widget(
        [
            'options' => ['class' => 'navbar-nav me-auto'],
            'encodeLabels' => false,
            'items' => $itemsPrincipales,
        ],
    ) ?>
    <div class="d-flex flex-column flex-xl-row align-items-xl-center gap-xl-1">
        <?= Nav::widget(
            [
                'options' => ['class' => 'navbar-nav'],
                'encodeLabels' => false,
                'items' => $itemsCuenta,
            ],
        ) ?>
        <?= Html::button(
            '&#127769;',
            [
                'id' => 'theme-toggle',
                'class' => 'btn btn-link nav-link fs-5 px-2 text-start text-xl-center',
                'aria-label' => 'Cambiar a modo oscuro',
            ],
        ) ?>
    </div>
    <?php NavBar::end() ?>
</header>
