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
<div class="usuario-restablecer-password">
    <h1><?= Html::encode($this->title) ?></h1>

    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h5">Cuenta afectada</h2>
                    <p class="mb-1"><strong><?= Html::encode($usuario->getNombreCompleto()) ?></strong>
                        (<?= Html::encode($usuario->nick) ?>)</p>
                    <p class="mb-1"><?= Html::encode($usuario->email) ?></p>
                    <p class="mb-0">Estado: <?= Html::encode($usuario->getEstadoBloqueoNombre()) ?></p>
                </div>
            </div>

            <div class="alert alert-warning" role="alert">
                La contraseña anterior dejará de ser válida. Esta operación no desbloquea
                ni confirma la cuenta y no modifica sus roles ni pertenencias a grupos.
            </div>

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

            <div class="d-flex flex-wrap gap-2 mt-3">
                <?= Html::submitButton('Restablecer credenciales', ['class' => 'btn btn-primary']) ?>
                <?= Html::a('Cancelar', ['view', 'id' => $usuario->id], ['class' => 'btn btn-outline-secondary']) ?>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
