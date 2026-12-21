<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

//--->>>
// Navegación principal adaptada al rol del usuario (RBAC de Yii2).
// Roles: invitado, normal, gestor, admin y sysadmin.
// La navegación privada se organiza en _sidebar.php.
// Se conservan las rutas originales de todos los subgrupos.
// El cierre de sesión mantiene el método POST.
//--->>>

$usuario = Yii::$app->user;
$esInvitado = $usuario->isGuest;

$nombreUsuario = $esInvitado
    ? ''
    : (string) ($usuario->identity?->username ?? 'Mi cuenta');

$iniciales = mb_strtoupper(
    mb_substr($nombreUsuario, 0, 2, 'UTF-8'),
    'UTF-8'
);

// Navegación pública.
$itemsPublicos = [
    [
        'label' => 'Inicio',
        'url' => ['/site/index'],
    ],
    [
        'label' => 'Consejos',
        'url' => ['/consejo/publicos'],
    ],
    [
        'label' => 'Simulador',
        'url' => ['/presupuesto/simulador'],
    ],
];

// Identidad visual corporativa.
$marca = '
    <span class="cf-brand-mark">
        <svg xmlns="http://www.w3.org/2000/svg"
             width="23"
             height="23"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">
            <rect x="3" y="5" width="18" height="15" rx="3"/>
            <path d="M3 9h18"/>
            <path d="M16 14h5"/>
        </svg>
    </span>
    <span class="cf-brand-copy">'
        . Html::encode(Yii::$app->name) .
        '<small>EPSZ · Universidad de Salamanca</small>
    </span>';

// Identidad visual del usuario autenticado.
$identidadUsuario = '
    <span class="cf-user-avatar" aria-hidden="true">'
        . Html::encode($iniciales) .
    '</span>
    <span class="cf-user-name">'
        . Html::encode($nombreUsuario) .
    '</span>';

// Menú personal del usuario autenticado.
$itemsCuenta = [
    [
        'label' => $identidadUsuario,
        'visible' => !$esInvitado,
        'linkOptions' => [
            'class' => 'cf-user-toggle',
        ],
        'dropdownOptions' => [
            'class' => 'dropdown-menu-end',
        ],
        'items' => [
            [
                'label' => 'Mi perfil',
                'url' => ['/usuario/perfil'],
            ],
            [
                'label' => 'Editar perfil',
                'url' => ['/usuario/editar-perfil'],
            ],
            [
                'label' => 'Cambiar contraseña',
                'url' => ['/usuario/cambiar-password'],
            ],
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

<header id="header"
        class="sticky-top cf-topbar <?= $esInvitado ? 'cf-topbar-public' : 'cf-topbar-private' ?>">

    <?php NavBar::begin([
        'brandLabel' => $marca,
        'brandUrl' => Yii::$app->homeUrl,
        'options' => [
            'class' => 'navbar navbar-expand-lg cf-topnav',
        ],
        'innerContainerOptions' => [
            'class' => 'container-fluid cf-topnav-inner',
        ],
    ]) ?>

    <?php if ($esInvitado): ?>

        <!-- Navegación de la portada pública. -->
        <?= Nav::widget([
            'options' => [
                'class' => 'navbar-nav cf-public-nav mx-lg-auto',
            ],
            'encodeLabels' => false,
            'items' => $itemsPublicos,
        ]) ?>

    <?php else: ?>

        <!-- Acceso al menú lateral en dispositivos móviles. -->
        <div class="me-auto">

            <?= Html::button(
                '<svg width="22"
                      height="22"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <span>Menú</span>',
                [
                    'class' => 'btn btn-outline-secondary cf-mobile-menu d-lg-none',
                    'type' => 'button',
                    'data-bs-toggle' => 'offcanvas',
                    'data-bs-target' => '#cf-sidebar',
                    'aria-controls' => 'cf-sidebar',
                    'aria-label' => 'Abrir menú de navegación',
                ]
            ) ?>

        </div>

    <?php endif ?>

    <!-- Acciones de la cabecera. -->
    <div class="cf-header-actions d-flex flex-wrap align-items-center gap-2">

        <?php if (!$esInvitado): ?>

            <!-- Acceso a los avisos del usuario. -->
            <?= Html::a(
                '<svg width="21"
                      height="21"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.7"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true">
                    <path d="M18 8a6 6 0 0 0-12 0
                             c0 7-3 7-3 9h18
                             c0-2-3-2-3-9"/>
                    <path d="M10 21h4"/>
                </svg>',
                ['/usuario-aviso/index'],
                [
                    'class' => 'btn cf-header-icon',
                    'aria-label' => 'Consultar avisos',
                    'title' => 'Avisos',
                ]
            ) ?>

        <?php endif ?>

        <!-- Selector de tema.
             Se conserva el identificador utilizado por color-mode.js. -->
        <?= Html::button(
            '&#127769;',
            [
                'id' => 'theme-toggle',
                'type' => 'button',
                'class' => 'btn cf-header-icon cf-theme-toggle',
                'aria-label' => 'Cambiar a modo oscuro',
            ]
        ) ?>

        <?php if ($esInvitado): ?>

            <!-- Acciones de acceso para visitantes. -->
            <div class="cf-public-actions d-flex flex-wrap align-items-center gap-2">

                <?= Html::a(
                    'Iniciar sesión',
                    ['/site/login'],
                    [
                        'class' => 'btn cf-login-btn',
                    ]
                ) ?>

                <?= Html::a(
                    'Registrarse',
                    ['/usuario/registro'],
                    [
                        'class' => 'btn cf-register-btn',
                    ]
                ) ?>

            </div>

        <?php else: ?>

            <!-- Separador visual del menú personal. -->
            <span class="cf-header-separator"
                  aria-hidden="true"></span>

            <!-- Perfil y cierre de sesión. -->
            <?= Nav::widget([
                'options' => [
                    'class' => 'navbar-nav cf-account-nav',
                ],
                'encodeLabels' => false,
                'items' => $itemsCuenta,
            ]) ?>

        <?php endif ?>

    </div>

    <?php NavBar::end() ?>

</header>
