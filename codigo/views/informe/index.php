<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Informes';
$this->params['breadcrumbs'][] = $this->title;
$fmt = Yii::$app->formatter;
?>
<div class="informe-index">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">Consulta y descarga los informes financieros guardados.</p>
        </div>
        <?= Html::a('Generar informe', ['create'], ['class' => 'btn btn-finanzas']) ?>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'tableOptions' => ['class' => 'table table-hover align-middle'],
                    'emptyText' => 'Todavía no hay informes disponibles.',
                    'columns' => [
                        [
                            'label' => 'Ámbito',
                            'format' => 'raw',
                            'value' => static function ($model) {
                                $ambito = $model->grupo_id === null ? 'Personal' : ($model->grupo->nombre ?? 'Grupo #' . $model->grupo_id);
                                return Html::a(Html::encode($ambito), ['view', 'id' => $model->id], ['class' => 'fw-semibold text-decoration-none']);
                            },
                        ],
                        [
                            'attribute' => 'clase_periodo_id',
                            'value' => 'clasePeriodoNombre',
                        ],
                        [
                            'label' => 'Intervalo',
                            'value' => static function ($model) use ($fmt) {
                                return $fmt->asDate($model->fecha_desde, 'php:d/m/Y') . ' – ' . $fmt->asDate($model->fecha_hasta, 'php:d/m/Y');
                            },
                            'contentOptions' => ['class' => 'text-nowrap'],
                        ],
                        [
                            'attribute' => 'total_ingresos',
                            'headerOptions' => ['class' => 'text-end'],
                            'contentOptions' => ['class' => 'text-end text-nowrap importe-ingreso'],
                            'value' => static function ($model) use ($fmt) {
                                return $fmt->asCurrency($model->total_ingresos, $model->grupo->divisa ?? 'EUR');
                            },
                        ],
                        [
                            'attribute' => 'total_gastos',
                            'headerOptions' => ['class' => 'text-end'],
                            'contentOptions' => ['class' => 'text-end text-nowrap importe-gasto'],
                            'value' => static function ($model) use ($fmt) {
                                return $fmt->asCurrency($model->total_gastos, $model->grupo->divisa ?? 'EUR');
                            },
                        ],
                        [
                            'attribute' => 'balance_neto',
                            'headerOptions' => ['class' => 'text-end'],
                            'contentOptions' => static function ($model) {
                                return ['class' => 'text-end text-nowrap fw-semibold ' . ($model->balance_neto < 0 ? 'importe-gasto' : 'importe-ingreso')];
                            },
                            'value' => static function ($model) use ($fmt) {
                                return $fmt->asCurrency($model->balance_neto, $model->grupo->divisa ?? 'EUR');
                            },
                        ],
                        [
                            'label' => 'Acciones',
                            'format' => 'raw',
                            'contentOptions' => ['class' => 'text-nowrap'],
                            'value' => static function ($model) {
                                return Html::a('Ver detalle', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary me-1'])
                                    . Html::a('CSV', ['exportar', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary', 'aria-label' => 'Descargar informe en CSV']);
                            },
                        ],
                    ],
                ]) ?>
            </div>
        </div>
    </div>
</div>
