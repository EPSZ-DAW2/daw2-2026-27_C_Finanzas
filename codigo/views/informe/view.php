<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Informe $model */

$this->title = 'Informe financiero';
$this->params['breadcrumbs'][] = ['label' => 'Informes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$fmt = Yii::$app->formatter;
$ambito = $model->grupo_id === null ? 'Personal' : ($model->grupo->nombre ?? 'Grupo #' . $model->grupo_id);
$divisa = $model->grupo->divisa ?? 'EUR';
?>
<div class="informe-view">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="badge cf-badge-primario"><?= Html::encode($model->clasePeriodoNombre) ?></span>
            </div>
            <p class="text-body-secondary mb-0">
                <?= Html::encode($ambito) ?> ·
                <?= Html::encode($fmt->asDate($model->fecha_desde, 'php:d/m/Y')) ?>
                – <?= Html::encode($fmt->asDate($model->fecha_hasta, 'php:d/m/Y')) ?>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Exportar CSV', ['exportar', 'id' => $model->id], ['class' => 'btn btn-finanzas']) ?>
        </div>
    </div>
    <!-- Se muestran los importes guardados, no un recálculo de los movimientos actuales. -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-body-secondary mb-1">Ingresos del periodo</div>
                <div class="fs-4 fw-bold importe-ingreso"><?= Html::encode($fmt->asCurrency($model->total_ingresos, $divisa)) ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-body-secondary mb-1">Gastos del periodo</div>
                <div class="fs-4 fw-bold importe-gasto"><?= Html::encode($fmt->asCurrency($model->total_gastos, $divisa)) ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-body-secondary mb-1">Balance neto</div>
                <div class="fs-4 fw-bold <?= $model->balance_neto < 0 ? 'importe-gasto' : 'importe-ingreso' ?>"><?= Html::encode($fmt->asCurrency($model->balance_neto, $divisa)) ?></div>
            </div></div>
        </div>
    </div>
    <section class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5 mb-3">Datos del informe</h2>
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table align-middle mb-0'],
                'attributes' => [
                    ['label' => 'Ámbito', 'value' => $ambito],
                    ['label' => 'Periodo', 'value' => $model->clasePeriodoNombre],
                    'fecha_desde:date',
                    'fecha_hasta:date',
                    ['label' => 'Divisa', 'value' => $divisa],
                    ['attribute' => 'fecha_generacion', 'format' => ['datetime', 'php:d/m/Y H:i']],
                ],
            ]) ?>
            <p class="small text-body-secondary mt-3 mb-0">Los importes corresponden a los movimientos existentes cuando se generó el informe.</p>
        </div>
    </section>
</div>
