<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array<int, string> $listaEtiquetas */
/** @var mixed $origenId */
/** @var mixed $destinoId */

$this->title = 'Unificar etiquetas duplicadas';
$this->params['breadcrumbs'][] = ['label' => 'Etiquetas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$this->registerCss(<<<'CSS'
#main .cf-etiqueta-ui .btn-outline-secondary {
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
[data-bs-theme="dark"] #main .cf-etiqueta-ui .btn-outline-secondary {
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
#main .cf-etiqueta-ui .btn-danger {
    --bs-btn-color: #fff;
    --bs-btn-bg: #b42318;
    --bs-btn-border-color: #b42318;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: #912018;
    --bs-btn-hover-border-color: #912018;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #7a1b14;
    --bs-btn-active-border-color: #7a1b14;
    --bs-btn-focus-shadow-rgb: 180, 35, 24;
}
CSS, [], 'cf-etiqueta-ui-unificar');
?>
<div class="etiqueta-unificar cf-form-page cf-etiqueta-ui">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="6" cy="6" r="2.5"/>
                    <circle cx="6" cy="18" r="2.5"/>
                    <circle cx="18" cy="12" r="2.5"/>
                    <path d="M8.5 6.5c4 .5 5 3 7 5M8.5 17.5c4-.5 5-3 7-5"/>
                </svg>
            </span>
            <div>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description">Junta dos etiquetas repetidas en una sola sin perder movimientos ni generar duplicados.</p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver al listado',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
        </div>
    </div>

    <?php if (count($listaEtiquetas) < 2): ?>
        <div class="card cf-form-page-card">
            <div class="card-body">
                <div class="alert alert-info mb-3">
                    Se necesitan al menos dos etiquetas registradas para poder realizar una unificación.
                </div>
                <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card cf-form-page-card">
                    <div class="card-body">
                        <div class="cf-form-section-header">
                            <span class="cf-form-section-icon" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="6" cy="6" r="2.5"/>
                                    <circle cx="6" cy="18" r="2.5"/>
                                    <circle cx="18" cy="12" r="2.5"/>
                                    <path d="M8.5 6.5c4 .5 5 3 7 5M8.5 17.5c4-.5 5-3 7-5"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="cf-form-section-title">Selección de etiquetas</h2>
                                <p class="cf-form-section-description">Elige la etiqueta duplicada que se eliminará y la etiqueta destino que conservará sus movimientos.</p>
                            </div>
                        </div>

                        <?= Html::beginForm(['unificar'], 'post', ['class' => 'cf-entity-form']) ?>

                        <div class="row g-3 align-items-start">
                            <div class="col-md">
                                <?= Html::label('Etiqueta duplicada / origen (se eliminará)', 'origen_id', ['class' => 'form-label fw-semibold']) ?>
                                <?= Html::dropDownList('origen_id', $origenId, $listaEtiquetas, [
                                    'id' => 'origen_id',
                                    'class' => 'form-select',
                                    'prompt' => '— Selecciona etiqueta origen —',
                                    'required' => true,
                                ]) ?>
                                <div class="form-text">Sus asociaciones pasarán a la etiqueta destino y se eliminará al finalizar.</div>
                            </div>

                            <div class="col-md-auto text-center align-self-center fs-4 text-body-secondary py-1 py-md-0" aria-hidden="true">
                                <span class="d-none d-md-inline">→</span>
                                <span class="d-md-none">↓</span>
                            </div>

                            <div class="col-md">
                                <?= Html::label('Etiqueta destino (se conservará)', 'destino_id', ['class' => 'form-label fw-semibold']) ?>
                                <?= Html::dropDownList('destino_id', $destinoId, $listaEtiquetas, [
                                    'id' => 'destino_id',
                                    'class' => 'form-select',
                                    'prompt' => '— Selecciona etiqueta destino —',
                                    'required' => true,
                                ]) ?>
                                <div class="form-text">Conservará todos los movimientos sin duplicar etiquetas ya asignadas.</div>
                            </div>
                        </div>

                        <div class="cf-form-actions mt-4">
                            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                            <?= Html::submitButton('Unificar etiquetas', [
                                'class' => 'btn btn-danger',
                                'data-confirm' => '¿Seguro que quieres unificar estas etiquetas? La etiqueta origen se eliminará definitivamente.',
                            ]) ?>
                        </div>

                        <?= Html::endForm() ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card cf-form-page-card h-100">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Qué pasará</h2>
                        <ol class="small ps-3 mb-3">
                            <li class="mb-2">Todos los <strong>movimientos</strong> asociados a la etiqueta origen pasan a la etiqueta destino.</li>
                            <li class="mb-2">Si un movimiento ya tenía ambas etiquetas, los <strong>duplicados se descartan</strong> automáticamente.</li>
                            <li>La etiqueta duplicada (origen) se <strong>elimina</strong> de forma definitiva.</li>
                        </ol>
                        <div class="alert alert-warning small py-2 mb-0">
                            Se ejecuta todo en una única transacción (si hay un error, se revierten todos los cambios) y <strong>no se puede deshacer</strong>.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>
