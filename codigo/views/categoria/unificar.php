<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array $listaCategorias */
/** @var int|null $origenId */
/** @var int|null $destinoId */

$this->title = 'Unificar categorías duplicadas';
$this->params['breadcrumbs'][] = ['label' => 'Categorías', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="categoria-unificar cf-form-page">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="12" r="2.5"/><path d="M8.5 6.5c4 .5 5 3 7 5M8.5 17.5c4-.5 5-3 7-5"/></svg></span>
            <div>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description">Junta dos categorías repetidas en una sola sin perder ningún dato.</p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card cf-form-page-card">
                <div class="card-body p-4">
                    <?= Html::beginForm(['unificar'], 'post') ?>

                    <div class="row g-3 align-items-end">
                        <div class="col-md">
                            <?= Html::label('Categoría duplicada', 'origen_id', ['class' => 'form-label fw-semibold']) ?>
                            <?= Html::dropDownList('origen_id', $origenId, $listaCategorias, [
                                'id' => 'origen_id', 'class' => 'form-select', 'prompt' => 'Selecciona…',
                            ]) ?>
                            <div class="form-text">Se eliminará al terminar.</div>
                        </div>
                        <div class="col-md-auto text-center pb-md-4 fs-4 text-body-secondary" aria-hidden="true">→</div>
                        <div class="col-md">
                            <?= Html::label('Categoría que se conserva', 'destino_id', ['class' => 'form-label fw-semibold']) ?>
                            <?= Html::dropDownList('destino_id', $destinoId, $listaCategorias, [
                                'id' => 'destino_id', 'class' => 'form-select', 'prompt' => 'Selecciona…',
                            ]) ?>
                            <div class="form-text">Tiene que estar activa y ser del mismo tipo.</div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap border-top pt-3 mt-4">
                        <?= Html::submitButton('Unificar', [
                            'class' => 'btn btn-danger',
                            'data-confirm' => '¿Seguro? La categoría duplicada se eliminará y no se puede deshacer.',
                        ]) ?>
                        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                    </div>

                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 bg-body-tertiary h-100">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Qué pasará</h2>
                    <ol class="small ps-3 mb-3">
                        <li class="mb-1">Los <strong>movimientos, presupuestos y vencimientos</strong> de la duplicada pasan a la que se conserva.</li>
                        <li class="mb-1">Sus <strong>subcategorías</strong> también se mueven.</li>
                        <li>La categoría duplicada se <strong>elimina</strong>.</li>
                    </ol>
                    <div class="alert alert-warning small py-2 mb-0">
                        Se hace todo de una vez (o nada si hay un error) y <strong>no se puede deshacer</strong>.
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
