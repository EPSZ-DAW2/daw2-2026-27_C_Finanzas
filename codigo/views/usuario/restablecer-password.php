<?php

declare(strict_types=1);

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\RestablecerPasswordForm $model */
/** @var app\models\Usuario $usuario */

$this->title = 'Restablecer credenciales';
$this->params['breadcrumbs'][] = ['label' => 'Usuarios', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $usuario->nick, 'url' => ['view', 'id' => $usuario->id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-restablecer-password cf-form-page">
    <header class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <div class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4M12 15v3"/>
                </svg>
            </div>
            <div>
                <p class="small fw-semibold text-body-secondary text-uppercase mb-1">Administración</p>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description">Actualiza las credenciales de acceso del usuario.</p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a('← Volver a la ficha', ['view', 'id' => $usuario->id], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-8">
            <section class="card cf-form-page-card">
                <div class="card-body p-3 p-lg-4">
                    <div class="cf-form-section-header mb-4">
                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="7.5" cy="15.5" r="5.5"/>
                                <path d="m11.4 11.6 9.1-9.1m-5 5 3 3m0-6 3 3"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="cf-form-section-title">Nuevas credenciales</h2>
                            <p class="cf-form-section-description">Introduce la nueva contraseña y el motivo del cambio.</p>
                        </div>
                    </div>

                    <div class="alert alert-warning" role="alert">
                        <strong>Advertencia de seguridad</strong>
                        <p class="mb-0 mt-2">La contraseña anterior dejará de ser válida. Esta operación no desbloquea
                        ni confirma la cuenta y no modifica sus roles ni pertenencias a grupos.</p>
                    </div>

                    <div class="cf-entity-form">
                        <?php $form = ActiveForm::begin([
                            'id' => 'restablecer-password-form',
                            'action' => ['restablecer-password', 'id' => $usuario->id],
                            'method' => 'post',
                            'options' => ['autocomplete' => 'off'],
                        ]); ?>

                        <?= $form->field($model, 'password1')->passwordInput([
                            'autocomplete' => 'new-password',
                            'value' => '',
                        ])->hint('Mínimo 8 caracteres y máximo 72 bytes.') ?>

                        <?= $form->field($model, 'password2')->passwordInput([
                            'autocomplete' => 'new-password',
                            'value' => '',
                        ]) ?>

                        <?= $form->field($model, 'motivo')->textarea([
                            'rows' => 4,
                            'maxlength' => 500,
                        ])->hint('El motivo se guardará en la auditoría. No incluyas contraseñas ni datos confidenciales.') ?>

                        <div class="cf-form-actions d-flex flex-wrap justify-content-end gap-2 border-top pt-3 mt-4">
                            <?= Html::a('Cancelar', ['view', 'id' => $usuario->id], ['class' => 'btn btn-outline-secondary']) ?>
                            <?= Html::submitButton('Restablecer credenciales', ['class' => 'btn login-btn text-white px-4']) ?>
                        </div>

                        <?php ActiveForm::end(); ?>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-12 col-lg-4">
            <section class="card cf-form-page-card">
                <div class="card-body p-3 p-lg-4">
                    <div class="cf-form-section-header mb-3">
                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="cf-form-section-title">Cuenta afectada</h2>
                            <p class="cf-form-section-description">Usuario asociado a la operación.</p>
                        </div>
                    </div>
                    <p class="small text-body-secondary mb-1">Nombre y usuario</p>
                    <p class="mb-3 text-break"><strong><?= Html::encode($usuario->getNombreCompleto()) ?></strong>
                        (<?= Html::encode($usuario->nick) ?>)</p>
                    <p class="small text-body-secondary mb-1">Correo electrónico</p>
                    <p class="mb-3 text-break"><?= Html::encode($usuario->email) ?></p>
                    <p class="small text-body-secondary mb-1">Estado de acceso</p>
                    <p class="mb-0 text-break"><?= Html::encode($usuario->getEstadoBloqueoNombre()) ?></p>
                </div>
            </section>
        </div>
    </div>
</div>
