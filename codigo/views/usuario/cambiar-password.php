<?php

/** @var yii\web\View $this */
/** @var app\models\CambiarPasswordForm $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Cambiar contraseña';

$this->params['breadcrumbs'][] = [
    'label' => 'Mi Perfil',
    'url' => ['perfil'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="usuario-cambiar-password cf-form-page">

    <!-- CABECERA CORPORATIVA -->

    <header class="cf-form-page-header">

        <div class="cf-form-page-heading">

            <div class="cf-form-page-icon" aria-hidden="true">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="26" height="26"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <rect x="3" y="11"
                          width="18" height="11" rx="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    <path d="M12 15v3"/>
                </svg>

            </div>

            <div>

                <p class="small fw-semibold text-body-secondary
                          text-uppercase mb-1">
                    Seguridad de la cuenta
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Actualiza tu contraseña y protege el acceso
                    a tu cuenta.
                </p>

            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a('← Volver a mi perfil', ['perfil'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </header>

    <div class="row g-4 align-items-start">

        <!-- FORMULARIO -->

        <div class="col-lg-7">

            <section class="card cf-form-page-card">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header mb-4">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <circle cx="7.5" cy="15.5" r="5.5"/>
                                <path d="m11.4 11.6 9.1-9.1"/>
                                <path d="m15.5 7.5 3 3"/>
                                <path d="m18.5 4.5 3 3"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="cf-form-section-title">
                                Actualizar contraseña
                            </h2>

                            <p class="cf-form-section-description">
                                Introduce tu contraseña actual para
                                verificar tu identidad.
                            </p>

                        </div>

                    </div>

                    <div class="cf-entity-form">

                        <?php $form = ActiveForm::begin([
                            'id' => 'cambiar-password-form',
                            'method' => 'post',
                            'action' => ['cambiar-password'],
                        ]); ?>

                        <?= $form->errorSummary($model) ?>

                        <!-- CONTRASEÑA ACTUAL -->

                        <?= $form->field($model, 'passwordActual')
                            ->passwordInput([
                                'value' => '',
                                'autocomplete' => 'current-password',
                                'placeholder' => 'Introduce tu contraseña actual',
                                'autofocus' => true,
                                'class' => 'form-control py-2',
                            ])
                            ->label('Contraseña actual') ?>

                        <hr class="my-4">

                        <!-- NUEVA CONTRASEÑA -->

                        <?= $form->field($model, 'password1')
                            ->passwordInput([
                                'value' => '',
                                'autocomplete' => 'new-password',
                                'placeholder' => 'Introduce tu nueva contraseña',
                                'class' => 'form-control py-2',
                            ])
                            ->label('Nueva contraseña')
                            ->hint('Mínimo 8 caracteres y máximo 72 bytes.') ?>

                        <!-- CONFIRMAR CONTRASEÑA -->

                        <?= $form->field($model, 'password2')
                            ->passwordInput([
                                'value' => '',
                                'autocomplete' => 'new-password',
                                'placeholder' => 'Repite tu nueva contraseña',
                                'class' => 'form-control py-2',
                            ])
                            ->label('Confirmar nueva contraseña') ?>

                        <!-- INFORMACIÓN DE SEGURIDAD -->

                        <div class="cf-form-note mt-4"
                             role="note">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 class="flex-shrink-0"
                                 aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 11v5"/>
                                <path d="M12 7h.01"/>
                            </svg>

                            <div>

                                <strong>Información de seguridad</strong>

                                <p class="mb-0 mt-1">
                                    Después de cambiar la contraseña,
                                    deberás iniciar sesión nuevamente
                                    con tus nuevas credenciales.
                                </p>

                            </div>

                        </div>

                        <!-- ACCIONES DEL FORMULARIO -->

                        <div class="cf-form-actions d-flex flex-wrap
                                    justify-content-end gap-2
                                    border-top pt-3 mt-4">

                            <?= Html::a('Cancelar', ['perfil'], [
                                'class' => 'btn btn-outline-secondary
                                            px-4 py-2',
                            ]) ?>

                            <?= Html::submitButton(
                                'Cambiar contraseña',
                                [
                                    'class' => 'btn login-btn text-white
                                                fw-semibold px-4 py-2',
                                ]
                            ) ?>

                        </div>

                        <?php ActiveForm::end(); ?>

                    </div>

                </div>

            </section>

        </div>

        <!-- RECOMENDACIONES DE SEGURIDAD -->

        <div class="col-lg-5">

            <!-- REQUISITOS DE LA CONTRASEÑA -->

            <section class="card cf-form-page-card mb-4">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header mb-3">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="cf-form-section-title">
                                Requisitos de la contraseña
                            </h2>

                            <p class="cf-form-section-description">
                                Condiciones para actualizar tus credenciales.
                            </p>

                        </div>

                    </div>

                    <ul class="text-body-secondary small
                               ps-3 mb-0">

                        <li class="mb-3">
                            Debe tener al menos 8 caracteres.
                        </li>

                        <li class="mb-3">
                            No puede superar los 72 bytes.
                        </li>

                        <li class="mb-3">
                            Debe ser diferente de la contraseña
                            actual.
                        </li>

                        <li>
                            La nueva contraseña y su confirmación
                            deben coincidir.
                        </li>

                    </ul>

                </div>

            </section>

            <!-- CONSEJOS DE SEGURIDAD -->

            <section class="card cf-form-page-card">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header mb-3">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M9 18h6"/>
                                <path d="M10 22h4"/>
                                <path d="M9 18c0-2-1-3-2-4a7 7 0 1 1 10 0c-1 1-2 2-2 4"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="cf-form-section-title">
                                Consejos de seguridad
                            </h2>

                            <p class="cf-form-section-description">
                                Protege el acceso a tu información.
                            </p>

                        </div>

                    </div>

                    <p class="small text-body-secondary">
                        Utiliza una contraseña larga, única
                        y difícil de adivinar.
                    </p>

                    <p class="small text-body-secondary">
                        Evita reutilizar contraseñas de otras
                        aplicaciones o servicios.
                    </p>

                    <p class="small text-body-secondary mb-0">
                        No compartas tus credenciales.
                        Las contraseñas se almacenan mediante
                        un hash seguro.
                    </p>

                </div>

            </section>

        </div>

    </div>

</div>