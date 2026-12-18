<?php

use app\models\Presupuesto;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\PresupuestoSearch $model */
/** @var array $listaCategorias */
/** @var array $listaGruposVisibles */

$etiqueta = ['class' => 'form-label small fw-semibold'];
$campo = ['options' => ['class' => 'mb-0']];
?>
<div class="presupuesto-search card card-body bg-body-tertiary border-0 mb-3">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
        'options' => ['class' => 'row g-2 align-items-end'],
    ]); ?>

    <div class="col-md-4 col-lg-3">
        <?= $form->field($model, 'categoria_id', $campo)
            ->dropDownList($listaCategorias, ['prompt' => 'Todas', 'class' => 'form-select'])
            ->label('Categoría', $etiqueta) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-3">
        <?= $form->field($model, 'grupo_id', $campo)
            ->dropDownList($listaGruposVisibles, ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Grupo', $etiqueta) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-2">
        <?= $form->field($model, 'clase_periodo_id', $campo)
            ->dropDownList(Presupuesto::getClasesPeriodo(), ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Periodo', $etiqueta) ?>
    </div>

    <div class="col-sm-6 col-md-4 col-lg-2">
        <?= $form->field($model, 'activo', $campo)
            ->dropDownList([1 => 'Activos', 0 => 'Inactivos'], ['prompt' => 'Todos', 'class' => 'form-select'])
            ->label('Estado', $etiqueta) ?>
    </div>

    <div class="col-sm-6 col-md-8 col-lg-2 d-flex gap-2">
        <?= Html::submitButton('Filtrar', ['class' => 'btn btn-finanzas flex-fill']) ?>
        <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary flex-fill']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
