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

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        Todos los <strong>movimientos, presupuestos, vencimientos y subcategorías</strong> de la categoría duplicada
        pasarán a la categoría que se conserva, y después la duplicada se eliminará.
        Las dos tienen que ser del mismo tipo (ingreso o gasto). <strong>No se puede deshacer.</strong>
    </p>

    <?= Html::beginForm(['unificar'], 'post') ?>

    <div class="mb-3">
        <?= Html::label('Categoría duplicada (se eliminará)', 'origen_id', ['class' => 'form-label']) ?>
        <?= Html::dropDownList('origen_id', $origenId, $listaCategorias, ['id' => 'origen_id', 'class' => 'form-select', 'prompt' => '— Selecciona —']) ?>
    </div>

    <div class="mb-3">
        <?= Html::label('Categoría que se conserva', 'destino_id', ['class' => 'form-label']) ?>
        <?= Html::dropDownList('destino_id', $destinoId, $listaCategorias, ['id' => 'destino_id', 'class' => 'form-select', 'prompt' => '— Selecciona —']) ?>
    </div>

    <div class="form-group">
        <?= Html::submitButton('Unificar', [
            'class' => 'btn btn-danger',
            'data-confirm' => '¿Seguro? La categoría duplicada se eliminará y no se puede deshacer.',
        ]) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?= Html::endForm() ?>

</div>
