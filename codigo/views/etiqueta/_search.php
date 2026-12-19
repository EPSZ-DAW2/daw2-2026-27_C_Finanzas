<?php

use app\models\Etiqueta;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\EtiquetaSearch $model */
?>
<div class="etiqueta-search card card-body bg-body-tertiary border-0 mb-3">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => ['class' => 'row g-2 align-items-end'],
    ]); ?>

    <div class="col-md-6 col-lg-5">
        <?= $form->field($model, 'nombre', ['options' => ['class' => 'mb-0']])
            ->textInput(['placeholder' => 'Buscar por nombre…', 'class' => 'form-control'])
            ->label('Nombre', ['class' => 'form-label small fw-semibold']) ?>
    </div>

    <div class="col-sm-6 col-md-3 col-lg-3">
        <?= $form->field($model, 'revisada', ['options' => ['class' => 'mb-0']])
            ->dropDownList(Etiqueta::getEstadosRevisada(), ['prompt' => 'Todas', 'class' => 'form-select'])
            ->label('Revisada', ['class' => 'form-label small fw-semibold']) ?>
    </div>

    <div class="col-sm-6 col-md-3 col-lg-4 d-flex gap-2">
        <?= Html::submitButton('Filtrar', ['class' => 'btn btn-finanzas flex-fill']) ?>
        <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary flex-fill']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
