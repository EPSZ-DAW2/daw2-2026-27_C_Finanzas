<?php

use app\models\Cuenta;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\CuentaSearch $model */
/** @var array<string, string> $listaAmbitos */
?>
<div class="cuenta-search card card-body bg-body-tertiary border-0 mb-3">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => ['class' => 'row g-2 align-items-end'],
    ]); ?>

    <div class="col-md-4 col-lg-3">
        <?= $form->field($model, 'nombre', ['options' => ['class' => 'mb-0']])
            ->textInput(['placeholder' => 'Buscar por nombre…', 'class' => 'form-control'])
            ->label('Nombre', ['class' => 'form-label small fw-semibold']) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-2">
        <?= $form->field($model, 'clase_cuenta_id', ['options' => ['class' => 'mb-0']])
            ->dropDownList(Cuenta::clasesCuenta(), ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Tipo', ['class' => 'form-label small fw-semibold']) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-3">
        <?= $form->field($model, 'ambito', ['options' => ['class' => 'mb-0']])
            ->dropDownList($listaAmbitos, ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Ámbito', ['class' => 'form-label small fw-semibold']) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-2">
        <?= $form->field($model, 'activa', ['options' => ['class' => 'mb-0']])
            ->dropDownList(Cuenta::getEstadosActiva(), ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Estado', ['class' => 'form-label small fw-semibold']) ?>
    </div>

    <div class="col-sm-6 col-md-8 col-lg-2 d-flex gap-2">
        <?= Html::submitButton('Filtrar', ['class' => 'btn btn-finanzas flex-fill']) ?>
        <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary flex-fill']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
