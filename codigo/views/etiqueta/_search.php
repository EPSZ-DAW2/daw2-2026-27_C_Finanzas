<?php

use app\models\Etiqueta;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\EtiquetaSearch $model */

$etiqueta = ['class' => 'form-label small fw-semibold'];
$campo = ['options' => ['class' => 'mb-0']];
?>
<div class="etiqueta-search cf-search-panel card mb-4">
    <div class="card-body">

        <div class="cf-search-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                    <circle cx="8" cy="7" r="2" fill="currentColor"/>
                    <circle cx="16" cy="12" r="2" fill="currentColor"/>
                    <circle cx="10" cy="17" r="2" fill="currentColor"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Filtros de búsqueda</h2>
                <p class="cf-form-section-description">Busca etiquetas por nombre o filtra según su estado de revisión.</p>
            </div>
        </div>

        <?php $form = ActiveForm::begin([
            'action' => ['index'],
            'method' => 'get',
            'options' => ['class' => 'cf-search-form'],
        ]); ?>

        <div class="row g-3 align-items-start">
            <div class="col-12 col-md-7 col-xl-8">
                <?= $form->field($model, 'nombre', $campo)
                    ->textInput(['placeholder' => 'Buscar por nombre…', 'class' => 'form-control'])
                    ->label('Nombre', $etiqueta) ?>
            </div>

            <div class="col-12 col-md-5 col-xl-4">
                <?= $form->field($model, 'revisada', $campo)
                    ->dropDownList(Etiqueta::getEstadosRevisada(), ['prompt' => 'Todas', 'class' => 'form-select'])
                    ->label('Revisada', $etiqueta) ?>
            </div>
        </div>

        <div class="cf-search-actions">
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 1 9 9"/><path d="M3 5v7h7"/></svg> Limpiar',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
            <?= Html::submitButton(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg> Filtrar',
                ['class' => 'btn btn-finanzas']
            ) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
