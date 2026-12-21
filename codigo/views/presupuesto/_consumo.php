<?php

use yii\helpers\Html;

/**
 * Barra de consumo de un presupuesto (se usa en el listado y en la ficha).
 * @var app\models\Presupuesto $model
 * @var bool $grande true en la ficha: barra más alta y texto más grande
 */

$grande = $grande ?? false;
$f = Yii::$app->formatter;
$gastado = $model->getGastado();
$pct = min($model->getPorcentajeConsumido(), 100);
$pctTexto = $f->asDecimal($model->getPorcentajeExacto(), 1);
$estado = $model->getEstadoConsumo();
$color = ['ok' => 'bg-success', 'aviso' => 'bg-warning', 'superado' => 'bg-danger'][$estado];
if (!$model->estaVigente()) {
    // Inactivo o fuera de fechas: se muestra el último (o primer) periodo, en gris.
    $color = 'bg-secondary';
}
?>
<div style="min-width:170px">
    <div class="progress" role="progressbar" aria-label="Consumo del presupuesto"
         aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" style="height:<?= $grande ? '14px' : '8px' ?>">
        <div class="progress-bar <?= $color ?>" style="width: <?= $pct ?>%"></div>
    </div>
    <div class="d-flex justify-content-between gap-2 mt-1 <?= $grande ? '' : 'small' ?>">
        <span><?= Html::encode($f->asCurrency($gastado, $model->grupo->divisa ?? 'EUR')) ?>
            <span class="text-body-secondary">de <?= Html::encode($f->asCurrency($model->importe_limite, $model->grupo->divisa ?? 'EUR')) ?></span></span>
        <span class="fw-semibold"><?= $pctTexto ?> %</span>
    </div>
</div>
