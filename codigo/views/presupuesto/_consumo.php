<?php

use yii\helpers\Html;

/** @var app\models\Presupuesto $model */

$gastado = $model->getGastado();
$pct = $model->getPorcentajeConsumido();
$pctTexto = Yii::$app->formatter->asDecimal($model->getPorcentajeExacto(), 1);
$estado = $model->getEstadoConsumo();
$color = ['ok' => 'bg-success', 'aviso' => 'bg-warning', 'superado' => 'bg-danger'][$estado];
$texto = ['ok' => '', 'aviso' => ' · cerca del límite', 'superado' => ' · límite superado'][$estado];
if (!$model->estaVigente()) {
    // Inactivo o fuera de fechas: se muestra el último (o primer) periodo, en gris.
    $color = 'bg-secondary';
    $texto = ' · no vigente';
}
?>
<div style="min-width:180px">
    <div class="progress" role="progressbar" aria-valuenow="<?= min($pct, 100) ?>" aria-valuemin="0" aria-valuemax="100" style="height:10px">
        <div class="progress-bar <?= $color ?>" style="width: <?= min($pct, 100) ?>%"></div>
    </div>
    <small><?= Html::encode(Yii::$app->formatter->asDecimal($gastado, 2)) ?> € de
        <?= Html::encode(Yii::$app->formatter->asDecimal($model->importe_limite, 2)) ?> € (<?= $pctTexto ?> %<?= $texto ?>)</small>
</div>
