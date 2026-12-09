<?php

use app\models\Presupuesto;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\PresupuestoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaCategorias */
/** @var array $listaGruposVisibles */

$this->title = 'Presupuestos';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="presupuesto-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Nuevo presupuesto', ['create'], ['class' => 'btn btn-success']) ?>
    </p>
    <p class="text-body-secondary">El consumo es el del periodo actual (esta semana, este mes o este año) e incluye las subcategorías.</p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            [
                'attribute' => 'categoria_id',
                'filter' => $listaCategorias,
                'value' => function (Presupuesto $model) {
                    return $model->categoria ? $model->categoria->nombre : '';
                },
            ],
            [
                'attribute' => 'grupo_id',
                'label' => 'Ámbito',
                'filter' => $listaGruposVisibles,
                'value' => function (Presupuesto $model) {
                    return $model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal';
                },
            ],
            [
                'attribute' => 'clase_periodo_id',
                'filter' => Presupuesto::getClasesPeriodo(),
                'value' => function (Presupuesto $model) {
                    return Presupuesto::getClasesPeriodo()[$model->clase_periodo_id] ?? $model->clase_periodo_id;
                },
            ],
            [
                'label' => 'Consumo del periodo',
                'format' => 'raw',
                'value' => function (Presupuesto $model) {
                    return $this->render('_consumo', ['model' => $model]);
                },
            ],
            [
                'attribute' => 'activo',
                'filter' => [1 => 'Sí', 0 => 'No'],
                'value' => function (Presupuesto $model) {
                    return $model->activo ? 'Sí' : 'No';
                },
            ],
            [
                'class' => ActionColumn::class,
                'urlCreator' => function ($action, Presupuesto $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
                'visibleButtons' => [
                    'update' => function (Presupuesto $model) {
                        return Yii::$app->user->can('admin') || ($model->grupo_id === null && (int)$model->usuario_id === (int)Yii::$app->user->id)
                            || ($model->grupo_id !== null && in_array((int)$model->grupo_id, Presupuesto::idsGruposDelUsuario(Yii::$app->user->id, true), true));
                    },
                    'delete' => function (Presupuesto $model) {
                        return Yii::$app->user->can('admin') || ($model->grupo_id === null && (int)$model->usuario_id === (int)Yii::$app->user->id)
                            || ($model->grupo_id !== null && in_array((int)$model->grupo_id, Presupuesto::idsGruposDelUsuario(Yii::$app->user->id, true), true));
                    },
                ],
            ],
        ],
    ]); ?>

</div>
