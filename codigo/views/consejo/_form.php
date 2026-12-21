<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */
/** @var array $listaCategorias */

$idLista = 'consejo-categorias-sugeridas';

$this->registerCss(<<<'CSS'
#main .cf-consejo-ui .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: var(--cf-ui-surface);
    --bs-btn-border-color: #b7c6bf;
    --bs-btn-hover-color: var(--cf-ui-text);
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #8ea39a;
    --bs-btn-active-color: var(--cf-ui-text);
    --bs-btn-active-bg: #dfeae5;
    --bs-btn-active-border-color: #7c9489;
    --bs-btn-focus-shadow-rgb: 31, 111, 92;
}
[data-bs-theme="dark"] #main .cf-consejo-ui .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: rgba(255, 255, 255, .04);
    --bs-btn-border-color: #5b7268;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #7e9a8e;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #324a40;
    --bs-btn-active-border-color: #8fad9f;
}
#main .cf-consejo-ui .form-check-input:checked {
    background-color: var(--cf-ui-brand);
    border-color: var(--cf-ui-brand);
}
CSS, [], 'cf-consejo-ui-form');
?>
<div class="consejo-form cf-entity-form">

    <?php $form = ActiveForm::begin(); ?>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Información principal</h2>
                <p class="cf-form-section-description">Define un título claro y asigna una temática para organizar el portal público.</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <?= $form->field($model, 'titulo')->textInput([
                    'maxlength' => true,
                    'autofocus' => $model->isNewRecord,
                    'placeholder' => 'Ej.: Cómo empezar tu fondo de emergencia paso a paso',
                ]) ?>
            </div>
            <div class="col-lg-4">
                <?= $form->field($model, 'categoria')
                    ->textInput([
                        'maxlength' => true,
                        'list' => $idLista,
                        'autocomplete' => 'off',
                        'placeholder' => 'Ej.: Ahorro, Presupuestos…',
                    ])
                    ->hint('Elige una temática sugerida o escribe una nueva.') ?>
                <datalist id="<?= $idLista ?>">
                    <?php foreach ($listaCategorias as $categoria): ?>
                        <option value="<?= Html::encode($categoria) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>
        </div>
    </section>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <path d="M14 2v6h6"/>
                    <path d="M8 13h8M8 17h6"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Contenido del artículo</h2>
                <p class="cf-form-section-description">Escribe un resumen breve para las tarjetas y desarrolla el texto completo del consejo.</p>
            </div>
        </div>

        <?= $form->field($model, 'resumen')->textarea([
            'rows' => 3,
            'maxlength' => 500,
            'placeholder' => 'Resumen breve que se mostrará en la portada y en el listado público…',
        ]) ?>

        <?= $form->field($model, 'contenido')->textarea([
            'rows' => 10,
            'placeholder' => 'Redacta aquí el contenido completo del consejo…',
        ]) ?>
    </section>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="7" width="20" height="10" rx="5"/>
                    <circle cx="16" cy="12" r="3" fill="currentColor"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Visibilidad en el portal</h2>
                <p class="cf-form-section-description">Controla si este consejo es visible para los visitantes o permanece en borrador.</p>
            </div>
        </div>

        <div class="cf-form-state">
            <?= $form->field($model, 'visible')->checkbox() ?>
        </div>

        <?php if (!$model->isNewRecord): ?>
            <div class="cf-form-note">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 16v-4"/>
                    <path d="M12 8h.01"/>
                </svg>
                <span>
                    La autoría, las fechas de creación, modificación y publicación se registran automáticamente
                    y no se pueden editar desde este formulario.
                </span>
            </div>
        <?php endif; ?>
    </section>

    <div class="cf-form-actions">
        <?= Html::a(
            'Cancelar',
            $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
