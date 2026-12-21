<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\Usuario $model */
/** @var bool $requiereValidacion */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Crear una cuenta';

$this->params['breadcrumbs'][] = $this->title;

$this->params['meta_description'] =
    'Regístrate en Control de Finanzas y comienza a gestionar tu economía.';

$this->params['meta_keywords'] =
    'registro, finanzas personales, ahorro, presupuestos';

// Icono corporativo, igual que en el login.

$iconWallet = '<svg width="26" height="26"
    viewBox="0 0 24 24"
    fill="none" stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true">
    <path d="M20 8V6a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15"/>
    <path d="M3 7v11a2 2 0 0 0 2 2h15v-5"/>
    <path d="M20 10h-5a2.5 2.5 0 0 0 0 5h5a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1Z"/>
    <path d="M16 12.5h.01"/>
</svg>';

$iconCheck = '<svg width="17" height="17"
    viewBox="0 0 24 24"
    fill="none" stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true">
    <circle cx="12" cy="12" r="9"/>
    <path d="m8 12 3 3 5-6"/>
</svg>';

$iconLock = '<svg width="19" height="19"
    viewBox="0 0 24 24"
    fill="none" stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true">
    <rect x="5" y="10" width="14" height="11" rx="2"/>
    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
    <path d="M12 14v3"/>
</svg>';

$labelOptions = [
    'class' => 'form-label fw-semibold small',
];

?>

<div class="site-login cf-login d-flex align-items-center
            justify-content-center py-3 py-lg-3">

    <div class="card border-0 overflow-hidden
                login-split-card cf-login-card">

        <div class="row g-0">

            <!-- =========================================
                 PANEL CORPORATIVO
                 ========================================= -->

            <div class="col-lg-5 d-none d-lg-flex
                        login-brand-panel cf-login-brand text-white">

                <div class="d-flex flex-column
                            justify-content-between p-4 px-xl-5 py-xl-4 w-100">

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
                            EMPIEZA A PLANIFICAR TU FUTURO
                        </span>

                    </div>

                    <!-- Mensaje principal -->

                    <div class="my-3">

                        <h2 class="cf-brand-heading fw-bold mb-3">
                            Cada decisión cuenta.
                        </h2>

                        <p class="cf-brand-description mb-4">
                            Empieza a organizar tu economía,
                            planifica tus gastos y alcanza
                            tus objetivos de ahorro.
                        </p>

                        <!-- Gráfico financiero decorativo -->

                        <div class="cf-login-chart mb-4"
                             aria-hidden="true">

                            <svg viewBox="0 0 300 120"
                                 width="100%"
                                 xmlns="http://www.w3.org/2000/svg">

                                <g stroke="currentColor"
                                   opacity=".12">

                                    <path d="M0 30H300"/>
                                    <path d="M0 60H300"/>
                                    <path d="M0 90H300"/>

                                </g>

                                <g fill="#A7E4CE">

                                    <rect x="15" y="85"
                                          width="30" height="35"
                                          rx="4" opacity=".45"/>

                                    <rect x="75" y="65"
                                          width="30" height="55"
                                          rx="4" opacity=".60"/>

                                    <rect x="135" y="45"
                                          width="30" height="75"
                                          rx="4" opacity=".75"/>

                                    <rect x="195" y="30"
                                          width="30" height="90"
                                          rx="4" opacity=".90"/>

                                    <rect x="255" y="10"
                                          width="30" height="110"
                                          rx="4"/>

                                </g>

                            </svg>

                        </div>

                        <!-- Ventajas del proyecto -->

                        <div class="cf-login-benefits">

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Organiza tus ingresos y gastos
                                </span>

                            </div>

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Planifica tus presupuestos
                                </span>

                            </div>

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Alcanza tus metas de ahorro
                                </span>

                            </div>

                            <div class="d-flex align-items-center gap-2">

                                <?= $iconCheck ?>

                                <span>
                                    Gestiona tus finanzas compartidas
                                </span>

                            </div>

                        </div>

                    </div>

                    <!-- Pie del panel corporativo -->

                    <div class="cf-brand-footer
                                d-flex align-items-center gap-2">

                        <?= $iconLock ?>

                        <span>Tu información, protegida.</span>

                    </div>

                </div>

            </div>

            <!-- =========================================
                 PANEL DEL FORMULARIO
                 ========================================= -->

            <div class="col-lg-7 cf-login-form-panel">

                <div class="p-4 px-md-5 py-md-4 cf-login-form-content">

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
                            COMIENZA AHORA
                        </p>

                        <h1 class="cf-login-title fw-bold mb-2">

                            <?= Html::encode($this->title) ?>

                        </h1>

                        <p class="text-body-secondary mb-0">
                            Completa tus datos personales para registrarte.
                        </p>

                    </div>

                    <!-- Inicio del formulario -->

                    <?php $form = ActiveForm::begin([
                        'id' => 'registro-form',
                        'method' => 'post',
                    ]); ?>

                    <!-- Nombre y apellidos -->

                    <div class="row">

                        <div class="col-md-6">

                            <?= $form->field($model, 'nombre')
                                ->textInput([
                                    'maxlength' => 50,
                                    'placeholder' => 'Tu nombre',
                                    'autocomplete' => 'given-name',
                                    'autofocus' => true,
                                    'class' => 'form-control py-2',
                                ])
                                ->label('Nombre', $labelOptions) ?>

                        </div>

                        <div class="col-md-6">

                            <?= $form->field($model, 'apellidos')
                                ->textInput([
                                    'maxlength' => 100,
                                    'placeholder' => 'Tus apellidos',
                                    'autocomplete' => 'family-name',
                                    'class' => 'form-control py-2',
                                ])
                                ->label(
                                    'Apellidos (opcional)',
                                    $labelOptions
                                ) ?>

                        </div>

                    </div>

                    <!-- Nombre de usuario -->

                    <?= $form->field($model, 'nick')
                        ->textInput([
                            'maxlength' => 25,
                            'placeholder' => 'Tu nombre de usuario',
                            'autocomplete' => 'username',
                            'class' => 'form-control py-2',
                        ])
                        ->label(
                            'Nombre de usuario',
                            $labelOptions
                        ) ?>

                    <!-- Correo electrónico -->

                    <?= $form->field($model, 'email')
                        ->input('email', [
                            'maxlength' => 255,
                            'placeholder' => 'correo@ejemplo.com',
                            'autocomplete' => 'email',
                            'class' => 'form-control py-2',
                        ])
                        ->label(
                            'Correo electrónico',
                            $labelOptions
                        ) ?>

                    <!-- Contraseña y confirmación -->

                    <div class="row">

                        <div class="col-md-6">

                            <?= $form->field($model, 'password1')
                                ->passwordInput([
                                    'value' => '',
                                    'placeholder' => 'Tu contraseña',
                                    'autocomplete' => 'new-password',
                                    'class' => 'form-control py-2',
                                ])
                                ->label(
                                    'Contraseña',
                                    $labelOptions
                                ) ?>

                        </div>

                        <div class="col-md-6">

                            <?= $form->field($model, 'password2')
                                ->passwordInput([
                                    'value' => '',
                                    'placeholder' => 'Repite tu contraseña',
                                    'autocomplete' => 'new-password',
                                    'class' => 'form-control py-2',
                                ])
                                ->label(
                                    'Confirmar contraseña',
                                    $labelOptions
                                ) ?>

                        </div>

                    </div>

                    <p class="text-body-secondary small mb-3">
                        Utiliza una contraseña de al menos
                        8 caracteres y un máximo de 72 bytes.
                    </p>

                    <!-- Aviso de validación administrativa -->

                    <?php if ($requiereValidacion): ?>

                        <div class="alert alert-info small mb-4"
                             role="note">

                            <strong>
                                Validación de cuenta
                            </strong>

                            <p class="mb-0 mt-1">

                                Un administrador deberá validar tu
                                registro antes de que puedas iniciar
                                sesión en la aplicación.

                            </p>

                        </div>

                    <?php endif; ?>

                    <!-- Botón de registro -->

                    <div class="d-grid">

                        <?= Html::submitButton(
                            'Crear mi cuenta',
                            [
                                'class' => 'btn login-btn cf-login-submit
                                            btn-lg text-white',
                                'name' => 'registro-button',
                            ]
                        ) ?>

                    </div>

                    <?php ActiveForm::end(); ?>

                    <!-- Separador -->

                    <div class="cf-login-divider my-3">

                        <span>¿Ya tienes una cuenta?</span>

                    </div>

                    <!-- Acceso para usuarios registrados -->

                    <div class="d-grid">

                        <?= Html::a(
                            'Iniciar sesión',
                            ['/site/login'],
                            [
                                'class' => 'btn cf-register-btn
                                            fw-semibold py-3',
                            ]
                        ) ?>

                    </div>

                    <!-- Volver al inicio -->

                    <div class="text-center mt-3">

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
