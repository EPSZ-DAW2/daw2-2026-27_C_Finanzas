<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\ConsejoSearch $model */
?>
<div class="consejo-search card card-body bg-body-tertiary border-0 mb-3">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => ['class' => 'row g-2 align-items-end'],
    ]); ?>

    <div class="col-md-8 col-lg-9">
        <?= $form->field($model, 'texto', ['options' => ['class' => 'mb-0']])
            ->textInput(['placeholder' => 'Palabras del título, resumen o contenido'])
            ->label('Búsqueda general') ?>
    </div>

    <div class="col-md-4 col-lg-3 d-flex gap-2">
        <?= Html::submitButton('Buscar', ['class' => 'btn btn-finanzas flex-fill']) ?>
        <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary flex-fill']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
