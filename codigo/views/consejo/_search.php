<?php

use app\models\Consejo;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\ConsejoSearch $model */
/** @var array $listaCategorias */

$listaCategorias = $listaCategorias ?? Consejo::listaCategorias();
$estados = [
    Consejo::VISIBLE_SI => 'Publicado',
    Consejo::VISIBLE_NO => 'Borrador',
];
$etiqueta = ['class' => 'form-label small fw-semibold'];
$campo = ['options' => ['class' => 'mb-0']];
?>
<div class="consejo-search cf-search-panel card mb-4">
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
                <p class="cf-form-section-description">Busca consejos por texto libre o filtra por temática y estado de publicación.</p>
            </div>
        </div>

        <?php $form = ActiveForm::begin([
            'action' => ['index'],
            'method' => 'get',
            'options' => ['class' => 'cf-search-form'],
        ]); ?>

        <div class="row g-3 align-items-start">
            <div class="col-12 col-md-5 col-xl-6">
                <?= $form->field($model, 'texto', $campo)
                    ->textInput([
                        'placeholder' => 'Palabras del título, resumen o contenido…',
                        'class' => 'form-control',
                    ])
                    ->label('Búsqueda general', $etiqueta) ?>
            </div>

            <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                <?= $form->field($model, 'categoria', $campo)
                    ->dropDownList($listaCategorias, [
                        'prompt' => 'Todas',
                        'class' => 'form-select',
                    ])
                    ->label('Temática', $etiqueta) ?>
            </div>

            <div class="col-12 col-sm-6 col-md-3 col-xl-3">
                <?= $form->field($model, 'visible', $campo)
                    ->dropDownList($estados, [
                        'prompt' => 'Todos',
                        'class' => 'form-select',
                    ])
                    ->label('Estado', $etiqueta) ?>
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
