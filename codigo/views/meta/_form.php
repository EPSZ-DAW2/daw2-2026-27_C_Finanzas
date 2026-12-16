<?php

use app\models\Meta;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Meta $model */
/** @var array<int, string> $gruposGestionables */
/** @var array<int, string> $cuentasAutorizadas */
?>
<div class="meta-form">
    <?php $form = ActiveForm::begin(); ?>

    <div class="row g-3">
        <div class="col-md-6">
            <?= $form->field($model, 'nombre')->textInput(['maxlength' => 100, 'placeholder' => 'Ej: Fondo de emergencia']) ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'importe_objetivo')->input('number', ['step' => '0.01', 'min' => '0.01']) ?>
        </div>
        <div class="col-md-3">
            <?= $form->field($model, 'fecha_limite')->input('date') ?>
        </div>

        <div class="col-md-6">
            <?php if ($model->isNewRecord): ?>
                <?= $form->field($model, 'grupo_id')->dropDownList(
                    $gruposGestionables,
                    ['prompt' => 'Personal (solo mía)']
                ) ?>
            <?php else: ?>
                <div class="mb-3">
                    <label class="form-label">Ámbito</label>
                    <input type="text" class="form-control" value="<?= Html::encode($model->getAmbitoNombre()) ?>" readonly>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'cuenta_id')->dropDownList(
                $cuentasAutorizadas,
                ['prompt' => 'Sin cuenta vinculada']
            )->hint('La cuenta debe ser activa y del mismo ámbito (personal o del grupo elegido).') ?>
        </div>

        <?php if (!$model->isNewRecord): ?>
            <div class="col-md-6">
                <?= $form->field($model, 'clase_estado_id')->dropDownList(Meta::getClasesEstado()) ?>
            </div>
        <?php endif; ?>

        <div class="col-12">
            <?= $form->field($model, 'descripcion')->textarea(['rows' => 3, 'placeholder' => 'Detalles opcionales de la meta...']) ?>
        </div>
    </div>

    <div class="d-flex gap-2 mt-2">
        <?= Html::submitButton($model->isNewRecord ? 'Crear meta' : 'Guardar cambios', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
