<?php

use app\models\GrupoMiembro;
use app\models\ResumenFinanciero;
use app\models\Transaccion;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Cuenta $model */
/** @var float $saldoActual */
/** @var yii\data\ActiveDataProvider $movimientosProvider */
/** @var bool $puedeGestionar */
/** @var string|null $permisoGrupo */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Cuentas y carteras', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fmt = Yii::$app->formatter;
$divisa = $model->getDivisa();
$variacionNeta = $saldoActual - (float) $model->saldo_inicial;
$totalMovimientos = $movimientosProvider->getTotalCount();

$usuarioONada = static function ($usuario): string {
    return $usuario ? $usuario->nick : '—';
};
?>
<div class="cuenta-view cf-cuenta-detalle">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h1 class="h2 fw-bold mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="badge cf-badge-primario"><?= Html::encode($model->getClaseCuentaNombre()) ?></span>
                <?php if ($model->esActiva()): ?>
                    <span class="badge text-bg-success">Activa</span>
                <?php else: ?>
                    <span class="badge text-bg-secondary">Inactiva</span>
                <?php endif; ?>
            </div>
            <p class="text-body-secondary small mb-0">
                <?= Html::encode($model->getAmbitoNombre()) ?>
                <?php if (!$model->esPersonal() && $permisoGrupo !== null): ?>
                    &middot; Tu permiso: <?= Html::encode(GrupoMiembro::getClasesPermiso()[$permisoGrupo] ?? $permisoGrupo) ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <?php if ($puedeGestionar): ?>
                <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-finanzas']) ?>
                <?php if ($model->esActiva()): ?>
                    <?= Html::a('Desactivar', ['cambiar-estado', 'id' => $model->id], [
                        'class' => 'btn btn-outline-danger',
                        'data' => [
                            'method' => 'post',
                            'params' => ['volver' => 'view'],
                            'confirm' => '¿Seguro que quieres desactivar esta cuenta? Dejará de aparecer en nuevos movimientos, pero se conservará todo su historial.',
                        ],
                    ]) ?>
                <?php else: ?>
                    <?= Html::a('Reactivar', ['cambiar-estado', 'id' => $model->id], [
                        'class' => 'btn btn-outline-success',
                        'data' => [
                            'method' => 'post',
                            'params' => ['volver' => 'view'],
                        ],
                    ]) ?>
                <?php endif; ?>
            <?php endif; ?>
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <?php if (!$puedeGestionar && !$model->esPersonal()): ?>
        <div class="alert alert-info py-2 small mb-4">
            Tienes acceso de consulta sobre esta cuenta compartida. Solo un gestor del grupo (G) puede editarla o cambiar su estado.
        </div>
    <?php endif; ?>

    <!-- KPIs de la cuenta (saldo actual obtenido con ResumenFinanciero::saldoCuenta()) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 cf-cuenta-kpi cf-cuenta-kpi-principal">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Saldo actual</div>
                    <div class="fs-4 fw-bold <?= $saldoActual < 0 ? 'importe-gasto' : 'importe-ingreso' ?>">
                        <?= Html::encode($fmt->asCurrency($saldoActual, $divisa)) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 cf-cuenta-kpi">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Saldo inicial</div>
                    <div class="fs-4 fw-bold">
                        <?= Html::encode($fmt->asCurrency((float) $model->saldo_inicial, $divisa)) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 cf-cuenta-kpi">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Variación acumulada</div>
                    <div class="fs-4 fw-bold <?= $variacionNeta < 0 ? 'importe-gasto' : ($variacionNeta > 0 ? 'importe-ingreso' : '') ?>">
                        <?= $variacionNeta > 0 ? '+' : '' ?><?= Html::encode($fmt->asCurrency($variacionNeta, $divisa)) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card h-100 cf-cuenta-kpi">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Movimientos registrados</div>
                    <div class="fs-4 fw-bold"><?= Html::encode((string) $totalMovimientos) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ficha de detalle y auditoría -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card h-100 cf-cuenta-bloque">
                <div class="card-body">
                    <h2 class="h5 fw-bold mb-1">Información de la cuenta</h2>
                    <p class="small text-body-secondary mb-3">Datos generales y configuración financiera.</p>
                    <div class="table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table align-middle mb-0 cf-cuenta-ficha'],
                'attributes' => [
                    'nombre',
                    [
                        'attribute' => 'clase_cuenta_id',
                        'value' => $model->getClaseCuentaNombre(),
                    ],
                    [
                        'label' => 'Ámbito',
                        'format' => 'raw',
                        'value' => $model->esPersonal()
                            ? 'Personal'
                            : ($model->grupo
                                ? Html::a('Grupo: ' . Html::encode($model->grupo->nombre), ['/grupo/view', 'id' => $model->grupo_id])
                                : Html::encode($model->getAmbitoNombre())),
                    ],
                    [
                        'label' => 'Divisa',
                        'value' => $divisa,
                    ],
                    [
                        'attribute' => 'saldo_inicial',
                        'value' => $fmt->asCurrency((float) $model->saldo_inicial, $divisa),
                    ],
                    [
                        'attribute' => 'activa',
                        'format' => 'raw',
                        'value' => $model->esActiva()
                            ? '<span class="badge text-bg-success">Activa</span>'
                            : '<span class="badge text-bg-secondary">Inactiva</span>',
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'ntext',
                        'value' => $model->descripcion ?: '—',
                    ],
                ],
            ]) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100 cf-cuenta-bloque">
                <div class="card-body">
                    <h2 class="h5 fw-bold mb-1">Auditoría</h2>
                    <p class="small text-body-secondary mb-3">Información de trazabilidad.</p>
                    <div class="table-responsive">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-sm align-middle mb-0 small cf-cuenta-ficha'],
                        'attributes' => [
                            'id',
                            [
                                'attribute' => 'usuario_id',
                                'value' => $usuarioONada($model->usuario),
                            ],
                            [
                                'attribute' => 'crea_usuario_id',
                                'value' => $usuarioONada($model->creaUsuario),
                            ],
                            [
                                'attribute' => 'crea_fecha',
                                'value' => $model->crea_fecha ? $fmt->asDatetime($model->crea_fecha, 'php:d/m/Y H:i') : '—',
                            ],
                            [
                                'attribute' => 'modi_usuario_id',
                                'value' => $usuarioONada($model->modiUsuario),
                            ],
                            [
                                'attribute' => 'modi_fecha',
                                'value' => $model->modi_fecha ? $fmt->asDatetime($model->modi_fecha, 'php:d/m/Y H:i') : '—',
                            ],
                        ],
                    ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial de movimientos de esta cuenta -->
    <section class="card cf-cuenta-bloque" aria-labelledby="titulo-historial">
        <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h2 id="titulo-historial" class="h5 fw-bold mb-1">Historial de movimientos</h2>
                <p class="small text-body-secondary mb-0">
                    Movimientos de ingresos y gastos vinculados a esta cuenta.
                </p>
            </div>
        </div>

        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $movimientosProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0 cf-cuenta-historial'],
                'emptyText' => 'Esta cuenta todavía no tiene movimientos registrados.',
                'columns' => [
                    [
                        'attribute' => 'fecha',
                        'contentOptions' => ['class' => 'text-nowrap'],
                        'value' => function (Transaccion $t) use ($fmt) {
                            return $fmt->asDate($t->fecha, 'php:d/m/Y');
                        },
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'raw',
                        'value' => function (Transaccion $t) {
                            $html = '<span class="fw-medium">' . Html::encode($t->descripcion) . '</span>';
                            if (!empty($t->etiquetas)) {
                                $badges = [];
                                foreach ($t->etiquetas as $etiqueta) {
                                    $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $etiqueta->color)
                                        ? $etiqueta->color
                                        : '#6c757d';
                                    $badges[] = '<span class="etiqueta-color ms-1" style="background-color:'
                                        . Html::encode($color) . '">'
                                        . Html::encode($etiqueta->nombre) . '</span>';
                                }
                                $html .= ' ' . implode('', $badges);
                            }
                            if (!empty($t->notas)) {
                                $html .= '<div class="small text-body-secondary">' . Html::encode($t->notas) . '</div>';
                            }
                            return $html;
                        },
                    ],
                    [
                        'label' => 'Categoría',
                        'value' => function (Transaccion $t) {
                            return $t->categoria ? $t->categoria->nombre : '—';
                        },
                    ],
                    [
                        'attribute' => 'clase_movimiento_id',
                        'label' => 'Tipo',
                        'format' => 'raw',
                        'value' => function (Transaccion $t) {
                            return $t->clase_movimiento_id === ResumenFinanciero::INGRESO
                                ? '<span class="badge text-bg-success">Ingreso</span>'
                                : '<span class="badge text-bg-danger">Gasto</span>';
                        },
                    ],
                    [
                        'label' => 'Registrado por',
                        'visible' => !$model->esPersonal(),
                        'value' => function (Transaccion $t) {
                            return $t->usuario ? $t->usuario->nick : '—';
                        },
                    ],
                    [
                        'attribute' => 'importe',
                        'format' => 'raw',
                        'contentOptions' => ['class' => 'text-end text-nowrap'],
                        'headerOptions' => ['class' => 'text-end'],
                        'value' => function (Transaccion $t) use ($fmt, $divisa) {
                            $esIngreso = $t->clase_movimiento_id === ResumenFinanciero::INGRESO;
                            $signo = $esIngreso ? '+' : '−';
                            $clase = $esIngreso ? 'importe-ingreso' : 'importe-gasto';
                            return '<span class="' . $clase . '">'
                                . $signo . ' ' . Html::encode($fmt->asCurrency((float) $t->importe, $divisa))
                                . '</span>';
                        },
                    ],
                ],
            ]); ?>
        </div>
        </div>
    </section>

</div>
