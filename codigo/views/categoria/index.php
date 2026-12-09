<?php

use app\models\Categoria;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\CategoriaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaPadres */

$this->title = 'Categorías';
$this->params['breadcrumbs'][] = $this->title;
$siNo = [1 => 'Sí', 0 => 'No'];
?>
<div class="categoria-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Nueva categoría', ['create'], ['class' => 'btn btn-success']) ?>
        <?= Html::a('Unificar categorías duplicadas', ['unificar'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            [
                'attribute' => 'nombre',
                'format' => 'raw',
                'value' => function (Categoria $model) {
                    $muestra = $model->color
                        ? '<span style="display:inline-block;width:12px;height:12px;border-radius:50%;margin-right:6px;background:' . Html::encode($model->color) . '"></span>'
                        : '';
                    $prefijo = $model->categoria_id ? '&nbsp;&nbsp;↳ ' : '';
                    return $prefijo . $muestra . Html::encode($model->nombre);
                },
            ],
            [
                'attribute' => 'clase_movimiento_id',
                'filter' => Categoria::getClasesMovimiento(),
                'value' => function (Categoria $model) {
                    return Categoria::getClasesMovimiento()[$model->clase_movimiento_id] ?? $model->clase_movimiento_id;
                },
            ],
            [
                'attribute' => 'categoria_id',
                'filter' => $listaPadres,
                'value' => function (Categoria $model) {
                    return $model->padre ? $model->padre->nombre : '—';
                },
            ],
            [
                'attribute' => 'activa',
                'filter' => $siNo,
                'value' => function (Categoria $model) use ($siNo) {
                    return $siNo[(int)$model->activa];
                },
            ],
            [
                'attribute' => 'revisada',
                'filter' => $siNo,
                'value' => function (Categoria $model) use ($siNo) {
                    return $siNo[(int)$model->revisada];
                },
            ],
            [
                'class' => ActionColumn::class,
                'urlCreator' => function ($action, Categoria $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
            ],
        ],
    ]); ?>

</div>
