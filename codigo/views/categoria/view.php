<?php

use app\models\Categoria;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Categorías', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$siNo = [1 => 'Sí', 0 => 'No'];
?>
<div class="categoria-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => '¿Seguro que quieres eliminar esta categoría?',
                'method' => 'post',
            ],
        ]) ?>
        <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'nombre',
            'descripcion:ntext',
            [
                'attribute' => 'clase_movimiento_id',
                'value' => Categoria::getClasesMovimiento()[$model->clase_movimiento_id] ?? $model->clase_movimiento_id,
            ],
            [
                'attribute' => 'categoria_id',
                'value' => $model->padre ? $model->padre->nombre : '— (categoría principal)',
            ],
            [
                'label' => 'Subcategorías',
                'value' => implode(', ', array_map(function ($h) { return $h->nombre; }, $model->hijas)) ?: '—',
            ],
            [
                'attribute' => 'color',
                'format' => 'raw',
                'value' => $model->color
                    ? '<span style="display:inline-block;width:16px;height:16px;border-radius:50%;vertical-align:middle;margin-right:6px;background:'
                        . Html::encode($model->color) . '"></span>' . Html::encode($model->color)
                    : '—',
            ],
            'icono',
            [
                'attribute' => 'activa',
                'value' => $siNo[(int)$model->activa],
            ],
            [
                'attribute' => 'revisada',
                'value' => $siNo[(int)$model->revisada],
            ],
        ],
    ]) ?>

</div>
