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
<div class="categoria-unificar">

    <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="text-body-secondary mb-4">
        Junta dos categorías repetidas en una sola sin perder ningún dato.
    </p>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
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
