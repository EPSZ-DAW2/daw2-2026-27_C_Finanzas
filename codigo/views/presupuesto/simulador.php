<?php

use app\models\SimuladorForm;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\SimuladorForm $model */
/** @var bool $calculado true si el formulario se ha enviado y es correcto */

$this->title = 'Simulador de presupuesto';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="presupuesto-simulador">

    <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="text-body-secondary mb-4">
        Pon tus ingresos de un mes y qué porcentaje quieres dedicar a cada cosa.
        Lo que no repartas es tu ahorro. No hace falta registrarse y no se guarda ningún dato.
    </p>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <?php $form = ActiveForm::begin([
                        'id' => 'form-simulador',
                        'method' => 'get',
                        'action' => ['presupuesto/simulador'],
                    ]); ?>

                    <?= $form->field($model, 'ingresos', ['template' => "{label}\n<div class=\"input-group\">{input}<span class=\"input-group-text\">€</span></div>\n{hint}\n{error}"])
                        ->input('number', ['step' => '0.01', 'min' => 1, 'placeholder' => 'Ejemplo: 1500']) ?>

                    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mt-4 mb-3">Reparto de los ingresos</h2>
                    <div class="row g-2">
                        <?php foreach (SimuladorForm::categorias() as $attr => $datos): ?>
                            <div class="col-sm-6">
                                <?= $form->field($model, $attr, ['template' => "{label}\n<div class=\"input-group\">{input}<span class=\"input-group-text\">%</span></div>\n{hint}\n{error}"])
                                    ->input('number', ['step' => '0.01', 'min' => 0, 'max' => 100, 'class' => 'form-control pct-simulador'])
                                    ->label($datos[0]) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between bg-body-tertiary rounded px-3 py-2 mb-3 small">
                        <span>Total repartido: <strong id="sim-total">—</strong></span>
                        <span>Ahorro: <strong id="sim-ahorro">—</strong></span>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <?= Html::submitButton('Calcular', ['class' => 'btn btn-finanzas']) ?>
                        <?= Html::a('Empezar de nuevo', ['presupuesto/simulador'], ['class' => 'btn btn-outline-secondary']) ?>
                    </div>

                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <?php if (!$calculado): ?>
                <div class="card border-0 bg-body-tertiary"><div class="card-body">
                    Rellena el formulario y pulsa <strong>Calcular</strong> para ver tu reparto y las recomendaciones.
                    <br><small>Consejo: una regla muy usada es la <strong>50/30/20</strong>: como máximo un 50 % para
                    necesidades, un 30 % para gastos personales y al menos un 20 % para ahorrar.</small>
                </div></div>
            <?php else: ?>

                <div class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Tu reparto mensual</h2>
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Categoría</th><th class="text-end">%</th><th class="text-end">€ al mes</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($model->getReparto() as $fila): ?>
                            <tr<?= $fila['nombre'] === 'Ahorro' ? ' class="fw-bold"' : '' ?>>
                                <td><?= Html::encode($fila['nombre']) ?></td>
                                <td class="text-end"><?= SimuladorForm::formatearPct($fila['pct']) ?> %</td>
                                <td class="text-end"><?= SimuladorForm::formatearEuros($fila['importe']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><th>Ingresos</th><th class="text-end">100 %</th>
                            <th class="text-end"><?= SimuladorForm::formatearEuros((float)$model->ingresos) ?></th></tr>
                    </tfoot>
                </table>
                </div></div>

                <div class="card border-0 shadow-sm mb-3"><div class="card-body">
                <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Comparación con la regla 50/30/20</h2>
                <?php foreach ($model->getComparacionRegla() as $c): ?>
                    <?php
                    $ancho = min(100, max(0, $c['actual']));
                    $color = $c['ok'] ? 'bg-success' : 'bg-warning';
                    $objetivo = ($c['tipo'] === 'max' ? 'máximo ' : 'mínimo ') . $c['limite'] . ' %';
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span><?= Html::encode($c['nombre']) ?></span>
                            <small><?= SimuladorForm::formatearPct($c['actual']) ?> % (<?= $objetivo ?>)
                                <?= $c['ok'] ? '✔' : '✘' ?></small>
                        </div>
                        <div class="progress" role="progressbar" aria-valuenow="<?= $ancho ?>" aria-valuemin="0" aria-valuemax="100" style="height:10px">
                            <div class="progress-bar <?= $color ?>" style="width: <?= $ancho ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>

                </div></div>

                <h2 class="h6 text-uppercase text-body-secondary fw-semibold mt-4 mb-3">Recomendaciones</h2>
                <?php foreach ($model->getRecomendaciones() as $rec): ?>
                    <div class="alert alert-<?= $rec['tipo'] ?> py-2"><?= Html::encode($rec['texto']) ?></div>
                <?php endforeach; ?>

                <?php if (Yii::$app->user->isGuest): ?>
                    <p class="mt-3">
                        ¿Quieres controlar tus gastos reales y recibir avisos cuando te acerques al límite?
                        <?= Html::a('Crea una cuenta gratis', ['/usuario/registro']) ?>.
                    </p>
                <?php else: ?>
                    <p class="mt-3">
                        Puedes convertir este reparto en presupuestos reales desde
                        <?= Html::a('Mis presupuestos', ['/presupuesto/index']) ?>.
                    </p>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>
<?php
// Total y ahorro "al instante" mientras se escriben los porcentajes (el cálculo bueno se hace en el servidor).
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
