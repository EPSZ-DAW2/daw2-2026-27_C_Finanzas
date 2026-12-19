<?php

use app\models\Etiqueta;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\EtiquetaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<int, int> $usosPorEtiqueta */

$this->title = 'Etiquetas';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="etiqueta-index">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">
                Gestiona las etiquetas temáticas transversales para clasificar movimientos y unifica etiquetas duplicadas sin perder asociaciones.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Nueva etiqueta', ['create'], ['class' => 'btn btn-finanzas']) ?>
            <?= Html::a('Unificar etiquetas', ['unificar'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <?= $this->render('_search', ['model' => $searchModel]) ?>

    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'emptyText' => 'No se han encontrado etiquetas con los criterios indicados.',
            'columns' => [
                [
                    'attribute' => 'nombre',
                    'format' => 'raw',
                    'value' => function (Etiqueta $model) {
                        $badge = '<span class="etiqueta-color me-2" style="background-color:'
                            . Html::encode($model->getColorSeguro()) . '">#'
                            . Html::encode($model->nombre) . '</span>';
                        $enlace = Html::a(Html::encode($model->nombre), ['view', 'id' => $model->id], ['class' => 'fw-semibold text-decoration-none']);
                        $html = $badge . $enlace;
                        if (!empty($model->descripcion)) {
                            $html .= '<div class="small text-body-secondary mt-1">'
                                . Html::encode(StringHelper::truncate(trim($model->descripcion), 80))
                                . '</div>';
                        }
                        return $html;
                    },
                ],
                [
                    'attribute' => 'color',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Etiqueta $model) {
                        $color = Html::encode($model->getColorSeguro());
                        return '<span class="d-inline-block rounded-circle align-middle me-2 border" '
                            . 'style="width:16px;height:16px;background-color:' . $color . '"></span>'
                            . '<code>' . $color . '</code>';
                    },
                ],
                [
                    'attribute' => 'revisada',
                    'format' => 'raw',
                    'value' => function (Etiqueta $model) {
                        return $model->esRevisada()
                            ? '<span class="badge text-bg-success">Revisada</span>'
                            : '<span class="badge text-bg-warning">Pendiente</span>';
                    },
                ],
                [
                    'label' => 'Movimientos',
                    'contentOptions' => ['class' => 'text-end text-nowrap'],
                    'headerOptions' => ['class' => 'text-end'],
                    'value' => function (Etiqueta $model) use ($usosPorEtiqueta) {
                        return (string) ($usosPorEtiqueta[(int) $model->id] ?? 0);
                    },
                ],
                [
                    'class' => ActionColumn::class,
                    'template' => '{view} {update} {delete}',
                    'contentOptions' => ['class' => 'text-nowrap text-end'],
                    'urlCreator' => function ($action, Etiqueta $model) {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'buttons' => [
                        'view' => function ($url) {
                            return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-outline-secondary']);
                        },
                        'update' => function ($url) {
                            return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']);
                        },
                        'delete' => function ($url, Etiqueta $model) use ($usosPorEtiqueta) {
                            $usos = $usosPorEtiqueta[(int) $model->id] ?? 0;
                            $avisoUsos = $usos > 0
                                ? ' Está asociada a ' . $usos . ($usos === 1 ? ' movimiento' : ' movimientos') . ' (se desvinculará, o puedes unificarla antes).'
                                : '';
                            return Html::a('Eliminar', $url, [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => [
                                    'method' => 'post',
                                    'confirm' => '¿Eliminar la etiqueta "' . $model->nombre . '"?' . $avisoUsos,
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </div>

</div>
