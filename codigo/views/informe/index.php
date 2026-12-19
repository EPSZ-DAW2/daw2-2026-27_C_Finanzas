<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Informes';
$this->params['breadcrumbs'][] = $this->title;
$fmt = Yii::$app->formatter;
$total = $dataProvider->getTotalCount();
?>
<div class="informe-index cf-form-page cf-informes">
    <header class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <div class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 17v-3m4 3v-6m4 6v-4"/></svg>
            </div>
            <div>
                <p class="small text-uppercase fw-semibold text-body-secondary mb-1">Mis finanzas</p>
                <h1 class="cf-form-page-title">Informes financieros</h1>
                <p class="cf-form-page-description">Consulta, analiza y descarga tus informes financieros.</p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a('Generar informe', ['create'], ['class' => 'btn btn-finanzas']) ?>
        </div>
    </header>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card cf-informe-kpi cf-informe-kpi-main h-100">
                <div class="card-body">
                    <div class="mb-2">Informes disponibles</div>
                    <div class="fs-2 fw-bold mb-1"><?= (int) $total ?></div>
                    <div class="small">Informes financieros guardados</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card cf-informe-kpi h-100">
                <div class="card-body">
                    <div class="mb-2">Formato de exportación</div>
                    <div class="fs-2 fw-bold mb-1">CSV</div>
                    <div class="small text-body-secondary">Descarga de datos financieros</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card cf-informe-kpi h-100">
                <div class="card-body">
                    <div class="mb-2">Ámbitos</div>
                    <div class="fs-4 fw-bold mb-1">Personal y grupal</div>
                    <div class="small text-body-secondary">Según tus permisos de acceso</div>
                </div>
            </div>
        </div>
    </div>

    <section class="card cf-informe-kpi mb-3">
        <div class="card-body p-3 p-lg-4">
            <div class="cf-form-section-header">
                <div class="cf-form-section-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v11h14V9M10 13h4"/></svg>
                </div>
                <div>
                    <h2 class="h5 mb-1">Historial de informes</h2>
                    <p class="small text-body-secondary mb-0">Accede a tus informes guardados y descarga sus datos.</p>
                </div>
            </div>
            <?php if ($total === 0): ?>
                <div class="cf-informe-empty text-center py-5 px-3">
                    <div class="cf-informe-empty-icon mx-auto mb-3" aria-hidden="true">
                        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 17v-3m4 3v-6m4 6v-4"/></svg>
                    </div>
                    <h3 class="h5">Todavía no tienes informes</h3>
                    <p class="text-body-secondary mx-auto mb-4">Genera tu primer informe para consultar tus ingresos, gastos y balance neto de un periodo determinado.</p>
                    <?= Html::a('Generar primer informe', ['create'], ['class' => 'btn btn-finanzas']) ?>
                </div>
            <?php else: ?>
                <?= GridView::widget([
                    'dataProvider' => $dataProvider,
                    'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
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
            <?php endif; ?>
        </div>
    </section>
    <div class="d-flex align-items-start gap-2 small text-body-secondary">
        <svg class="flex-shrink-0" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
        <span>Los informes permiten consultar los resultados financieros de un periodo determinado y exportarlos en formato CSV.</span>
    </div>
</div>
