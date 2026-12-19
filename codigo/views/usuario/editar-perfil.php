<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Editar mi perfil';

$this->params['breadcrumbs'][] = [
    'label' => 'Mi Perfil',
    'url' => ['perfil'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="usuario-editar-perfil cf-form-page">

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
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M2 21v-2a4 4 0 0 1 4-4h5"/>
                    <path d="m16 13 3 3"/>
                    <path d="m14 21 1-4 5-5a2.1 2.1 0 0 1 3 3l-5 5-4 1z"/>
                </svg>

            </div>

            <div>

                <p class="small fw-semibold text-body-secondary
                          text-uppercase mb-1">
                    Mi cuenta
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Actualiza la información personal de tu cuenta.
                </p>

            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a('← Volver a mi perfil', ['perfil'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </header>

    <!-- FORMULARIO -->

    <section class="card cf-form-page-card mb-4">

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
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
                    </svg>

                </div>

                <div>

                    <h2 class="cf-form-section-title">
                        Datos personales
                    </h2>

                    <p class="cf-form-section-description">
                        Mantén actualizada la información de tu cuenta.
                    </p>

                </div>

            </div>

            <div class="cf-entity-form">

                <?php $form = ActiveForm::begin([
                    'id' => 'editar-perfil-form',
                    'method' => 'post',
                    'action' => ['editar-perfil'],
                ]); ?>

                <?= $form->errorSummary($model) ?>

                <div class="row g-3">

                    <!-- NOMBRE -->

                    <div class="col-md-6">

                        <?= $form->field($model, 'nombre')
                            ->textInput([
                                'maxlength' => 50,
                                'autocomplete' => 'given-name',
                                'autofocus' => true,
                                'class' => 'form-control py-2',
                            ]) ?>

                    </div>

                    <!-- APELLIDOS -->

                    <div class="col-md-6">

                        <?= $form->field($model, 'apellidos')
                            ->textInput([
                                'maxlength' => 100,
                                'autocomplete' => 'family-name',
                                'class' => 'form-control py-2',
                            ])
                            ->label('Apellidos (opcional)') ?>

                    </div>

                    <!-- NICK -->

                    <div class="col-md-6">

                        <?= $form->field($model, 'nick')
                            ->textInput([
                                'maxlength' => 25,
                                'autocomplete' => 'username',
                                'class' => 'form-control py-2',
                            ])
                            ->label('Nombre de usuario')
                            ->hint('Nombre visible dentro de la aplicación.') ?>

                    </div>

                    <!-- CORREO ELECTRÓNICO -->

                    <div class="col-md-6">

                        <?= $form->field($model, 'email')
                            ->input('email', [
                                'maxlength' => 255,
                                'autocomplete' => 'email',
                                'class' => 'form-control py-2',
                            ])
                            ->hint('Correo utilizado para iniciar sesión.') ?>

                    </div>

                </div>

                <!-- INFORMACIÓN DE SEGURIDAD -->

                <div class="cf-form-note mt-3 mb-4"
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
                            Tu rol, contraseña y estado de acceso
                            no se modificarán desde este formulario.
                            Si cambias tu correo electrónico, deberás
                            utilizar el nuevo correo en futuros accesos.
                        </p>

                    </div>

                </div>

                <!-- BOTONES -->

                <div class="cf-form-actions d-flex flex-wrap
                            justify-content-end gap-2
                            border-top pt-3 mt-4">

                    <?= Html::a('Cancelar', ['perfil'], [
                        'class' => 'btn btn-outline-secondary px-4 py-2',
                    ]) ?>

                    <?= Html::submitButton('Guardar cambios', [
                        'class' => 'btn login-btn text-white
                                    fw-semibold px-4 py-2',
                    ]) ?>

                </div>

                <?php ActiveForm::end(); ?>

            </div>

        </div>

    </section>

    <!-- SEGURIDAD DE LA CUENTA -->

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
                        <rect x="3" y="11"
                              width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        <path d="M12 15v3"/>
                    </svg>

                </div>

                <div>

                    <h2 class="cf-form-section-title">
                        Seguridad de la cuenta
                    </h2>

                    <p class="cf-form-section-description">
                        Gestiona la contraseña de acceso.
                    </p>

                </div>

            </div>

            <div class="d-flex flex-wrap align-items-center
                        justify-content-between gap-3">

                <p class="text-body-secondary mb-0">
                    Si necesitas actualizar tu contraseña,
                    utiliza el formulario específico de seguridad.
                </p>

                <?= Html::a('Cambiar contraseña', ['cambiar-password'], [
                    'class' => 'btn btn-outline-secondary',
                ]) ?>

            </div>

        </div>

    </section>

</div>