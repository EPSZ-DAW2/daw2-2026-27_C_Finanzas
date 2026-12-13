<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Iniciar sesión';

$this->params['breadcrumbs'][] = $this->title;

$this->params['meta_description'] =
    'Accede a Control de Finanzas y gestiona tus ingresos, gastos, presupuestos y objetivos de ahorro.';

$this->params['meta_keywords'] =
    'finanzas personales, ahorro, presupuestos, ingresos, gastos';

$htmlIcon = <<<HTML
{label}
<div class="input-group">
    <span class="input-group-text" aria-hidden="true">%s</span>
    {input}
</div>
{error}{hint}
HTML;

$labelOptions = [
    'class' => 'form-label fw-semibold small'
];

// Iconos SVG para evitar dependencias externas.

$iconWallet = '<svg width="26" height="26" viewBox="0 0 24 24"
    fill="none" stroke="currentColor" stroke-width="1.7"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <path d="M20 8V6a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15"/>
    <path d="M3 7v11a2 2 0 0 0 2 2h15v-5"/>
    <path d="M20 10h-5a2.5 2.5 0 0 0 0 5h5a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1Z"/>
    <path d="M16 12.5h.01"/>
</svg>';

$iconEmail = '<svg width="19" height="19" viewBox="0 0 24 24"
    fill="none" stroke="currentColor" stroke-width="1.7"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <rect x="3" y="5" width="18" height="14" rx="2"/>
    <path d="m3 7 9 6 9-6"/>
</svg>';

$iconLock = '<svg width="19" height="19" viewBox="0 0 24 24"
    fill="none" stroke="currentColor" stroke-width="1.7"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <rect x="5" y="10" width="14" height="11" rx="2"/>
    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
    <path d="M12 14v3"/>
</svg>';

$iconCheck = '<svg width="17" height="17" viewBox="0 0 24 24"
    fill="none" stroke="currentColor" stroke-width="1.8"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <circle cx="12" cy="12" r="9"/>
    <path d="m8 12 3 3 5-6"/>
</svg>';

$iconArrow = '<svg width="19" height="19" viewBox="0 0 24 24"
    fill="none" stroke="currentColor" stroke-width="1.8"
    stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true">
    <path d="M5 12h14"/>
    <path d="m12 5 7 7-7 7"/>
</svg>';

?>

<div class="site-login cf-login d-flex align-items-center
            justify-content-center py-4 py-lg-5">

    <div class="card border-0 overflow-hidden
                login-split-card cf-login-card">

        <div class="row g-0">

            <!-- =========================================
                 PANEL CORPORATIVO
                 ========================================= -->

            <div class="col-lg-5 d-none d-lg-flex
                        login-brand-panel cf-login-brand text-white">

                <div class="d-flex flex-column
                            justify-content-between p-4 p-xl-5 w-100">

                    <!-- Identidad del proyecto -->

                    <div>

                        <div class="d-flex align-items-center gap-3 mb-4">

                            <div class="cf-brand-icon">

                                <?= $iconWallet ?>

                            </div>

                            <div>

                                <div class="fw-bold fs-5">
                                    Control de Finanzas
                                </div>

                                <div class="small opacity-75">
                                    Tu espacio financiero
                                </div>

                            </div>

                        </div>

                        <span class="cf-brand-eyebrow">
                            GESTIÓN FINANCIERA PERSONAL
                        </span>

                    </div>

                    <!-- Mensaje principal -->

                    <div class="my-4">

                        <h2 class="cf-brand-heading fw-bold mb-3">
                            Tus finanzas.<br>
                            Tus decisiones.
                        </h2>

                        <p class="cf-brand-description mb-4">
                            Organiza tu economía, planifica tus gastos
                            y alcanza tus objetivos de ahorro desde
                            un único lugar.
                        </p>

                        <!-- Gráfico decorativo -->

                        <div class="cf-login-chart mb-4"
                             aria-hidden="true">

                            <svg viewBox="0 0 300 110"
                                 width="100%"
                                 xmlns="http://www.w3.org/2000/svg">

                                <g stroke="currentColor"
                                   opacity=".12">

                                    <path d="M0 20H300"/>
                                    <path d="M0 45H300"/>
                                    <path d="M0 70H300"/>
                                    <path d="M0 95H300"/>

                                </g>

                                <path
                                    d="M0 92 L45 74 L90 82
                                       L135 48 L180 58
                                       L240 25 L300 8
                                       V110 H0 Z"
                                    fill="#FFFFFF"
                                    opacity=".07"
                                />

                                <path
                                    d="M0 92 L45 74 L90 82
                                       L135 48 L180 58
                                       L240 25 L300 8"
                                    fill="none"
                                    stroke="#A7E4CE"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />

                                <g fill="#D1F1E5">

                                    <circle cx="45" cy="74" r="4"/>
                                    <circle cx="90" cy="82" r="4"/>
                                    <circle cx="135" cy="48" r="4"/>
                                    <circle cx="180" cy="58" r="4"/>
                                    <circle cx="240" cy="25" r="4"/>

                                </g>

                            </svg>

                        </div>

                        <!-- Características del proyecto -->

                        <div class="cf-login-benefits">

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Control de ingresos y gastos
                                </span>

                            </div>

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Presupuestos y objetivos de ahorro
                                </span>

                            </div>

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Gestión de finanzas compartidas
                                </span>

                            </div>

                        </div>

                    </div>

                    <!-- Información de seguridad -->

                    <div class="cf-brand-footer
                                d-flex align-items-center gap-2">

                        <?= $iconLock ?>

                        <span>Acceso protegido a tu cuenta</span>

                    </div>

                </div>

            </div>

            <!-- =========================================
                 PANEL DEL FORMULARIO
                 ========================================= -->

            <div class="col-lg-7 cf-login-form-panel">

                <div class="p-4 p-md-5 cf-login-form-content">

                    <!-- Identidad visible en móvil -->

                    <div class="d-lg-none
                                d-flex align-items-center
                                justify-content-center
                                gap-2 mb-4">

                        <div class="cf-brand-icon cf-brand-icon-mobile">

                            <?= $iconWallet ?>

                        </div>

                        <span class="fw-bold fs-5">
                            Control de Finanzas
                        </span>

                    </div>

                    <!-- Cabecera del formulario -->

                    <div class="mb-4">

                        <p class="cf-login-eyebrow mb-2">
                            BIENVENIDO DE NUEVO
                        </p>

                        <h1 class="cf-login-title fw-bold mb-2">

                            <?= Html::encode($this->title) ?>

                        </h1>

                        <p class="text-body-secondary mb-0">
                            Accede a tu espacio financiero personal.
                        </p>

                    </div>

                    <!-- Inicio del formulario Yii2 -->

                    <?php $form = ActiveForm::begin([
                        'id' => 'login-form',
                    ]); ?>

                    <!-- Correo electrónico -->

                    <div class="mb-4">

                        <?= $form->field($model, 'username', [
                            'options' => [
                                'class' => 'mb-0'
                            ],
                            'template' => sprintf(
                                $htmlIcon,
                                $iconEmail
                            ),
                            'inputOptions' => [
                                'class' => 'form-control',
                                'placeholder' => 'correo@ejemplo.com',
                                'autocomplete' => 'username',
                                'autofocus' => true,
                                'maxlength' => 255,
                            ],
                        ])->input('email')->label(
                            'Correo electrónico',
                            $labelOptions
                        ) ?>

                    </div>

                    <!-- Contraseña -->

                    <div class="mb-3">

                        <?= $form->field($model, 'password', [
                            'options' => [
                                'class' => 'mb-0'
                            ],
                            'template' => sprintf(
                                $htmlIcon,
                                $iconLock
                            ),
                            'inputOptions' => [
                                'class' => 'form-control',
                                'placeholder' => 'Introduce tu contraseña',
                                'autocomplete' => 'current-password',
                            ],
                        ])->passwordInput()->label(
                            'Contraseña',
                            $labelOptions
                        ) ?>

                    </div>

                    <!-- Mantener sesión iniciada -->

                    <div class="mb-4">

                        <?= $form->field($model, 'rememberMe', [
                            'options' => [
                                'class' => 'mb-0'
                            ],
                        ])->checkbox()->label('Recordarme') ?>

                    </div>

                    <!-- Botón de acceso -->

                    <div class="d-grid">

                        <?= Html::submitButton(
                            'Iniciar sesión ' . $iconArrow,
                            [
                                'class' => 'btn login-btn cf-login-submit
                                            btn-lg text-white
                                            d-flex align-items-center
                                            justify-content-center gap-2',
                                'name' => 'login-button',
                            ]
                        ) ?>

                    </div>

                    <?php ActiveForm::end(); ?>

                    <!-- Ayuda para recuperar el acceso -->
                    <div class="mt-3 small">
                        <p class="fw-semibold mb-1">¿Has olvidado tu contraseña?</p>
                        <p class="text-body-secondary mb-0">
                            Contacta con la administración del portal para solicitar
                            el restablecimiento de tus credenciales.
                        </p>
                    </div>

                    <!-- Separador -->

                    <div class="cf-login-divider my-4">

                        <span>¿Todavía no tienes cuenta?</span>

                    </div>

                    <!-- Registro público -->

                    <div class="d-grid">

                        <?= Html::a(
                            'Crear una cuenta',
                            ['/usuario/registro'],
                            [
                                'class' => 'btn cf-register-btn
                                            fw-semibold py-3',
                            ]
                        ) ?>

                    </div>

                    <!-- Enlace de navegación -->

                    <div class="text-center mt-4">

                        <?= Html::a(
                            'Volver al inicio',
                            ['/site/index'],
                            [
                                'class' => 'small text-body-secondary
                                            text-decoration-none',
                            ]
                        ) ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>
