<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var array<int, string> $listaEtiquetas */
/** @var mixed $origenId */
/** @var mixed $destinoId */

$this->title = 'Unificar etiquetas duplicadas';
$this->params['breadcrumbs'][] = ['label' => 'Etiquetas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="etiqueta-unificar">

    <h1 class="h2 fw-bold mb-2"><?= Html::encode($this->title) ?></h1>
    <p class="text-body-secondary mb-4">
        Todos los movimientos asociados a la etiqueta duplicada pasarán a la etiqueta que se conserva,
        eliminando automáticamente posibles duplicados si un movimiento ya tenía ambas etiquetas.
        Al finalizar, la etiqueta origen se eliminará. <strong>Esta operación no se puede deshacer.</strong>
    </p>

    <?php if (count($listaEtiquetas) < 2): ?>
        <div class="alert alert-info">
            Se necesitan al menos dos etiquetas registradas para poder realizar una unificación.
        </div>
        <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <?= Html::beginForm(['unificar'], 'post') ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <?= Html::label('Etiqueta duplicada / origen (se eliminará)', 'origen_id', ['class' => 'form-label fw-semibold']) ?>
                        <?= Html::dropDownList('origen_id', $origenId, $listaEtiquetas, [
                            'id' => 'origen_id',
                            'class' => 'form-select',
                            'prompt' => '— Selecciona etiqueta origen —',
                            'required' => true,
                        ]) ?>
                    </div>

                    <div class="col-md-6">
                        <?= Html::label('Etiqueta destino (se conservará)', 'destino_id', ['class' => 'form-label fw-semibold']) ?>
                        <?= Html::dropDownList('destino_id', $destinoId, $listaEtiquetas, [
                            'id' => 'destino_id',
                            'class' => 'form-select',
                            'prompt' => '— Selecciona etiqueta destino —',
                            'required' => true,
                        ]) ?>
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap mt-3">
                    <?= Html::submitButton('Unificar etiquetas', [
                        'class' => 'btn btn-danger',
                        'data-confirm' => '¿Seguro que quieres unificar estas etiquetas? La etiqueta origen se eliminará definitivamente.',
                    ]) ?>
                    <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

                <?= Html::endForm() ?>
            </div>
        </div>
    <?php endif; ?>

</div>
