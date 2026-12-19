<?php

use app\models\C4Acceso;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Vencimiento $model */

$this->title = $model->concepto;
$this->params['breadcrumbs'][] = ['label' => 'Vencimientos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$uid = Yii::$app->user->id;
$pendiente = !$model->pagado && !$model->transaccion_id;
$puedeGestionar = $pendiente && C4Acceso::permite($model, $uid, ['G']);
$puedePagar = $pendiente && C4Acceso::permite($model, $uid, ['C', 'G']);
$ambito = $model->grupo_id === null ? 'Personal' : ($model->grupo->nombre ?? 'Grupo #' . $model->grupo_id);
$divisa = $model->grupo->divisa ?? 'EUR';
$fmt = Yii::$app->formatter;
$atrasado = $pendiente && $model->fecha_vencimiento < date('Y-m-d');
$estado = $model->pagado ? 'Pagado' : ($atrasado ? 'Atrasado' : 'Pendiente');
$claseEstado = $model->pagado ? 'text-bg-success' : ($atrasado ? 'text-bg-danger' : 'text-bg-warning');
?>
<div class="vencimiento-view">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="badge <?= $claseEstado ?>"><?= Html::encode($estado) ?></span>
            </div>
            <p class="text-body-secondary mb-0"><?= Html::encode($ambito) ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php if ($puedeGestionar): ?>
                <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
                <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-outline-danger',
                    'data' => ['method' => 'post', 'confirm' => '¿Eliminar este vencimiento?'],
                ]) ?>
            <?php endif; ?>
            <?php if ($puedePagar): ?>
                <?= Html::a('Registrar pago', ['pagar', 'id' => $model->id], ['class' => 'btn btn-finanzas']) ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Información de pago agrupada en tarjetas responsivas. -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-body-secondary mb-1"><?= $model->pagado ? 'Importe pagado' : 'Importe previsto' ?></div>
                <div class="fs-4 fw-bold"><?= Html::encode($model->importe === null ? 'Por determinar' : $fmt->asCurrency($model->importe, $divisa)) ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-body-secondary mb-1">Fecha de vencimiento</div>
                <div class="fs-4 fw-bold"><?= Html::encode($fmt->asDate($model->fecha_vencimiento, 'php:d/m/Y')) ?></div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm"><div class="card-body">
                <div class="small text-body-secondary mb-1">Aviso previo</div>
                <div class="fs-4 fw-bold"><?= Html::encode((string) $model->dias_aviso) ?> días</div>
                <div class="small text-body-secondary"><?= Html::encode($model->clasePeriodicidadNombre) ?></div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <section class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Datos del vencimiento</h2>
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table align-middle mb-0'],
                        'attributes' => [
                            ['label' => 'Ámbito', 'value' => $ambito],
                            ['label' => 'Cuenta', 'value' => $model->cuenta->nombre ?? 'Sin cuenta prevista'],
                            ['label' => 'Categoría', 'value' => $model->categoria->nombre ?? 'Sin categoría prevista'],
                            ['label' => 'Periodicidad', 'value' => $model->clasePeriodicidadNombre],
                        ],
                    ]) ?>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <section class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Registro de pago</h2>
                    <?php if ($model->pagado): ?>
                        <p class="mb-2"><strong>Fecha de pago:</strong> <?= Html::encode($model->fecha_pago ? $fmt->asDate($model->fecha_pago, 'php:d/m/Y') : 'No disponible') ?></p>
                        <?php if ($model->transaccion_id): ?>
                            <?= Html::a('Ver movimiento asociado #' . $model->transaccion_id, ['/transaccion/view', 'id' => $model->transaccion_id], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-body-secondary mb-0">Todavía no se ha registrado el pago.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>
