<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */
/** @var int $numUsos */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Etiquetas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$colorSeguro = $model->getColorSeguro();
?>
<div class="etiqueta-view">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="etiqueta-color" style="background-color: <?= Html::encode($colorSeguro) ?>;">
                    #<?= Html::encode($model->nombre) ?>
                </span>
                <?php if ($model->esRevisada()): ?>
                    <span class="badge text-bg-success">Revisada</span>
                <?php else: ?>
                    <span class="badge text-bg-warning">Pendiente de revisión</span>
                <?php endif; ?>
            </div>
            <p class="text-body-secondary small mb-0">
                Asociada actualmente a <strong><?= Html::encode((string) $numUsos) ?></strong>
                <?= $numUsos === 1 ? 'movimiento' : 'movimientos' ?>.
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Unificar con otra', ['unificar', 'origen_id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'method' => 'post',
                    'confirm' => '¿Seguro que quieres eliminar la etiqueta "' . $model->nombre . '"?'
                        . ($numUsos > 0 ? ' Se desvinculará de ' . $numUsos . ($numUsos === 1 ? ' movimiento.' : ' movimientos.') : ''),
                ],
            ]) ?>
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-borderless align-middle mb-0'],
                'attributes' => [
                    'id',
                    'nombre',
                    [
                        'attribute' => 'color',
                        'format' => 'raw',
                        'value' => '<span class="d-inline-block rounded-circle align-middle me-2 border" '
                            . 'style="width:18px;height:18px;background-color:' . Html::encode($colorSeguro) . '"></span>'
                            . '<code>' . Html::encode($colorSeguro) . '</code>',
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'ntext',
                        'value' => $model->descripcion ?: '—',
                    ],
                    [
                        'attribute' => 'revisada',
                        'format' => 'raw',
                        'value' => $model->esRevisada()
                            ? '<span class="badge text-bg-success">Sí</span>'
                            : '<span class="badge text-bg-warning">No</span>',
                    ],
                    [
                        'label' => 'Movimientos asociados',
                        'value' => (string) $numUsos,
                    ],
                ],
            ]) ?>
        </div>
    </div>

</div>
