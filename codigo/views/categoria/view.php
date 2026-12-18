<?php

use app\models\Categoria;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */
/** @var array $usos ['movimientos', 'presupuestos', 'vencimientos', 'subcategorias'] */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Categorías', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$esIngreso = $model->clase_movimiento_id === Categoria::CLASE_INGRESO;
$enUso = array_sum($usos) > 0;
$tarjetas = [
    'Movimientos' => $usos['movimientos'],
    'Presupuestos' => $usos['presupuestos'],
    'Vencimientos' => $usos['vencimientos'],
    'Subcategorías' => $usos['subcategorias'],
];
?>
<div class="categoria-view">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <span class="d-inline-block rounded-circle" style="width:1rem;height:1rem;background:<?= Html::encode($model->color ?: '#adb5bd') ?>"></span>
                <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                <?= $esIngreso
                    ? '<span class="badge bg-success-subtle text-success-emphasis">Ingreso</span>'
                    : '<span class="badge bg-danger-subtle text-danger-emphasis">Gasto</span>' ?>
                <?= $model->activa
                    ? '<span class="badge text-bg-success">Activa</span>'
                    : '<span class="badge text-bg-secondary">Inactiva</span>' ?>
                <?php if (!$model->revisada): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis">Sin revisar</span>
                <?php endif; ?>
            </div>
            <p class="text-body-secondary small mb-0">
                <?php if ($model->padre): ?>
                    Subcategoría de <?= Html::a(Html::encode($model->padre->nombre), ['view', 'id' => $model->padre->id]) ?>
                <?php else: ?>
                    Categoría principal
                <?php endif; ?>
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger',
                'data' => [
                    'method' => 'post',
                    'confirm' => '¿Seguro que quieres eliminar esta categoría?',
                ],
            ]) ?>
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($tarjetas as $texto => $numero): ?>
            <div class="col-6 col-lg-3">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="small text-body-secondary mb-1"><?= $texto ?></div>
                        <div class="fs-4 fw-bold"><?= (int)$numero ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($enUso): ?>
        <div class="alert alert-info py-2 small mb-4">
            Esta categoría se está usando, así que no se puede eliminar ni cambiar de tipo.
            Si está repetida, puedes <?= Html::a('unificarla con otra', ['unificar', 'origen' => $model->id], ['class' => 'alert-link']) ?>.
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Detalles</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-4 fw-semibold">Descripción</dt>
                        <dd class="col-sm-8"><?= $model->descripcion ? nl2br(Html::encode($model->descripcion)) : '<span class="text-body-secondary">—</span>' ?></dd>

                        <dt class="col-sm-4 fw-semibold">Color</dt>
                        <dd class="col-sm-8"><?= $model->color ? Html::encode($model->color) : '<span class="text-body-secondary">—</span>' ?></dd>

                        <dt class="col-sm-4 fw-semibold">Icono</dt>
                        <dd class="col-sm-8"><?= $model->icono ? Html::encode($model->icono) : '<span class="text-body-secondary">—</span>' ?></dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Subcategorías</h2>
                    <?php if ($model->hijas): ?>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($model->hijas as $hija): ?>
                                <li class="py-1 border-bottom">
                                    <span class="d-inline-block rounded-circle me-2" style="width:.6rem;height:.6rem;background:<?= Html::encode($hija->color ?: '#adb5bd') ?>"></span>
                                    <?= Html::a(Html::encode($hija->nombre), ['view', 'id' => $hija->id], ['class' => 'text-decoration-none']) ?>
                                    <?= $hija->activa ? '' : '<span class="badge text-bg-secondary ms-1">Inactiva</span>' ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php elseif ($model->padre): ?>
                        <p class="text-body-secondary small mb-0">Las subcategorías no pueden tener subcategorías propias.</p>
                    <?php else: ?>
                        <p class="text-body-secondary small mb-0">Todavía no tiene subcategorías.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>
