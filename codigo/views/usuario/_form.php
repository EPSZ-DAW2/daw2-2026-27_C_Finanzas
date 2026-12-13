<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$esAlta = $model->isNewRecord;
?>

<div class="usuario-form">
    <?php $form = ActiveForm::begin([
        'id' => 'usuario-admin-form',
        'method' => 'post',
    ]); ?>

    <section class="card rounded-3 shadow-sm mb-4">
        <div class="card-body p-3 p-lg-4">
            <h2 class="h5 fw-bold mb-3">Datos personales</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <?= $form->field($model, 'nombre')->textInput([
                        'maxlength' => 50, 'autocomplete' => 'given-name',
                        'placeholder' => 'Nombre del usuario', 'autofocus' => true,
                    ]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'apellidos')->textInput([
                        'maxlength' => 100, 'autocomplete' => 'family-name',
                        'placeholder' => 'Apellidos del usuario',
                    ])->label('Apellidos (opcional)') ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'nick')->textInput([
                        'maxlength' => 25, 'autocomplete' => 'off',
                        'placeholder' => 'Nombre de usuario',
                    ]) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'email')->input('email', [
                        'maxlength' => 255, 'autocomplete' => 'off',
                        'placeholder' => 'correo@ejemplo.com',
                    ]) ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ($esAlta): ?>
        <section class="card rounded-3 shadow-sm mb-4">
            <div class="card-body p-3 p-lg-4">
                <h2 class="h5 fw-bold mb-3">Credenciales iniciales</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <?= $form->field($model, 'password1')->passwordInput([
                            'value' => '', 'autocomplete' => 'new-password',
                            'placeholder' => 'Contraseña inicial',
                        ])->label('Contraseña') ?>
                    </div>
                    <div class="col-md-6">
                        <?= $form->field($model, 'password2')->passwordInput([
                            'value' => '', 'autocomplete' => 'new-password',
                            'placeholder' => 'Repite la contraseña',
                        ])->label('Confirmar contraseña') ?>
                    </div>
                </div>
                <p class="small text-body-secondary mb-0">Mínimo 8 caracteres y máximo 72 bytes.</p>
            </div>
        </section>
        <div class="alert alert-info" role="note">
            La cuenta se creará confirmada y con el rol normal.
        </div>
    <?php else: ?>
        <p class="small text-body-secondary">El rol, la contraseña y el estado de acceso se gestionan por separado.</p>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2">
        <?= Html::submitButton($esAlta ? 'Crear usuario' : 'Guardar cambios', [
            'class' => 'btn login-btn text-white px-4',
        ]) ?>
        <?= Html::a('Cancelar', $esAlta ? ['index'] : ['view', 'id' => $model->id], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
