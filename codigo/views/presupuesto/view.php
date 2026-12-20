<?php

use app\models\Presupuesto;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var bool $puedeEditar */

$nombre = $model->categoria ? $model->categoria->nombre : ('#' . $model->id);
$this->title = $nombre;
$this->params['breadcrumbs'][] = ['label' => 'Presupuestos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $nombre;

$f = Yii::$app->formatter;
// Moneda del grupo (o euros si es personal), igual que en la barra de consumo.
$divisa = $model->grupo->divisa ?? 'EUR';
list($desde, $hasta) = $model->getRangoPeriodo();
$gastado = $model->getGastado();
$disponible = (float)$model->importe_limite - $gastado;
$vigente = $model->estaVigente();
$estado = $model->getEstadoConsumo();
$periodo = Presupuesto::getClasesPeriodo()[$model->clase_periodo_id] ?? $model->clase_periodo_id;

if (!$vigente) {
    $badge = '<span class="badge text-bg-secondary">No vigente</span>';
} elseif ($estado === 'superado') {
    $badge = '<span class="badge text-bg-danger">Límite superado</span>';
} elseif ($estado === 'aviso') {
    $badge = '<span class="badge text-bg-warning">Cerca del límite</span>';
} else {
    $badge = '<span class="badge text-bg-success">Al día</span>';
}
$usuario = function ($u) {
    return $u ? Html::encode($u->nick) : '—';
};
?>
<div class="presupuesto-view">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="badge cf-badge-primario"><?= Html::encode($periodo) ?></span>
                <?= $badge ?>
            </div>
            <p class="text-body-secondary small mb-0">
                <?= Html::encode($model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Presupuesto personal') ?>
                · Aviso al <?= (int)$model->porcentaje_aviso ?> %
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <?php if ($puedeEditar): ?>
                <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
                <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-outline-danger',
                    'data' => [
                        'method' => 'post',
                        'confirm' => '¿Seguro que quieres eliminar este presupuesto?',
                    ],
                ]) ?>
            <?php endif; ?>
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <?php if (!$puedeEditar && $model->grupo_id !== null): ?>
        <div class="alert alert-info py-2 small mb-4">
            Puedes consultar este presupuesto compartido. Solo un gestor del grupo (G) puede modificarlo.
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Gastado</div>
                    <div class="fs-4 fw-bold"><?= Html::encode($f->asCurrency($gastado, $divisa)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Límite</div>
                    <div class="fs-4 fw-bold"><?= Html::encode($f->asCurrency($model->importe_limite, $divisa)) ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1"><?= $disponible >= 0 ? 'Disponible' : 'Te has pasado' ?></div>
                    <div class="fs-4 fw-bold <?= $disponible >= 0 ? 'importe-ingreso' : 'importe-gasto' ?>">
                        <?= Html::encode($f->asCurrency(abs($disponible), $divisa)) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card cf-cuentas-listado mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-0">Consumo del periodo</h2>
                <span class="small text-body-secondary">
                    Del <?= $f->asDate($desde, 'php:d/m/Y') ?> al <?= $f->asDate($hasta, 'php:d/m/Y') ?>
                </span>
            </div>
            <?= $this->render('_consumo', ['model' => $model, 'grande' => true]) ?>
            <?php if (!$vigente): ?>
                <p class="small text-body-secondary mt-2 mb-0">
                    El presupuesto no está vigente (está desactivado o fuera de sus fechas), así que se muestra su periodo más cercano y no genera avisos.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Datos del presupuesto</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-5 fw-semibold">Categoría</dt>
                        <dd class="col-sm-7">
                            <?= Html::encode($nombre) ?>
                            <?php if ($model->categoria && $model->categoria->hijas): ?>
                                <div class="small text-body-secondary">Incluye sus subcategorías</div>
                            <?php endif; ?>
                        </dd>

                        <dt class="col-sm-5 fw-semibold">Periodo</dt>
                        <dd class="col-sm-7"><?= Html::encode($periodo) ?></dd>

                        <dt class="col-sm-5 fw-semibold">Vigencia</dt>
                        <dd class="col-sm-7">
                            Desde el <?= $f->asDate($model->fecha_inicio, 'php:d/m/Y') ?>
                            <?= $model->fecha_fin ? 'hasta el ' . $f->asDate($model->fecha_fin, 'php:d/m/Y') : '(sin fecha de fin)' ?>
                        </dd>

                        <dt class="col-sm-5 fw-semibold">Activo</dt>
                        <dd class="col-sm-7 mb-0"><?= $model->activo ? 'Sí' : 'No' ?></dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100 border-0 bg-body-tertiary">
                <div class="card-body small">
                    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Registro</h2>
                    <p class="mb-1"><span class="text-body-secondary">Dueño:</span> <?= $usuario($model->usuario) ?></p>
                    <p class="mb-1"><span class="text-body-secondary">Creado:</span>
                        <?= $model->crea_fecha ? $f->asDatetime($model->crea_fecha, 'php:d/m/Y H:i') : '—' ?>
                        por <?= $usuario($model->creaUsuario) ?></p>
                    <p class="mb-0"><span class="text-body-secondary">Última modificación:</span>
                        <?= $model->modi_fecha ? $f->asDatetime($model->modi_fecha, 'php:d/m/Y H:i') . ' por ' . $usuario($model->modiUsuario) : '—' ?></p>
                </div>
            </div>
        </div>
    </div>

</div>
