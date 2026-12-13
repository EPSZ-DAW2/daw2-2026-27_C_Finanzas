<?php

use app\models\Presupuesto;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var bool $puedeEditar */

$nombre = $model->categoria ? $model->categoria->nombre : ('#' . $model->id);
$this->title = 'Presupuesto: ' . $nombre;
$this->params['breadcrumbs'][] = ['label' => 'Presupuestos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $nombre;
list($desde, $hasta) = $model->getRangoPeriodo();
$f = Yii::$app->formatter;
?>
<div class="presupuesto-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?php if ($puedeEditar): ?>
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => '¿Seguro que quieres eliminar este presupuesto?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif; ?>
        <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <h5>Consumo del periodo actual (<?= $f->asDate($desde, 'php:d/m/Y') ?> – <?= $f->asDate($hasta, 'php:d/m/Y') ?>)</h5>
    <div class="mb-4"><?= $this->render('_consumo', ['model' => $model]) ?></div>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            [
                'attribute' => 'categoria_id',
                'value' => $nombre,
            ],
            [
                'label' => 'Ámbito',
                'value' => $model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal',
            ],
            [
                'attribute' => 'usuario_id',
                'value' => $model->usuario ? $model->usuario->nick : '',
            ],
            [
                'attribute' => 'importe_limite',
                'value' => $f->asDecimal($model->importe_limite, 2) . ' €',
            ],
            [
                'attribute' => 'clase_periodo_id',
                'value' => Presupuesto::getClasesPeriodo()[$model->clase_periodo_id] ?? $model->clase_periodo_id,
            ],
            [
                'attribute' => 'porcentaje_aviso',
                'value' => $model->porcentaje_aviso . ' %',
            ],
            'fecha_inicio:date',
            [
                'attribute' => 'fecha_fin',
                'value' => $model->fecha_fin ? $f->asDate($model->fecha_fin) : 'Sin fin',
            ],
            [
                'attribute' => 'activo',
                'value' => $model->activo ? 'Sí' : 'No',
            ],
            'crea_fecha:datetime',
            'modi_fecha:datetime',
        ],
    ]) ?>

</div>
