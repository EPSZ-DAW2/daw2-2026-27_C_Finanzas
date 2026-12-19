<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */
?>
<div class="etiqueta-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row g-3">
        <div class="col-md-8">
            <?= $form->field($model, 'nombre')->textInput([
                'maxlength' => true,
                'autofocus' => $model->isNewRecord,
                'placeholder' => 'Ej.: viaje, regalo, deducible…',
            ]) ?>
        </div>

        <div class="col-md-4">
            <?= $form->field($model, 'color')->input('color', [
                'class' => 'form-control form-control-color',
                'value' => $model->getColorSeguro(),
                'title' => 'Elegir color de la etiqueta',
            ]) ?>
        </div>
    </div>

    <?= $form->field($model, 'descripcion')->textarea([
        'rows' => 3,
        'placeholder' => 'Descripción breve sobre cuándo utilizar esta etiqueta…',
    ]) ?>

    <?= $form->field($model, 'revisada')->checkbox() ?>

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
