<?php

use app\models\Categoria;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\CategoriaSearch $model */
/** @var array $listaPadres */

$siNo = [1 => 'Sí', 0 => 'No'];
$etiqueta = ['class' => 'form-label small fw-semibold'];
$campo = ['options' => ['class' => 'mb-0']];
?>
<div class="categoria-search card card-body bg-body-tertiary border-0 mb-3">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => ['class' => 'row g-2 align-items-end'],
    ]); ?>

    <div class="col-md-4 col-lg-2">
        <?= $form->field($model, 'nombre', $campo)
            ->textInput(['placeholder' => 'Buscar por nombre…'])
            ->label('Nombre', $etiqueta) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-2">
        <?= $form->field($model, 'clase_movimiento_id', $campo)
            ->dropDownList(Categoria::getClasesMovimiento(), ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Tipo', $etiqueta) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-2">
        <?= $form->field($model, 'categoria_id', $campo)
            ->dropDownList($listaPadres, ['prompt' => 'Todas', 'class' => 'form-select'])
            ->label('Categoría padre', $etiqueta) ?>
    </div>

    <div class="col-6 col-md-3 col-lg-2">
        <?= $form->field($model, 'activa', $campo)
            ->dropDownList($siNo, ['prompt' => 'Todas', 'class' => 'form-select'])
            ->label('Activa', $etiqueta) ?>
    </div>

    <div class="col-6 col-md-3 col-lg-2">
        <?= $form->field($model, 'revisada', $campo)
            ->dropDownList($siNo, ['prompt' => 'Todas', 'class' => 'form-select'])
            ->label('Revisada', $etiqueta) ?>
    </div>

    <div class="col-md-6 col-lg-2 d-flex gap-2">
        <?= Html::submitButton('Filtrar', ['class' => 'btn btn-finanzas flex-fill']) ?>
        <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary flex-fill']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
