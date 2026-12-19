<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$esAlta = $model->isNewRecord;
?>

<div class="usuario-form cf-entity-form">

    <?php $form = ActiveForm::begin([
        'id' => 'usuario-admin-form',
        'method' => 'post',
    ]); ?>

    <div class="card cf-form-page-card">
        <div class="card-body p-3 p-lg-4">

            <!-- DATOS PERSONALES -->

            <section class="cf-form-section">

                <div class="cf-form-section-header mb-3">

                    <div class="cf-form-section-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="22" height="22"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
                        </svg>
                    </div>

                    <div>
                        <h2 class="cf-form-section-title">
                            Datos personales
                        </h2>

                        <p class="cf-form-section-description">
                            Información de identificación y contacto del usuario.
                        </p>
                    </div>

                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <?= $form->field($model, 'nombre')->textInput([
                            'maxlength' => 50,
                            'autocomplete' => 'given-name',
                            'placeholder' => 'Nombre del usuario',
                            'autofocus' => true,
                        ]) ?>
                    </div>

                    <div class="col-md-6">
                        <?= $form->field($model, 'apellidos')->textInput([
                            'maxlength' => 100,
                            'autocomplete' => 'family-name',
                            'placeholder' => 'Apellidos del usuario',
                        ])->label('Apellidos (opcional)') ?>
                    </div>

                    <div class="col-md-6">
                        <?= $form->field($model, 'nick')->textInput([
                            'maxlength' => 25,
                            'autocomplete' => 'off',
                            'placeholder' => 'Nombre de usuario',
                        ]) ?>
                    </div>

                    <div class="col-md-6">
                        <?= $form->field($model, 'email')->input('email', [
                            'maxlength' => 255,
                            'autocomplete' => 'off',
                            'placeholder' => 'correo@ejemplo.com',
                        ]) ?>
                    </div>

                </div>

            </section>

            <?php if ($esAlta): ?>

                <!-- CREDENCIALES INICIALES -->

                <section class="cf-form-section border-top pt-4 mt-3">

                    <div class="cf-form-section-header mb-3">

                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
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
                            <h2 class="cf-form-section-title">
                                Credenciales iniciales
                            </h2>

                            <p class="cf-form-section-description">
                                Configura la contraseña de acceso del nuevo usuario.
                            </p>
                        </div>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <?= $form->field($model, 'password1')->passwordInput([
                                'value' => '',
                                'autocomplete' => 'new-password',
                                'placeholder' => 'Contraseña inicial',
                            ])->label('Contraseña') ?>
                        </div>

                        <div class="col-md-6">
                            <?= $form->field($model, 'password2')->passwordInput([
                                'value' => '',
                                'autocomplete' => 'new-password',
                                'placeholder' => 'Repite la contraseña',
                            ])->label('Confirmar contraseña') ?>
                        </div>

                    </div>

                    <p class="small text-body-secondary mb-0">
                        Mínimo 8 caracteres y máximo 72 bytes.
                    </p>

                </section>

                <!-- INFORMACIÓN SOBRE EL ALTA -->

                <div class="cf-form-note mt-4" role="note">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="20" height="20"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true"
                         class="flex-shrink-0">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 11v5"/>
                        <path d="M12 7h.01"/>
                    </svg>

                    <div>
                        La cuenta se creará confirmada y con el rol normal.
                    </div>

                </div>

            <?php else: ?>

                <!-- INFORMACIÓN SOBRE LA EDICIÓN -->

                <div class="cf-form-note mt-3" role="note">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="20" height="20"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true"
                         class="flex-shrink-0">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 11v5"/>
                        <path d="M12 7h.01"/>
                    </svg>

                    <div>
                        El rol, la contraseña y el estado de acceso
                        se gestionan por separado.
                    </div>

                </div>

            <?php endif; ?>

            <!-- ACCIONES DEL FORMULARIO -->

            <div class="cf-form-actions d-flex flex-wrap
                        justify-content-end gap-2 border-top pt-3 mt-4">

                <?= Html::a(
                    'Cancelar',
                    $esAlta ? ['index'] : ['view', 'id' => $model->id],
                    [
                        'class' => 'btn btn-outline-secondary',
                    ]
                ) ?>

                <?= Html::submitButton(
                    $esAlta ? 'Crear usuario' : 'Guardar cambios',
                    [
                        'class' => 'btn btn-finanzas px-4',
                    ]
                ) ?>

            </div>

        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>