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
// *** Las rutas de las páginas que aún no existen son las previstas: cada
// pareja debe usar estos nombres al crear sus controladores (o avisar a C3).
//--->>>

$usuario = Yii::$app->user;
$esInvitado = $usuario->isGuest;
$esAdmin = !$esInvitado && $usuario->can('admin');
$esSysadmin = !$esInvitado && $usuario->can('sysadmin');

$items = [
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
        ],
    ],

    // Acceso.
    ['label' => 'Iniciar sesión', 'url' => ['/site/login'], 'visible' => $esInvitado],
    ['label' => 'Registrarse', 'url' => ['/usuario/registro'], 'visible' => $esInvitado],
    // C1: menú personal para todos los usuarios autenticados.
    [
        'label' => Html::encode($usuario->identity?->username ?? 'Mi cuenta'),
        'visible' => !$esInvitado,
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
<header id="header">
    <?php NavBar::begin(
        [
            'brandLabel' => 'Control de Finanzas',
            'brandUrl' => Yii::$app->homeUrl,
            'options' => ['class' => 'navbar-expand-md navbar-dark bg-finanzas fixed-top'],
        ],
    ) ?>
    <?= Nav::widget(
        [
            'options' => ['class' => 'navbar-nav me-auto'],
            'encodeLabels' => false,
            'items' => $items,
        ],
    ) ?>
    <?= Html::button(
        '&#127769;',
        [
            'id' => 'theme-toggle',
            'class' => 'btn btn-link nav-link fs-5',
            'aria-label' => 'Cambiar a modo oscuro',
        ],
    ) ?>
    <?php NavBar::end() ?>
</header>
