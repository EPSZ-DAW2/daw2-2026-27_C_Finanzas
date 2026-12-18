<?php

use app\models\Categoria;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */
/** @var array $listaPadres */

$tieneHijas = !$model->isNewRecord && $model->getHijas()->exists();
?>
<div class="categoria-form">

    <?php $form = ActiveForm::begin(); ?>

    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Datos de la categoría</h2>

    <div class="row g-3">
        <div class="col-md-7">
            <?= $form->field($model, 'nombre')->textInput([
                'maxlength' => true,
                'autofocus' => $model->isNewRecord,
                'placeholder' => 'Ej.: Alimentación, Transporte, Nómina…',
            ]) ?>
        </div>
        <div class="col-md-5">
            <?= $form->field($model, 'clase_movimiento_id')->dropDownList(Categoria::getClasesMovimiento())
                ->hint('Un gasto solo puede usar categorías de gasto, y un ingreso, de ingreso.') ?>
        </div>
    </div>

    <?php if ($tieneHijas): ?>
        <div class="mb-3">
            <label class="control-label">Categoría padre</label>
            <input type="text" class="form-control" value="Ninguna (es una categoría principal)" readonly>
            <div class="form-text">Tiene subcategorías, así que no puede depender de otra categoría.</div>
        </div>
    <?php else: ?>
        <?= $form->field($model, 'categoria_id')
            ->dropDownList($listaPadres, ['prompt' => 'Ninguna (categoría principal)'])
            ->hint('Elige una categoría principal del mismo tipo para que esta sea su subcategoría.') ?>
    <?php endif; ?>

    <?= $form->field($model, 'descripcion')->textarea([
        'rows' => 2,
        'placeholder' => 'Explica brevemente qué gastos o ingresos incluye (opcional).',
    ]) ?>

    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mt-4 mb-3">Apariencia</h2>

    <div class="row g-3">
        <div class="col-sm-4 col-md-3">
            <?= $form->field($model, 'color')->input('color', ['class' => 'form-control form-control-color w-100'])
                ->hint('Se usa en listados y gráficas.') ?>
        </div>
        <div class="col-sm-8 col-md-5">
            <?= $form->field($model, 'icono')->textInput(['maxlength' => true, 'placeholder' => 'Ej.: bi-cart']) ?>
        </div>
    </div>

    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mt-4 mb-3">Estado</h2>

    <div class="d-flex flex-wrap gap-4">
        <?= $form->field($model, 'activa', ['options' => ['class' => 'form-check form-switch mb-0']])
            ->checkbox(['class' => 'form-check-input', 'role' => 'switch'], false)
            ->label(null, ['class' => 'form-check-label']) ?>
        <?= $form->field($model, 'revisada', ['options' => ['class' => 'form-check form-switch mb-0']])
            ->checkbox(['class' => 'form-check-input', 'role' => 'switch'], false)
            ->label(null, ['class' => 'form-check-label']) ?>
    </div>
    <div class="form-text mb-3">
        Si desactivas una categoría, ya no se podrá elegir en movimientos nuevos y sus presupuestos se desactivarán.
    </div>

    <div class="d-flex gap-2 flex-wrap border-top pt-3 mt-2">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
        <?= Html::a('Cancelar', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
