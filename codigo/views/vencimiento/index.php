<?php

use yii\bootstrap5\ActiveForm;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var app\models\VencimientoSearch $searchModel */

$this->title = 'Vencimientos';
$this->params['breadcrumbs'][] = $this->title;
$fmt = Yii::$app->formatter;
?>
<div class="vencimiento-index">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">Organiza los próximos pagos personales y de tus grupos.</p>
        </div>
        <?= Html::a('Nuevo vencimiento', ['create'], ['class' => 'btn btn-finanzas']) ?>
    </div>

    <!-- Filtros de búsqueda; el ámbito se restringe en VencimientoSearch. -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['class' => 'row g-3 align-items-end'],
                'fieldConfig' => ['options' => ['class' => 'mb-0']],
            ]); ?>
            <div class="col-md-4">
                <?= $form->field($searchModel, 'concepto')->textInput(['placeholder' => 'Buscar concepto…']) ?>
            </div>
            <div class="col-md-3">
                <?= $form->field($searchModel, 'pagado')->dropDownList(
                    [0 => 'Pendiente', 1 => 'Pagado'], ['prompt' => 'Todos los estados']
                )->label('Estado') ?>
            </div>
            <div class="col-md-3">
                <?= $form->field($searchModel, 'fecha_vencimiento')->input('date') ?>
            </div>
            <div class="col-md-2 d-flex flex-wrap gap-2">
                <?= Html::submitButton('Filtrar', ['class' => 'btn btn-finanzas']) ?>
                <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'tableOptions' => ['class' => 'table table-hover align-middle'],
                    'emptyText' => 'No se han encontrado vencimientos con estos filtros.',
                    'columns' => [
                        [
                            'attribute' => 'concepto',
                            'format' => 'raw',
                            'value' => static function ($model) {
                                return Html::a(Html::encode($model->concepto), ['view', 'id' => $model->id],
                                    ['class' => 'fw-semibold text-decoration-none']);
                            },
                        ],
                        [
                            'label' => 'Ámbito',
                            'value' => static function ($model) {
                                return $model->grupo_id === null ? 'Personal' : ($model->grupo->nombre ?? 'Grupo #' . $model->grupo_id);
                            },
                        ],
                        [
                            'attribute' => 'importe',
                            'headerOptions' => ['class' => 'text-end'],
                            'contentOptions' => ['class' => 'text-end text-nowrap'],
                            'value' => static function ($model) use ($fmt) {
                                $divisa = $model->grupo->divisa ?? 'EUR';
                                return $model->importe === null ? 'Por determinar' : $fmt->asCurrency($model->importe, $divisa);
                            },
                        ],
                        [
                            'attribute' => 'fecha_vencimiento',
                            'contentOptions' => ['class' => 'text-nowrap'],
                            'format' => ['date', 'php:d/m/Y'],
                        ],
                        [
                            'attribute' => 'pagado',
                            'label' => 'Estado',
                            'format' => 'raw',
                            'value' => static function ($model) {
                                if ($model->pagado) {
                                    return Html::tag('span', 'Pagado', ['class' => 'badge text-bg-success']);
                                }
                                $atrasado = $model->fecha_vencimiento < date('Y-m-d');
                                return Html::tag('span', $atrasado ? 'Atrasado' : 'Pendiente',
                                    ['class' => 'badge ' . ($atrasado ? 'text-bg-danger' : 'text-bg-warning')]);
                            },
                        ],
                        [
                            'label' => 'Acciones',
                            'format' => 'raw',
                            'value' => static function ($model) {
                                return Html::a('Ver detalle', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary text-nowrap']);
                            },
                        ],
                    ],
                ]) ?>
            </div>
        </div>
    </div>
</div>
