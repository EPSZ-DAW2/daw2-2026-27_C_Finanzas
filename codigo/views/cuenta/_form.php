<?php

use app\models\Cuenta;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cuenta $model */
/** @var array<int, string> $listaGruposGestionables */
?>
<div class="cuenta-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row g-3">
        <div class="col-md-7">
            <?= $form->field($model, 'nombre')->textInput([
                'maxlength' => true,
                'autofocus' => $model->isNewRecord,
                'placeholder' => 'Ej.: Banco Principal, Efectivo, Cuenta común…',
            ]) ?>
        </div>

        <div class="col-md-5">
            <?= $form->field($model, 'clase_cuenta_id')->dropDownList(Cuenta::clasesCuenta()) ?>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <?php if ($model->isNewRecord): ?>
                <?php if (!empty($listaGruposGestionables)): ?>
                    <?= $form->field($model, 'grupo_id')
                        ->dropDownList($listaGruposGestionables, ['prompt' => 'Personal (solo yo)'])
                        ->label('Ámbito (personal o grupo)')
                        ->hint('Solo aparecen los grupos donde tienes permiso de gestor (G).') ?>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label">Ámbito</label>
                        <input type="text" class="form-control" value="Personal (solo yo)" readonly>
                        <div class="form-text">
                            Para crear una cuenta compartida necesitas permiso de gestor (G) en un grupo.
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="mb-3">
                    <label class="form-label">Ámbito</label>
                    <input type="text" class="form-control" value="<?= Html::encode($model->getAmbitoNombre()) ?>" readonly>
                    <div class="form-text">
                        El ámbito de la cuenta no se puede cambiar tras su creación para mantener coherentes sus movimientos.
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'saldo_inicial')->input('number', [
                'step' => '0.01',
                'placeholder' => '0.00',
            ]) ?>
        </div>
    </div>

    <?= $form->field($model, 'descripcion')->textarea([
        'rows' => 3,
        'placeholder' => 'Notas opcionales sobre la cuenta o entidad…',
    ]) ?>

    <?= $form->field($model, 'activa')->checkbox() ?>

    <?php if (!$model->isNewRecord): ?>
        <p class="small text-body-secondary">
            Los datos de auditoría (propietario, creación y modificación) se gestionan automáticamente.
        </p>
    <?php endif; ?>

    <div class="d-flex gap-2 flex-wrap mt-3">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
        <?= Html::a(
            'Cancelar',
            $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
