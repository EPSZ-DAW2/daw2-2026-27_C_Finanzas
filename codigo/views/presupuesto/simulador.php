<?php

use app\models\SimuladorForm;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\SimuladorForm $model */
/** @var bool $calculado */
$this->title = 'Simulador de presupuesto';
$this->params['breadcrumbs'][] = $this->title;

// Iconos decorativos locales: no requieren librerías adicionales.
$iconos = [
    'calculadora' => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 6h8M8 11h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2"/>',
    'ajustes' => '<path d="M3 6h18M3 12h18M3 18h18"/><circle cx="8" cy="6" r="2" fill="currentColor"/><circle cx="16" cy="12" r="2" fill="currentColor"/><circle cx="10" cy="18" r="2" fill="currentColor"/>',
    'vivienda' => '<path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-8h6v8"/>',
    'alimentacion' => '<path d="M4 3v6a3 3 0 0 0 6 0V3M7 3v18M20 3c-4 3-5 7-5 10h5m0-10v18"/>',
    'transporte' => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M7 18v3m10-3v3M7 15h1m8 0h1"/>',
    'ocio' => '<path d="M7 7h10c3 0 5 5 5 9s-3 4-6 0H8c-3 4-6 4-6 0s2-9 5-9ZM6 11v4m-2-2h4m8-1h1m2 2h1"/>',
    'otros' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
    'grafico' => '<path d="M12 3v9h9A9 9 0 1 1 12 3Z M15 2v7h7a8 8 0 0 0-7-7Z"/>',
    'ahorro' => '<path d="M3 12h2a8 8 0 0 1 8-7h4l3-2v5l2 3v5h-3l-2 4h-3v-3H9v3H6l-2-5H2v-3Z M15 9h1"/>',
    'consejo' => '<path d="M9 18h6m-5 3h4M8 15a7 7 0 1 1 8 0l-1 3H9Z"/>',
    'reiniciar' => '<path d="M3 12a9 9 0 1 1 3 7M3 4v8h8"/>',
];
$icono = static function ($nombre) use ($iconos): string {
    return '<svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . ($iconos[$nombre] ?? $iconos['otros']) . '</svg>';
};
$euros = static function ($valor): string { return SimuladorForm::formatearEuros($valor); };
$pct = static function ($valor): string { return SimuladorForm::formatearPct($valor) . ' %'; };
// Solo se consultan resultados cuando el servidor ha validado el formulario.
if ($calculado) {
    $reparto = $model->getReparto();
    $gastos = $model->getPorcentajeGastos();
    $ahorro = $model->getPorcentajeAhorro();
    $colores = ['#155e50', '#438e79', '#d2a53c', '#d68a4a', '#b65d72', '#83c99c'];
    $segmentos = [];
    $inicio = 0.0;
    foreach ($reparto as $i => $fila) {
        $fin = min(100, $inicio + max(0, (float)$fila['pct']));
        $segmentos[] = $colores[$i % count($colores)] . ' ' . number_format($inicio, 6, '.', '') . '% ' . number_format($fin, 6, '.', '') . '%';
        $inicio = $fin;
    }
    $gradiente = 'conic-gradient(' . implode(', ', $segmentos) . ')';
}
?>
<div class="presupuesto-simulador cf-sim">
    <header class="cf-sim-heading">
        <span class="cf-sim-icon cf-sim-icon-lg"><?= $icono('calculadora') ?></span>
        <div><h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
        <p class="mb-0 cf-sim-muted">Pon tus ingresos de un mes y qué porcentaje quieres dedicar a cada cosa. Lo que no repartas es tu ahorro. No hace falta registrarse y no se guarda ningún dato en la base de datos.</p></div>
    </header>
    <div class="cf-sim-layout">
        <div class="cf-sim-left">
            <section class="cf-sim-card" aria-labelledby="sim-form-title">
                <div class="cf-sim-section-head"><span class="cf-sim-icon"><?= $icono('ajustes') ?></span><div><h2 id="sim-form-title">Parámetros del presupuesto</h2><p>Introduce tus ingresos y define el reparto por categorías.</p></div></div>
                <?php $form = ActiveForm::begin(['id' => 'form-simulador', 'method' => 'get', 'action' => ['presupuesto/simulador']]); ?>
                <?= $form->field($model, 'ingresos', ['template' => "{label}\n<div class=\"input-group\">{input}<span class=\"input-group-text\">€</span></div>\n{hint}\n{error}"])->input('number', ['step' => '0.01', 'min' => 1, 'placeholder' => 'Ejemplo: 1500']) ?>
                <h3 class="cf-sim-band">Reparto de los ingresos</h3>
                <?php foreach (SimuladorForm::categorias() as $attr => $datos): ?>
                    <div class="cf-sim-category">
                        <span class="cf-sim-icon"><?= $icono($attr) ?></span>
                        <?= $form->field($model, $attr, ['template' => "<div class=\"cf-sim-field-line\">{label}<div class=\"input-group\">{input}<span class=\"input-group-text\">%</span></div></div>\n{hint}\n{error}"])->input('number', ['step' => '0.01', 'min' => 0, 'max' => 100, 'class' => 'form-control pct-simulador'])->label($datos[0]) ?>
                    </div>
                <?php endforeach; ?>
                <div class="cf-sim-live" aria-live="polite" aria-atomic="true"><span>Total repartido: <strong id="sim-total">—</strong></span><span><?= $icono('ahorro') ?> Ahorro: <strong id="sim-ahorro">—</strong></span></div>
                <div class="cf-sim-actions">
                    <?= Html::submitButton($icono('calculadora') . ' Calcular', ['class' => 'btn btn-finanzas']) ?>
                    <?= Html::a($icono('reiniciar') . ' Empezar de nuevo', ['presupuesto/simulador'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </section>
            <?php if ($calculado): ?>
                <section class="cf-sim-card">
                    <div class="cf-sim-section-head"><span class="cf-sim-icon"><?= $icono('consejo') ?></span><div><h2>Recomendaciones</h2><p>Orientaciones según tu reparto.</p></div></div>
                    <?php foreach ($model->getRecomendaciones() as $rec): ?>
                        <div class="alert alert-<?= Html::encode($rec['tipo']) ?> cf-sim-recommendation"><?= Html::encode($rec['texto']) ?></div>
                    <?php endforeach; ?>
                    <p class="cf-sim-next mb-0">
                        <?php if (Yii::$app->user->isGuest): ?>
                            ¿Quieres controlar tus gastos reales y recibir avisos cuando te acerques al límite? <?= Html::a('Crea una cuenta gratis', ['/usuario/registro']) ?>.
                        <?php else: ?>
                            Puedes convertir este reparto en presupuestos reales desde <?= Html::a('Mis presupuestos', ['/presupuesto/index']) ?>.
                        <?php endif; ?>
                    </p>
                </section>
            <?php endif; ?>
        </div>
        <div class="cf-sim-results">
            <?php if (!$calculado): ?>
                <section class="cf-sim-card cf-sim-empty">
                    <span class="cf-sim-icon cf-sim-icon-lg"><?= $icono('grafico') ?></span>
                    <h2>Prepara tu presupuesto</h2>
                    <p class="cf-sim-muted">Rellena el formulario y pulsa <strong>Calcular</strong> para ver tu reparto y las recomendaciones.</p>
                </section>
                <section class="cf-sim-card">
                    <div class="cf-sim-section-head"><span class="cf-sim-icon"><?= $icono('consejo') ?></span><div><h2>Conoce la regla 50/30/20</h2><p>Una referencia para organizar tus ingresos.</p></div></div>
                    <div class="cf-sim-rule-strip" aria-hidden="true"><span>50%</span><span>30%</span><span>20%</span></div>
                    <div class="cf-sim-rule-legend"><div><strong>50 %</strong><span>Necesidades · máximo</span></div><div><strong>30 %</strong><span>Gastos personales · máximo</span></div><div><strong>20 %</strong><span>Ahorro · mínimo</span></div></div>
                </section>
            <?php else: ?>
                <section class="cf-sim-card">
                    <div class="cf-sim-section-head"><span class="cf-sim-icon"><?= $icono('ahorro') ?></span><div><h2>Resumen del presupuesto mensual</h2><p>Resultados del último cálculo.</p></div></div>
                    <div class="cf-sim-kpis">
                        <div><span>Ingresos</span><strong><?= $euros((float)$model->ingresos) ?></strong></div>
                        <div><span>Gastos · <?= $pct($gastos) ?></span><strong><?= $euros($model->importe($gastos)) ?></strong></div>
                        <div class="cf-sim-kpi-saving"><span>Ahorro · <?= $pct($ahorro) ?></span><strong><?= $euros($model->importe($ahorro)) ?></strong></div>
                    </div>
                </section>
                <section class="cf-sim-card">
                    <div class="cf-sim-section-head"><span class="cf-sim-icon"><?= $icono('grafico') ?></span><div><h2>Tu reparto mensual</h2><p>Distribución de tus ingresos por categoría.</p></div></div>
                    <div class="cf-sim-distribution">
                        <div class="cf-sim-donut" aria-hidden="true" style="background: <?= Html::encode($gradiente) ?>"><div><strong><?= $pct($ahorro) ?></strong><span>Ahorro</span></div></div>
                        <div class="table-responsive"><table class="table table-sm align-middle mb-0 cf-sim-table">
                            <thead><tr><th scope="col">Categoría</th><th scope="col" class="text-end">%</th><th scope="col" class="text-end">€ al mes</th></tr></thead>
                            <tbody><?php foreach ($reparto as $i => $fila): ?>
                                <tr<?= $fila['nombre'] === 'Ahorro' ? ' class="fw-bold"' : '' ?>><th scope="row"><span class="cf-sim-dot" aria-hidden="true" style="background-color: <?= $colores[$i % count($colores)] ?>"></span><?= Html::encode($fila['nombre']) ?></th><td class="text-end"><?= $pct($fila['pct']) ?></td><td class="text-end"><?= $euros($fila['importe']) ?></td></tr>
                            <?php endforeach; ?></tbody>
                            <tfoot><tr><th scope="row">Ingresos</th><th class="text-end">100 %</th><th class="text-end"><?= $euros((float)$model->ingresos) ?></th></tr></tfoot>
                        </table></div>
                    </div>
                </section>
                <section class="cf-sim-card">
                    <div class="cf-sim-section-head"><span class="cf-sim-icon"><?= $icono('ajustes') ?></span><div><h2>Comparación con la regla 50/30/20</h2><p>Comprueba tu reparto frente a los límites recomendados.</p></div></div>
                    <?php foreach ($model->getComparacionRegla() as $c): ?>
                        <?php $ancho = min(100, max(0, $c['actual'])); $color = $c['ok'] ? 'bg-success' : 'bg-warning'; $objetivo = ($c['tipo'] === 'max' ? 'máximo ' : 'mínimo ') . $c['limite'] . ' %'; ?>
                        <div class="cf-sim-comparison"><div class="cf-sim-comparison-label"><strong><?= Html::encode($c['nombre']) ?></strong><span><?= $pct($c['actual']) ?></span></div>
                            <div class="progress" role="progressbar" aria-label="<?= Html::encode($c['nombre']) ?>" aria-valuenow="<?= $ancho ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar <?= $color ?>" style="width: <?= $ancho ?>%"></div></div>
                            <div class="cf-sim-comparison-label cf-sim-muted"><small><?= Html::encode($objetivo) ?></small><small><?= $c['ok'] ? '✔ Cumple' : '✘ Fuera del objetivo' ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
// JavaScript original: el cálculo definitivo sigue realizándose en el servidor.
$js = <<<JS
function actualizarSimulador() {
    var total = 0;
    $('.pct-simulador').each(function () {
        var v = parseFloat($(this).val());
        if (!isNaN(v)) { total += v; }
    });
    total = Math.round(total * 100) / 100;
    var ahorro = Math.round((100 - total) * 100) / 100;
    $('#sim-total').text(total.toLocaleString('es-ES') + ' %').toggleClass('text-danger', total > 100);
    $('#sim-ahorro').text(ahorro.toLocaleString('es-ES') + ' %').toggleClass('text-danger', ahorro < 0);
}
$('.pct-simulador').on('input', actualizarSimulador);
actualizarSimulador();
JS;
$this->registerJs($js);
