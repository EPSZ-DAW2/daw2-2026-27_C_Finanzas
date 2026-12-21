<?php

use app\models\Categoria;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */
/** @var array $listaPadres */

$tieneHijas = !$model->isNewRecord && $model->getHijas()->exists();
?>
<div class="categoria-form cf-entity-form">

    <?php $form = ActiveForm::begin(); ?>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.3"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Datos de la categoría</h2>
                <p class="cf-form-section-description">Nombre, tipo y una breve descripción.</p>
            </div>
        </div>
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
        <?= $form->field($model, 'descripcion')->textarea([
            'rows' => 2,
            'placeholder' => 'Explica brevemente qué gastos o ingresos incluye (opcional).',
        ]) ?>
    </section>
    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-2h12v2"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Jerarquía</h2>
                <p class="cf-form-section-description">Una subcategoría depende de una categoría principal del mismo tipo.</p>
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
                ->hint('Ejemplo: Supermercado → Alimentación. Solo hay dos niveles.') ?>
        <?php endif; ?>
    </section>
    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="8" cy="10" r="1.2" fill="currentColor"/><circle cx="12" cy="7.5" r="1.2" fill="currentColor"/><circle cx="16" cy="10" r="1.2" fill="currentColor"/><path d="M12 21a3 3 0 0 1 0-6h2a3 3 0 0 0 3-3"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Apariencia</h2>
                <p class="cf-form-section-description">Color e icono que se usan en listados y gráficas.</p>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-sm-4 col-md-3">
                <?= $form->field($model, 'color')->input('color', ['class' => 'form-control form-control-color w-100']) ?>
            </div>
            <div class="col-sm-8 col-md-5">
                <?= $form->field($model, 'icono')->textInput(['maxlength' => true, 'placeholder' => 'Ej.: bi-cart']) ?>
            </div>
        </div>
    </section>
    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="10" rx="5"/><circle cx="16" cy="12" r="3" fill="currentColor"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Estado</h2>
                <p class="cf-form-section-description">Si la desactivas, no se podrá elegir en movimientos nuevos y sus presupuestos se desactivarán.</p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-4">
            <?= $form->field($model, 'activa', ['options' => ['class' => 'form-check form-switch mb-0']])
                ->checkbox(['class' => 'form-check-input', 'role' => 'switch'], false)
                ->label(null, ['class' => 'form-check-label']) ?>
            <?= $form->field($model, 'revisada', ['options' => ['class' => 'form-check form-switch mb-0']])
                ->checkbox(['class' => 'form-check-input', 'role' => 'switch'], false)
                ->label(null, ['class' => 'form-check-label']) ?>
        </div>
    </section>

    <div class="cf-form-actions d-flex gap-2 flex-wrap">
        <?= Html::a('Cancelar', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
