<?php

declare(strict_types=1);

use app\controllers\PanelController;
use app\models\Presupuesto;
use app\models\ResumenFinanciero;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/** @var yii\web\View $this */
/** @var string $ambitoSeleccionado */
/** @var string $nombreAmbito */
/** @var string $divisaActual */
/** @var app\models\Grupo[] $gruposActivos */
/** @var bool $todoCompatible */
/** @var string[] $divisasDetectadas */
/** @var bool $bloqueoTodoMonedas */
/** @var array<string, string> $periodos */
/** @var string $periodoSeleccionado */
/** @var string $etiquetaPeriodo */
/** @var string $etiquetaEvolucion */
/** @var float $saldoTotal */
/** @var array{ingresos: float, gastos: float, balance: float, movimientos: int} $totalesPeriodo */
/** @var array{ingresos: float, gastos: float, balance: float, movimientos: int} $totalesHistorico */
/** @var float|null $tasaAhorro */
/** @var array<int, array{mes: string, etiqueta: string, ingresos: float, gastos: float, balance: float}> $evolucionMensual */
/** @var array<int, array{categoria_id: int, nombre: string, color: string, total: float, porcentaje: float}> $gastosCategorias */
/** @var app\models\Presupuesto[] $presupuestos */
/** @var int $numCuentasActivas */

$this->title = 'Panel de flujo de caja';
$this->params['breadcrumbs'][] = $this->title;

$fmt = Yii::$app->formatter;
$clasesPeriodo = Presupuesto::getClasesPeriodo();
$sinMovimientosHistorico = !$bloqueoTodoMonedas && ((int) $totalesHistorico['movimientos'] === 0);

// Cargar Chart.js vía CDN únicamente cuando hay gráficas que dibujar.
$necesitaChartJs = !$bloqueoTodoMonedas && (!$sinMovimientosHistorico) && ($evolucionMensual !== [] || $gastosCategorias !== []);
if ($necesitaChartJs) {
    $this->registerJsFile(
        'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
        ['position' => View::POS_END, 'defer' => false]
    );
}
?>
<div class="panel-index cf-panel">

    <!-- Cabecera y selector de ámbito / periodo -->
    <header class="cf-panel-header mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
            <div>
                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                    <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                    <?php if (!$bloqueoTodoMonedas): ?>
                        <span class="badge cf-badge-primario"><?= Html::encode($divisaActual) ?></span>
                    <?php endif; ?>
                </div>
                <p class="text-body-secondary mb-0">
                    Resumen financiero en tiempo real &middot; Ámbito: <strong><?= Html::encode($nombreAmbito) ?></strong>
                    <?php if (!$bloqueoTodoMonedas): ?>
                        &middot; Periodo: <strong><?= Html::encode($etiquetaPeriodo) ?></strong>
                    <?php endif; ?>
                </p>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <?= Html::a('Nuevo movimiento', ['/transaccion/create'], ['class' => 'btn btn-finanzas btn-sm']) ?>
                <?= Html::a('Mis cuentas', ['/cuenta/index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                <?= Html::a('Presupuestos', ['/presupuesto/index'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
            </div>
        </div>

        <!-- Barra de filtros: selector de ámbito + periodo -->
        <div class="card cf-panel-filters">
            <div class="card-body py-3">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-8">
                        <div class="small fw-semibold text-body-secondary mb-2">Ámbito de consulta</div>
                        <div class="d-flex flex-wrap gap-2" role="navigation" aria-label="Selector de ámbito">
                            <?= Html::a(
                                'Personal <span class="opacity-75 small">(EUR)</span>',
                                ['/panel/index', 'ambito' => PanelController::AMBITO_PERSONAL, 'periodo' => $periodoSeleccionado],
                                [
                                    'class' => 'btn btn-sm ' . ($ambitoSeleccionado === PanelController::AMBITO_PERSONAL
                                        ? 'btn-finanzas'
                                        : 'btn-outline-secondary'),
                                ]
                            ) ?>

                            <?php foreach ($gruposActivos as $grupo): ?>
                                <?php
                                $divGrupo = strtoupper(trim((string) ($grupo->divisa ?: 'EUR')));
                                $esActivo = $ambitoSeleccionado === (string) $grupo->id;
                                ?>
                                <?= Html::a(
                                    'Grupo: ' . Html::encode($grupo->nombre)
                                    . ' <span class="opacity-75 small">(' . Html::encode($divGrupo) . ')</span>',
                                    ['/panel/index', 'ambito' => (string) $grupo->id, 'periodo' => $periodoSeleccionado],
                                    [
                                        'class' => 'btn btn-sm ' . ($esActivo ? 'btn-finanzas' : 'btn-outline-secondary'),
                                    ]
                                ) ?>
                            <?php endforeach; ?>

                            <?php if ($todoCompatible): ?>
                                <?= Html::a(
                                    'TODO <span class="opacity-75 small">(' . Html::encode($divisasDetectadas[0] ?? 'EUR') . ')</span>',
                                    ['/panel/index', 'ambito' => ResumenFinanciero::TODO, 'periodo' => $periodoSeleccionado],
                                    [
                                        'class' => 'btn btn-sm ' . ($ambitoSeleccionado === ResumenFinanciero::TODO
                                            ? 'btn-finanzas'
                                            : 'btn-outline-secondary'),
                                    ]
                                ) ?>
                            <?php else: ?>
                                <?php $todoActivo = $ambitoSeleccionado === ResumenFinanciero::TODO; ?>
                                <?= Html::a(
                                    'TODO <span class="badge ' . ($todoActivo ? 'text-bg-dark' : 'text-bg-warning') . ' ms-1">Monedas distintas</span>',
                                    ['/panel/index', 'ambito' => ResumenFinanciero::TODO, 'periodo' => $periodoSeleccionado],
                                    [
                                        'class' => 'btn btn-sm ' . ($todoActivo ? 'btn-warning' : 'btn-outline-warning'),
                                        'title' => 'Suma global bloqueada: existen varias monedas (' . implode(', ', $divisasDetectadas) . ').',
                                    ]
                                ) ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <?= Html::beginForm(['/panel/index'], 'get', ['class' => 'd-flex flex-column']) ?>
                            <input type="hidden" name="ambito" value="<?= Html::encode($ambitoSeleccionado) ?>">
                            <label for="panel-periodo" class="small fw-semibold text-body-secondary mb-2">Periodo analizado</label>
                            <div class="input-group input-group-sm">
                                <?= Html::dropDownList('periodo', $periodoSeleccionado, $periodos, [
                                    'id' => 'panel-periodo',
                                    'class' => 'form-select',
                                    'onchange' => 'this.form.submit()',
                                ]) ?>
                                <button type="submit" class="btn btn-outline-secondary">Aplicar</button>
                            </div>
                        <?= Html::endForm() ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <?php if ($bloqueoTodoMonedas): ?>
        <!-- Regla obligatoria de monedas: bloqueo de suma global "TODO" con divisas incompatibles -->
        <section class="alert alert-warning border-0 shadow-sm rounded-4 p-4 mb-4" role="alert">
            <h2 class="h5 fw-bold mb-2">No es posible calcular la vista global («TODO»)</h2>
            <p class="mb-3">
                Tus ámbitos activos utilizan monedas distintas (<strong><?= Html::encode(implode(', ', $divisasDetectadas)) ?></strong>).
                Para evitar sumar importes de divisas incompatibles sin conversión, el cálculo global queda bloqueado.
                Selecciona un ámbito individual para consultar tus saldos, gráficas y presupuestos en su divisa correspondiente:
            </p>
            <div class="d-flex flex-wrap gap-2">
                <?= Html::a(
                    'Ver ámbito Personal (EUR)',
                    ['/panel/index', 'ambito' => PanelController::AMBITO_PERSONAL, 'periodo' => $periodoSeleccionado],
                    ['class' => 'btn btn-finanzas btn-sm']
                ) ?>
                <?php foreach ($gruposActivos as $grupo): ?>
                    <?php $divGrupo = strtoupper(trim((string) ($grupo->divisa ?: 'EUR'))); ?>
                    <?= Html::a(
                        'Grupo: ' . Html::encode($grupo->nombre) . ' (' . Html::encode($divGrupo) . ')',
                        ['/panel/index', 'ambito' => (string) $grupo->id, 'periodo' => $periodoSeleccionado],
                        ['class' => 'btn btn-outline-secondary btn-sm']
                    ) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>

        <!-- 1. Tarjetas KPI con datos reales de ResumenFinanciero -->
        <section class="row g-3 mb-4 cf-panel-kpis" aria-label="Indicadores principales">
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100 cf-panel-kpi cf-panel-kpi-saldo">
                    <div class="card-body">
                        <span class="cf-panel-kpi-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18v14H3zM3 10h18M16 15h3"/></svg></span>
                        <div class="small text-body-secondary mb-1">Saldo total disponible</div>
                        <div class="fs-4 fw-bold <?= $saldoTotal < 0 ? 'importe-gasto' : 'importe-ingreso' ?>">
                            <?= Html::encode($fmt->asCurrency($saldoTotal, $divisaActual)) ?>
                        </div>
                        <div class="small text-body-secondary mt-1">
                            <?= Html::encode((string) $numCuentasActivas) ?>
                            <?= $numCuentasActivas === 1 ? 'cuenta activa' : 'cuentas activas' ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card h-100 cf-panel-kpi cf-panel-kpi-ingreso">
                    <div class="card-body">
                        <span class="cf-panel-kpi-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M7 7h10v10"/></svg></span>
                        <div class="small text-body-secondary mb-1">Ingresos (<?= Html::encode($etiquetaPeriodo) ?>)</div>
                        <div class="fs-4 fw-bold importe-ingreso">
                            <?= Html::encode($fmt->asCurrency($totalesPeriodo['ingresos'], $divisaActual)) ?>
                        </div>
                        <div class="small text-body-secondary mt-1">
                            <?= Html::encode((string) $totalesPeriodo['movimientos']) ?>
                            <?= $totalesPeriodo['movimientos'] === 1 ? 'movimiento en periodo' : 'movimientos en periodo' ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card h-100 cf-panel-kpi cf-panel-kpi-gasto">
                    <div class="card-body">
                        <span class="cf-panel-kpi-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7l10 10M7 17h10V7"/></svg></span>
                        <div class="small text-body-secondary mb-1">Gastos (<?= Html::encode($etiquetaPeriodo) ?>)</div>
                        <div class="fs-4 fw-bold importe-gasto">
                            <?= Html::encode($fmt->asCurrency($totalesPeriodo['gastos'], $divisaActual)) ?>
                        </div>
                        <div class="small text-body-secondary mt-1">
                            <?= count($gastosCategorias) ?>
                            <?= count($gastosCategorias) === 1 ? 'categoría con gasto' : 'categorías con gasto' ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card h-100 cf-panel-kpi cf-panel-kpi-balance">
                    <div class="card-body">
                        <span class="cf-panel-kpi-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/></svg></span>
                        <div class="small text-body-secondary mb-1">Balance neto (<?= Html::encode($etiquetaPeriodo) ?>)</div>
                        <div class="fs-4 fw-bold <?= $totalesPeriodo['balance'] < 0 ? 'importe-gasto' : 'importe-ingreso' ?>">
                            <?= $totalesPeriodo['balance'] > 0 ? '+' : '' ?><?= Html::encode($fmt->asCurrency($totalesPeriodo['balance'], $divisaActual)) ?>
                        </div>
                        <div class="small text-body-secondary mt-1">
                            <?php if ($tasaAhorro !== null): ?>
                                Tasa de ahorro: <strong><?= Html::encode($fmt->asDecimal($tasaAhorro, 1)) ?> %</strong>
                            <?php else: ?>
                                Sin ingresos registrados en el periodo
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($sinMovimientosHistorico): ?>
            <!-- Estado vacío cuando todavía no existen movimientos en el ámbito -->
            <section class="card border-0 shadow-sm rounded-4 mb-4 cf-panel-empty" aria-labelledby="titulo-vacio">
                <div class="card-body p-4 text-center">
                    <div class="cf-panel-empty-icon mb-3">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3v18h18"/>
                            <path d="m7 14 4-4 3 3 5-6"/>
                        </svg>
                    </div>
                    <h2 id="titulo-vacio" class="h4 fw-bold mb-2">
                        Todavía no tienes movimientos en este ámbito
                    </h2>
                    <p class="text-body-secondary mx-auto mb-4" style="max-width: 540px;">
                        <?php if ($numCuentasActivas === 0): ?>
                            Empieza creando tu primera cuenta o cartera y registra tus ingresos y gastos para ver aquí tus gráficas de flujo de caja y evolución mensual.
                        <?php else: ?>
                            Ya tienes <?= Html::encode((string) $numCuentasActivas) ?>
                            <?= $numCuentasActivas === 1 ? 'cuenta activa' : 'cuentas activas' ?>.
                            Registra tu primer ingreso o gasto para activar las gráficas de evolución mensual y distribución por categorías.
                        <?php endif; ?>
                    </p>
                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <?= Html::a(
                            $numCuentasActivas === 0 ? 'Crear primera cuenta' : 'Crear cuenta',
                            ['/cuenta/create'],
                            ['class' => 'btn px-4 ' . ($numCuentasActivas === 0 ? 'btn-finanzas' : 'btn-outline-secondary')]
                        ) ?>
                        <?= Html::a(
                            'Registrar movimiento',
                            ['/transaccion/create'],
                            ['class' => 'btn px-4 ' . ($numCuentasActivas > 0 ? 'btn-finanzas' : 'btn-outline-secondary')]
                        ) ?>
                    </div>
                </div>
            </section>
        <?php else: ?>

            <!-- 2. Gráficas dinámicas: evolución mensual y gastos por categoría -->
            <section class="row g-3 mb-4 cf-panel-charts" aria-label="Gráficas financieras">
                <!-- Gráfica 1: Evolución mensual de ingresos frente a gastos -->
                <div class="col-xl-7">
                    <div class="card h-100 cf-panel-card">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                <div>
                                    <h2 class="h5 fw-bold mb-1">Evolución mensual</h2>
                                    <p class="small text-body-secondary mb-0">
                                        Comparativa por mes (<?= Html::encode($etiquetaEvolucion) ?>).
                                    </p>
                                </div>
                                <span class="badge bg-body-tertiary text-body border"><?= Html::encode($divisaActual) ?></span>
                            </div>

                            <?php if ($evolucionMensual !== []): ?>
                                <div class="cf-panel-chart-box">
                                    <canvas id="cf-chart-evolucion" aria-label="Gráfica de evolución mensual de ingresos y gastos" role="img"></canvas>
                                </div>

                                <!-- Respaldo visual HTML/CSS si Chart.js no carga (sin conexión a CDN) -->
                                <?php
                                $maxValorMes = 0.0;
                                foreach ($evolucionMensual as $filaMes) {
                                    $maxValorMes = max($maxValorMes, $filaMes['ingresos'], $filaMes['gastos']);
                                }
                                ?>
                                <div id="cf-evolucion-fallback" class="d-none mt-2">
                                    <?php foreach ($evolucionMensual as $filaMes): ?>
                                        <?php
                                        $pctIng = $maxValorMes > 0 ? round(($filaMes['ingresos'] / $maxValorMes) * 100, 1) : 0;
                                        $pctGas = $maxValorMes > 0 ? round(($filaMes['gastos'] / $maxValorMes) * 100, 1) : 0;
                                        ?>
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between small mb-1">
                                                <strong><?= Html::encode($filaMes['etiqueta']) ?></strong>
                                                <span>
                                                    <span class="importe-ingreso">+<?= Html::encode($fmt->asCurrency($filaMes['ingresos'], $divisaActual)) ?></span>
                                                    &middot;
                                                    <span class="importe-gasto">−<?= Html::encode($fmt->asCurrency($filaMes['gastos'], $divisaActual)) ?></span>
                                                </span>
                                            </div>
                                            <div class="progress mb-1" style="height: 8px;">
                                                <div class="progress-bar bg-success" style="width: <?= $pctIng ?>%"></div>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-danger" style="width: <?= $pctGas ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 my-auto">
                                    <p class="text-body-secondary mb-3">
                                        No hay movimientos en el rango seleccionado (<?= Html::encode($etiquetaEvolucion) ?>).
                                    </p>
                                    <?= Html::a(
                                        'Ver todo el histórico',
                                        ['/panel/index', 'ambito' => $ambitoSeleccionado, 'periodo' => PanelController::PERIODO_HISTORICO],
                                        ['class' => 'btn btn-sm btn-outline-secondary']
                                    ) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Gráfica 2: Distribución de gastos por categoría -->
                <div class="col-xl-5">
                    <div class="card h-100 cf-panel-card">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="mb-3">
                                <h2 class="h5 fw-bold mb-1">Gastos por categoría</h2>
                                <p class="small text-body-secondary mb-0">
                                    Desglose porcentual del gasto en <?= Html::encode($etiquetaPeriodo) ?>.
                                </p>
                            </div>

                            <?php if ($gastosCategorias !== []): ?>
                                <div class="cf-panel-doughnut-box mb-3">
                                    <canvas id="cf-chart-categorias" aria-label="Gráfica circular de distribución de gastos por categoría" role="img"></canvas>
                                    <div class="cf-panel-doughnut-total" aria-hidden="true">
                                        <span>Gasto total</span>
                                        <strong><?= Html::encode($fmt->asCurrency($totalesPeriodo['gastos'], $divisaActual)) ?></strong>
                                    </div>
                                </div>

                                <!-- Detalle accesible con barras proporcionales (sirve también como respaldo sin CDN) -->
                                <div class="d-flex flex-column gap-2 mt-auto">
                                    <?php foreach ($gastosCategorias as $cat): ?>
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                                <span class="d-inline-flex align-items-center gap-2 text-truncate me-2">
                                                    <span class="cf-cat-dot" style="background-color: <?= Html::encode($cat['color']) ?>;"></span>
                                                    <span class="fw-medium text-truncate"><?= Html::encode($cat['nombre']) ?></span>
                                                </span>
                                                <span class="text-nowrap">
                                                    <strong><?= Html::encode($fmt->asCurrency($cat['total'], $divisaActual)) ?></strong>
                                                    <span class="text-body-secondary">(<?= Html::encode($fmt->asDecimal($cat['porcentaje'], 1)) ?> %)</span>
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar"
                                                     role="progressbar"
                                                     style="width: <?= min(100, $cat['porcentaje']) ?>%; background-color: <?= Html::encode($cat['color']) ?>;"
                                                     aria-valuenow="<?= $cat['porcentaje'] ?>"
                                                     aria-valuemin="0"
                                                     aria-valuemax="100"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 my-auto">
                                    <p class="text-body-secondary mb-3">
                                        No hay gastos registrados en <?= Html::encode($etiquetaPeriodo) ?>.
                                    </p>
                                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                                        <?= Html::a('Registrar movimiento', ['/transaccion/create'], ['class' => 'btn btn-sm btn-finanzas']) ?>
                                        <?php if ($periodoSeleccionado !== PanelController::PERIODO_HISTORICO): ?>
                                            <?= Html::a(
                                                'Todo el histórico',
                                                ['/panel/index', 'ambito' => $ambitoSeleccionado, 'periodo' => PanelController::PERIODO_HISTORICO],
                                                ['class' => 'btn btn-sm btn-outline-secondary']
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

        <?php endif; ?>

        <!-- 3. Seguimiento de presupuestos vigentes (umbrales 80 % y 100 %) -->
        <section class="mb-4 cf-panel-budgets" aria-labelledby="titulo-presupuestos">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                <div>
                    <h2 id="titulo-presupuestos" class="h4 fw-bold mb-1">Control de presupuestos vigentes</h2>
                    <p class="small text-body-secondary mb-0">
                        Consulta el consumo de cada presupuesto y sus umbrales de aviso.
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <?= Html::a('Nuevo presupuesto', ['/presupuesto/create'], ['class' => 'btn btn-sm btn-finanzas']) ?>
                    <?= Html::a('Ver todos', ['/presupuesto/index'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                </div>
            </div>

            <?php if ($presupuestos !== []): ?>
                <div class="row g-3">
                    <?php foreach ($presupuestos as $presupuesto): ?>
                        <?php
                        $gastado = $presupuesto->getGastado();
                        $limite = (float) $presupuesto->importe_limite;
                        $pctExacto = $presupuesto->getPorcentajeExacto();
                        $pctAncho = min(100.0, max(0.0, $pctExacto));
                        $umbralAviso = max(1, min(100, (int) ($presupuesto->porcentaje_aviso ?: 80)));
                        $estado = $presupuesto->getEstadoConsumo();

                        $umbralTexto = $umbralAviso;
                        // También destacar visualmente si alcanza el umbral estándar del 80 % aunque el aviso sea superior.
                        if ($estado === 'ok' && $pctExacto >= 80.0) {
                            $estado = 'aviso';
                            $umbralTexto = 80;
                        }

                        $divisaPresupuesto = ($presupuesto->grupo && !empty($presupuesto->grupo->divisa))
                            ? strtoupper((string) $presupuesto->grupo->divisa)
                            : $divisaActual;

                        $claseContenedorBarra = [
                            'ok' => '',
                            'aviso' => 'progreso-aviso',
                            'superado' => 'progreso-superado',
                        ][$estado];

                        $claseBarra = [
                            'ok' => 'bg-success',
                            'aviso' => 'bg-warning',
                            'superado' => 'bg-danger',
                        ][$estado];

                        $claseBadge = [
                            'ok' => 'text-bg-success',
                            'aviso' => 'text-bg-warning',
                            'superado' => 'text-bg-danger',
                        ][$estado];

                        $textoBadge = [
                            'ok' => 'En rango',
                            'aviso' => 'Aviso (≥ ' . $umbralTexto . ' %)',
                            'superado' => 'Límite superado (≥ 100 %)',
                        ][$estado];

                        [$rangoDesde, $rangoHasta] = $presupuesto->getRangoPeriodo();
                        $etiquetaClasePeriodo = $clasesPeriodo[$presupuesto->clase_periodo_id] ?? $presupuesto->clase_periodo_id;
                        ?>
                        <div class="col-md-6">
                            <div class="card h-100 cf-panel-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <h3 class="h6 fw-bold mb-1">
                                                <?= Html::a(
                                                    Html::encode($presupuesto->categoria ? $presupuesto->categoria->nombre : 'Categoría #' . $presupuesto->categoria_id),
                                                    ['/presupuesto/view', 'id' => $presupuesto->id],
                                                    ['class' => 'text-reset text-decoration-none']
                                                ) ?>
                                            </h3>
                                            <div class="small text-body-secondary">
                                                <?= Html::encode($etiquetaClasePeriodo) ?>
                                                &middot;
                                                <?= Html::encode($fmt->asDate($rangoDesde, 'php:d/m/Y')) ?> – <?= Html::encode($fmt->asDate($rangoHasta, 'php:d/m/Y')) ?>
                                                <?php if ($ambitoSeleccionado === ResumenFinanciero::TODO): ?>
                                                    &middot;
                                                    <?= Html::encode($presupuesto->grupo ? 'Grupo: ' . $presupuesto->grupo->nombre : 'Personal') ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <span class="badge <?= $claseBadge ?> text-wrap">
                                            <?= Html::encode($textoBadge) ?>
                                        </span>
                                    </div>

                                    <div class="progress cf-budget-track <?= $claseContenedorBarra ?> mb-2"
                                         role="progressbar"
                                         aria-label="Consumo de presupuesto"
                                         aria-valuenow="<?= round($pctAncho, 1) ?>"
                                         aria-valuemin="0"
                                         aria-valuemax="100">
                                        <div class="progress-bar <?= $claseBarra ?>" style="width: <?= round($pctAncho, 1) ?>%;"></div>
                                        <?php if ($umbralAviso < 100): ?>
                                            <span class="cf-budget-marker"
                                                  style="left: <?= $umbralAviso ?>%;"
                                                  title="Umbral de aviso: <?= $umbralAviso ?> %"></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center small flex-wrap gap-1">
                                        <span>
                                            <strong><?= Html::encode($fmt->asCurrency($gastado, $divisaPresupuesto)) ?></strong>
                                            de <?= Html::encode($fmt->asCurrency($limite, $divisaPresupuesto)) ?>
                                        </span>
                                        <span class="fw-semibold <?= $estado === 'superado' ? 'importe-gasto' : ($estado === 'aviso' ? 'text-warning-emphasis' : 'text-body-secondary') ?>">
                                            <?= Html::encode($fmt->asDecimal($pctExacto, 1)) ?> %
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            <h3 class="h6 fw-bold mb-1">Sin presupuestos vigentes en este ámbito</h3>
                            <p class="small text-body-secondary mb-0">
                                Crea un presupuesto por categoría para supervisar tu consumo y recibir alertas al alcanzar el 80 % o el 100 %.
                            </p>
                        </div>
                        <?= Html::a('Crear presupuesto', ['/presupuesto/create'], ['class' => 'btn btn-sm btn-finanzas']) ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

    <?php endif; ?>

</div>

<?php if ($necesitaChartJs): ?>
    <?php
    $payloadGraficas = Json::htmlEncode([
        'divisa' => $divisaActual,
        'evolucion' => [
            'labels' => array_column($evolucionMensual, 'etiqueta'),
            'ingresos' => array_column($evolucionMensual, 'ingresos'),
            'gastos' => array_column($evolucionMensual, 'gastos'),
        ],
        'categorias' => [
            'labels' => array_column($gastosCategorias, 'nombre'),
            'totales' => array_column($gastosCategorias, 'total'),
            'colores' => array_column($gastosCategorias, 'color'),
        ],
    ]);

    $js = <<<JS
(() => {
    const datos = {$payloadGraficas};

    const activarFallback = () => {
        const fb = document.getElementById('cf-evolucion-fallback');
        const canvasEvo = document.getElementById('cf-chart-evolucion');
        if (fb && canvasEvo) {
            canvasEvo.parentElement.classList.add('d-none');
            fb.classList.remove('d-none');
        }
        const canvasCat = document.getElementById('cf-chart-categorias');
        if (canvasCat) {
            canvasCat.parentElement.classList.add('d-none');
        }
    };

    if (typeof window.Chart === 'undefined') {
        activarFallback();
        return;
    }

    const formatearImporte = (valor) => {
        try {
            return new Intl.NumberFormat('es-ES', {
                style: 'currency',
                currency: datos.divisa || 'EUR',
                maximumFractionDigits: 2
            }).format(Number(valor) || 0);
        } catch (e) {
            return (Number(valor) || 0).toFixed(2) + ' ' + (datos.divisa || 'EUR');
        }
    };

    const coloresTema = () => {
        const oscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            texto: oscuro ? '#dee2e6' : '#495057',
            rejilla: oscuro ? 'rgba(255, 255, 255, 0.10)' : 'rgba(0, 0, 0, 0.08)',
            bordeDona: oscuro ? '#1c2925' : '#ffffff',
            ingresos: oscuro ? '#75bda5' : '#1f6f5c',
            gastos: oscuro ? '#df9b9b' : '#c98d8d'
        };
    };

    const instancias = [];

    const crearGraficas = () => {
        while (instancias.length) {
            instancias.pop().destroy();
        }
        const tema = coloresTema();

        const canvasEvo = document.getElementById('cf-chart-evolucion');
        if (canvasEvo && datos.evolucion.labels.length > 0) {
            instancias.push(new Chart(canvasEvo, {
                type: 'bar',
                data: {
                    labels: datos.evolucion.labels,
                    datasets: [
                        {
                            label: 'Ingresos',
                            data: datos.evolucion.ingresos,
                            backgroundColor: tema.ingresos,
                            borderRadius: 6,
                            maxBarThickness: 36
                        },
                        {
                            label: 'Gastos',
                            data: datos.evolucion.gastos,
                            backgroundColor: tema.gastos,
                            borderRadius: 6,
                            maxBarThickness: 36
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: tema.texto, usePointStyle: true }
                        },
                        tooltip: {
                            backgroundColor: '#172b25',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: (ctx) => ctx.dataset.label + ': ' + formatearImporte(ctx.parsed.y)
                            }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: tema.texto },
                            grid: { display: false }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: tema.texto,
                                callback: (v) => formatearImporte(v)
                            },
                            grid: { color: tema.rejilla }
                        }
                    }
                }
            }));
        }

        const canvasCat = document.getElementById('cf-chart-categorias');
        if (canvasCat && datos.categorias.labels.length > 0) {
            instancias.push(new Chart(canvasCat, {
                type: 'doughnut',
                data: {
                    labels: datos.categorias.labels,
                    datasets: [
                        {
                            data: datos.categorias.totales,
                            backgroundColor: datos.categorias.colores,
                            borderColor: tema.bordeDona,
                            borderWidth: 2
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#172b25',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: (ctx) => ctx.label + ': ' + formatearImporte(ctx.parsed)
                            }
                        }
                    }
                }
            }));
        }
    };

    crearGraficas();

    // Sincronizar colores al cambiar entre modo claro y oscuro.
    new MutationObserver((mutaciones) => {
        if (mutaciones.some((m) => m.attributeName === 'data-bs-theme')) {
            crearGraficas();
        }
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme'] });
})();
JS;
    $this->registerJs($js, View::POS_READY);
    ?>
<?php endif; ?>
