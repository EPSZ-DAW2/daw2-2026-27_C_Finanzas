<?php

use app\models\Presupuesto;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var array $listaCategorias */
/** @var array $listaGrupos */

// Campo con un texto pegado a la derecha (€ o %).
$conSufijo = function ($sufijo) {
    return ['template' => "{label}\n<div class=\"input-group\">{input}<span class=\"input-group-text\">$sufijo</span></div>\n{hint}\n{error}"];
};
?>
<div class="presupuesto-form cf-entity-form">

    <?php $form = ActiveForm::begin(); ?>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.3" fill="currentColor"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Qué quieres controlar</h2>
                <p class="cf-form-section-description">La categoría de gasto y si el presupuesto es personal o de un grupo.</p>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <?= $form->field($model, 'categoria_id')
                    ->dropDownList($listaCategorias, ['prompt' => 'Selecciona una categoría de gasto'])
                    ->hint('Si eliges una categoría principal, también cuentan sus subcategorías.') ?>
            </div>
            <div class="col-md-6">
                <?php if ($model->isNewRecord): ?>
                    <?= $form->field($model, 'grupo_id')
                        ->dropDownList($listaGrupos, ['prompt' => 'Personal (solo para mí)'])
                        ->label('Ámbito')
                        ->hint('Para un presupuesto compartido, elige uno de los grupos que gestionas.') ?>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="control-label">Ámbito</label>
                        <input type="text" class="form-control" readonly
                               value="<?= Html::encode($model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal') ?>">
                        <div class="form-text">El ámbito no se puede cambiar. Si lo necesitas, crea un presupuesto nuevo.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M17 6.5A7 7 0 1 0 17 17.5"/><path d="M4 10h9M4 14h9"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Límite y aviso</h2>
                <p class="cf-form-section-description">Cuánto quieres gastar como máximo, cada cuánto y cuándo avisarte.</p>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-md-4">
                <?= $form->field($model, 'importe_limite', $conSufijo('€'))
                    ->input('number', ['step' => '0.01', 'min' => '0.01', 'placeholder' => '0,00']) ?>
            </div>
            <div class="col-sm-6 col-md-4">
                <?= $form->field($model, 'clase_periodo_id')->dropDownList(Presupuesto::getClasesPeriodo()) ?>
            </div>
            <div class="col-sm-6 col-md-4">
                <?= $form->field($model, 'porcentaje_aviso', $conSufijo('%'))
                    ->input('number', ['min' => 1, 'max' => 100])
                    ->hint('Te avisaremos al llegar a este % del límite.') ?>
            </div>
        </div>
    </section>
    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg></span>
            <div>
                <h2 class="cf-form-section-title">Vigencia</h2>
                <p class="cf-form-section-description">Desde cuándo cuenta el presupuesto y si está activo.</p>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-md-4">
                <?= $form->field($model, 'fecha_inicio')->input('date') ?>
            </div>
            <div class="col-sm-6 col-md-4">
                <?= $form->field($model, 'fecha_fin')->input('date')->hint('Déjalo vacío si no tiene fin.') ?>
            </div>
            <div class="col-md-4 d-flex align-items-center">
                <?= $form->field($model, 'activo', ['options' => ['class' => 'form-check form-switch mb-3']])
                    ->checkbox(['class' => 'form-check-input', 'role' => 'switch'], false)
                    ->label(null, ['class' => 'form-check-label']) ?>
            </div>
        </div>
    </section>

    <div class="cf-form-actions d-flex gap-2 flex-wrap">
        <?= Html::a('Cancelar', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
