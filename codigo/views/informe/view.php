<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Informe $model */
/** @var float|null $tasaAhorro */
/** @var array $categoriasActuales */

$this->title = 'Informe financiero';
$this->params['breadcrumbs'][] = ['label' => 'Informes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$fmt = Yii::$app->formatter;
$ambito = $model->grupo_id === null ? 'Personal' : ($model->grupo->nombre ?? 'Grupo #' . $model->grupo_id);
$divisa = $model->grupo->divisa ?? 'EUR';

// Escala exclusivamente visual: no modifica los importes históricos.
$maximo = max(abs((float) $model->total_ingresos), abs((float) $model->total_gastos));
$series = [
    ['label' => 'Ingresos', 'importe' => $model->total_ingresos, 'color' => 'ingreso'],
    ['label' => 'Gastos', 'importe' => $model->total_gastos, 'color' => 'gasto'],
];
?>
<div class="informe-view cf-form-page cf-informes cf-informe-detalle">
    <header class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <div class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 17v-3m4 3v-6m4 6v-4"/></svg>
            </div>
            <div>
                <p class="small text-uppercase fw-semibold text-body-secondary mb-1">Mis finanzas</p>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description">
                    <span class="badge cf-badge-primario me-1"><?= Html::encode($model->clasePeriodoNombre) ?></span>
                    <?= Html::encode($ambito) ?> ·
                    <?= Html::encode($fmt->asDate($model->fecha_desde, 'php:d/m/Y')) ?>
                    – <?= Html::encode($fmt->asDate($model->fecha_hasta, 'php:d/m/Y')) ?>
                </p>
            </div>
        </div>
        <div class="cf-form-page-actions d-flex flex-wrap gap-2">
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Exportar CSV', ['exportar', 'id' => $model->id], ['class' => 'btn btn-finanzas']) ?>
        </div>
    </header>

    <!-- Se muestran los importes guardados, no un recálculo de los movimientos actuales. -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card cf-informe-kpi cf-informe-kpi-main h-100"><div class="card-body">
                <div class="small mb-2">Balance neto</div>
                <div class="fs-4 fw-bold text-break"><?= Html::encode($fmt->asCurrency($model->balance_neto, $divisa)) ?></div>
                <div class="small mt-2"><?= $model->balance_neto < 0 ? 'Balance negativo' : ($model->balance_neto > 0 ? 'Balance positivo' : 'Balance equilibrado') ?></div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card cf-informe-kpi h-100"><div class="card-body">
                <div class="small text-body-secondary mb-2">Ingresos del periodo</div>
                <div class="fs-4 fw-bold importe-ingreso text-break"><?= Html::encode($fmt->asCurrency($model->total_ingresos, $divisa)) ?></div>
                <div class="small text-body-secondary mt-2">Total de ingresos registrados</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card cf-informe-kpi h-100"><div class="card-body">
                <div class="small text-body-secondary mb-2">Gastos del periodo</div>
                <div class="fs-4 fw-bold importe-gasto text-break"><?= Html::encode($fmt->asCurrency($model->total_gastos, $divisa)) ?></div>
                <div class="small text-body-secondary mt-2">Total de gastos registrados</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card cf-informe-kpi h-100"><div class="card-body">
                <div class="small text-body-secondary mb-2">Tasa de ahorro</div>
                <div class="fs-4 fw-bold text-break <?= $tasaAhorro === null ? '' : ($tasaAhorro < 0 ? 'importe-gasto' : 'importe-ingreso') ?>">
                    <?= $tasaAhorro === null ? 'No disponible' : Html::encode($fmt->asPercent($tasaAhorro / 100, 2)) ?>
                </div>
                <div class="small text-body-secondary mt-2">
                    <?= $tasaAhorro === null ? 'Sin ingresos positivos en el periodo' : 'Balance neto / ingresos' ?>
                </div>
            </div></div>
        </div>
    </div>

    <div class="row g-4 align-items-start mb-4">
        <div class="col-12 col-xl-7">
            <section class="card cf-informe-kpi">
                <div class="card-body p-3 p-lg-4">
                    <div class="cf-form-section-header">
                        <div class="cf-form-section-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M3 3v18h18M8 17v-5m5 5V7m5 10v-8"/></svg></div>
                        <div><h2 class="h5 mb-1">Resumen financiero</h2><p class="small text-body-secondary mb-0">Comparativa de ingresos y gastos del periodo.</p></div>
                    </div>
                    <?php if ($maximo > 0): ?>
                        <?php foreach ($series as $serie): ?>
                            <?php $porcentaje = abs((float) $serie['importe']) / $maximo * 100; ?>
                            <div class="mb-4">
                                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                                    <span><?= Html::encode($serie['label']) ?></span>
                                    <strong class="importe-<?= $serie['color'] ?>"><?= Html::encode($fmt->asCurrency($serie['importe'], $divisa)) ?></strong>
                                </div>
                                <div class="cf-informe-bar-track" aria-hidden="true">
                                    <div class="cf-informe-bar cf-informe-bar-<?= $serie['color'] ?>" style="width: <?= number_format($porcentaje, 4, '.', '') ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <p class="small text-body-secondary mb-0">Longitud de las barras proporcional al mayor importe en valor absoluto.</p>
                    <?php else: ?>
                        <div class="text-center py-4 text-body-secondary">El informe no registra ingresos ni gastos en este periodo.</div>
                    <?php endif; ?>
                    <div class="border-top pt-3 mt-4 d-flex justify-content-between flex-wrap gap-2">
                        <span class="fw-semibold">Resultado financiero</span>
                        <strong class="<?= $model->balance_neto < 0 ? 'importe-gasto' : 'importe-ingreso' ?>"><?= Html::encode($fmt->asCurrency($model->balance_neto, $divisa)) ?></strong>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="card cf-informe-kpi">
                <div class="card-body p-3 p-lg-4">
                    <div class="cf-form-section-header">
                        <div class="cf-form-section-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="17" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M9 11h6M9 15h6"/></svg></div>
                        <div><h2 class="h5 mb-1">Datos del informe</h2><p class="small text-body-secondary mb-0">Identificación y periodo analizado.</p></div>
                    </div>
                    <div class="table-responsive">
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
                    </div>
                </div>
            </section>
        </div>
    </div>
    <section class="card cf-informe-kpi mb-4">
        <div class="card-body p-3 p-lg-4">
            <div class="cf-form-section-header">
                <div class="cf-form-section-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18M7 8h13M7 13h9M7 18h5"/></svg>
                </div>
                <div>
                    <h2 class="h5 mb-1">Categorías con más gasto</h2>
                    <p class="small text-body-secondary mb-0">Hasta cinco categorías, según los movimientos actuales del periodo seleccionado.</p>
                </div>
            </div>
            <?php if ($categoriasActuales): ?>
                <?php $maxCategoria = max(0.0, (float) $categoriasActuales[0]['total']); ?>
                <?php foreach ($categoriasActuales as $categoria): ?>
                    <?php $porcentaje = $maxCategoria > 0 ? max(0, min(100, 100 * (float) $categoria['total'] / $maxCategoria)) : 0; ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2 mb-2">
                            <span class="text-break"><?= Html::encode($categoria['nombre']) ?></span>
                            <strong class="importe-gasto"><?= Html::encode($fmt->asCurrency($categoria['total'], $divisa)) ?></strong>
                        </div>
                        <div class="cf-informe-bar-track" aria-hidden="true">
                            <div class="cf-informe-bar cf-informe-bar-gasto" style="width: <?= number_format($porcentaje, 4, '.', '') ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-body-secondary mb-3">No hay gastos por categoría en los movimientos actuales del periodo.</p>
            <?php endif; ?>
            <p class="small text-body-secondary mb-0">Este desglose se consulta al abrir el informe. Puede diferir de los importes históricos si se han modificado los movimientos.</p>
        </div>
    </section>

    <div class="cf-form-note d-flex align-items-start gap-3">
        <div class="cf-form-section-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
        <div><h2 class="h6 mb-1">Informe histórico</h2><p class="small text-body-secondary mb-0">Los ingresos, gastos, balance y tasa de ahorro corresponden a los importes guardados al generar el informe. El desglose de categorías muestra los movimientos actuales del mismo periodo.</p></div>
    </div>
</div>
