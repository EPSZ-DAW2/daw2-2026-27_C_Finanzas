<?php

use app\models\Cuenta;
use app\models\GrupoMiembro;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\CuentaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<int, float> $saldosPorCuenta */
/** @var float $saldoPersonalActivo */
/** @var app\models\Grupo|null $grupoFiltrado */
/** @var float|null $saldoGrupoActivo */
/** @var int $totalActivas */
/** @var int $totalInactivas */
/** @var array<string, string> $listaAmbitos */
/** @var int $usuarioId */

$this->title = 'Cuentas y carteras';
$this->params['breadcrumbs'][] = $this->title;

$fmt = Yii::$app->formatter;
$permisosGrupo = GrupoMiembro::getClasesPermiso();
?>
<div class="cuenta-index cf-cuentas-page">

    <div class="cf-form-page-header">
        <div>
            <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
            <p class="cf-form-page-description">
                Gestiona tus cuentas personales y las carteras compartidas de tus grupos.
                Los saldos se calculan en tiempo real a partir del saldo inicial y tus movimientos.
            </p>
        </div>
        <div>
            <?= Html::a('Nueva cuenta', ['create'], ['class' => 'btn btn-finanzas']) ?>
        </div>
    </div>

    <!-- Tarjetas de resumen calculadas con ResumenFinanciero -->
    <div class="row g-3 mb-4 cf-cuentas-resumen">
        <?php if ($grupoFiltrado !== null && $saldoGrupoActivo !== null): ?>
            <div class="col-12 col-md-4">
                <div class="card h-100 cf-cuenta-metrica cf-cuenta-saldo">
                    <div class="card-body">
                        <div class="small text-body-secondary mb-1">
                            Saldo activo en <?= Html::encode($grupoFiltrado->nombre) ?>
                        </div>
                        <div class="fs-4 fw-bold <?= $saldoGrupoActivo < 0 ? 'importe-gasto' : 'importe-ingreso' ?>">
                            <?= Html::encode($fmt->asCurrency($saldoGrupoActivo, $grupoFiltrado->divisa ?: 'EUR')) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="col-12 col-md-4">
                <div class="card h-100 cf-cuenta-metrica cf-cuenta-saldo">
                    <div class="card-body">
                        <div class="small text-body-secondary mb-1">Saldo personal disponible (cuentas activas)</div>
                        <div class="fs-4 fw-bold <?= $saldoPersonalActivo < 0 ? 'importe-gasto' : 'importe-ingreso' ?>">
                            <?= Html::encode($fmt->asCurrency($saldoPersonalActivo, 'EUR')) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="col-6 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Cuentas activas</div>
                    <div class="fs-4 fw-bold"><?= Html::encode((string) $totalActivas) ?></div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Cuentas inactivas</div>
                    <div class="fs-4 fw-bold text-body-secondary"><?= Html::encode((string) $totalInactivas) ?></div>
                </div>
            </div>
        </div>
    </div>

    <?= $this->render('_search', [
        'model' => $searchModel,
        'listaAmbitos' => $listaAmbitos,
    ]) ?>

    <section class="card cf-cuentas-listado">
        <div class="cf-cuentas-listado-header">
            <h2 class="h5 mb-1">Listado de cuentas</h2>
            <p class="cf-form-page-description">Consulta y administra tus cuentas.</p>
        </div>
        <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle cf-cuentas-tabla'],
            'emptyText' => 'No se han encontrado cuentas con los criterios seleccionados.',
            'rowOptions' => function (Cuenta $model) {
                return $model->esActiva() ? [] : ['class' => 'opacity-75'];
            },
            'columns' => [
                [
                    'attribute' => 'nombre',
                    'format' => 'raw',
                    'value' => function (Cuenta $model) {
                        $html = Html::a(Html::encode($model->nombre), ['view', 'id' => $model->id], ['class' => 'fw-semibold text-decoration-none cf-cuenta-enlace']);
                        if (!empty($model->descripcion)) {
                            $html .= '<div class="small text-body-secondary">'
                                . Html::encode(StringHelper::truncate(trim($model->descripcion), 75))
                                . '</div>';
                        }
                        return $html;
                    },
                ],
                [
                    'attribute' => 'clase_cuenta_id',
                    'format' => 'raw',
                    'value' => function (Cuenta $model) {
                        return '<span class="badge cf-badge-primario">' . Html::encode($model->getClaseCuentaNombre()) . '</span>';
                    },
                ],
                [
                    'label' => 'Ámbito',
                    'format' => 'raw',
                    'value' => function (Cuenta $model) use ($usuarioId, $permisosGrupo) {
                        if ($model->esPersonal()) {
                            return '<span class="badge bg-body-tertiary text-body border">Personal</span>';
                        }
                        $permiso = GrupoMiembro::permisoEnGrupo($model->grupo_id, $usuarioId);
                        $etiquetaPermiso = $permiso ? ($permisosGrupo[$permiso] ?? $permiso) : '';
                        $html = '<span class="fw-medium">' . Html::encode($model->getAmbitoNombre()) . '</span>';
                        if ($etiquetaPermiso !== '') {
                            $html .= '<div class="small text-body-secondary">' . Html::encode($etiquetaPermiso) . '</div>';
                        }
                        return $html;
                    },
                ],
                [
                    'attribute' => 'saldo_inicial',
                    'contentOptions' => ['class' => 'text-end text-nowrap'],
                    'headerOptions' => ['class' => 'text-end'],
                    'value' => function (Cuenta $model) use ($fmt) {
                        return $fmt->asCurrency((float) $model->saldo_inicial, $model->getDivisa());
                    },
                ],
                [
                    'label' => 'Saldo actual',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-end text-nowrap'],
                    'headerOptions' => ['class' => 'text-end'],
                    'value' => function (Cuenta $model) use ($saldosPorCuenta, $fmt) {
                        $saldo = $saldosPorCuenta[$model->id] ?? 0.0;
                        $clase = $saldo < 0 ? 'importe-gasto' : ($saldo > 0 ? 'importe-ingreso' : 'fw-semibold');
                        return '<span class="' . $clase . '">'
                            . Html::encode($fmt->asCurrency($saldo, $model->getDivisa()))
                            . '</span>';
                    },
                ],
                [
                    'attribute' => 'activa',
                    'label' => 'Estado',
                    'format' => 'raw',
                    'value' => function (Cuenta $model) {
                        return $model->esActiva()
                            ? '<span class="badge text-bg-success">Activa</span>'
                            : '<span class="badge text-bg-secondary">Inactiva</span>';
                    },
                ],
                [
                    'class' => ActionColumn::class,
                    'template' => '{view} {update} {cambiar-estado}',
                    'contentOptions' => ['class' => 'text-nowrap text-end cf-cuenta-acciones'],
                    'urlCreator' => function ($action, Cuenta $model) {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'visibleButtons' => [
                        'update' => function (Cuenta $model) use ($usuarioId) {
                            return $model->puedeGestionar($usuarioId);
                        },
                        'cambiar-estado' => function (Cuenta $model) use ($usuarioId) {
                            return $model->puedeGestionar($usuarioId);
                        },
                    ],
                    'buttons' => [
                        'view' => function ($url) {
                            return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-outline-secondary']);
                        },
                        'update' => function ($url) {
                            return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']);
                        },
                        'cambiar-estado' => function ($url, Cuenta $model) {
                            if ($model->esActiva()) {
                                return Html::a('Desactivar', $url, [
                                    'class' => 'btn btn-sm btn-outline-danger',
                                    'data' => [
                                        'method' => 'post',
                                        'confirm' => '¿Desactivar la cuenta "' . $model->nombre . '"? Dejará de mostrarse en nuevos movimientos, pero conservará su historial.',
                                    ],
                                ]);
                            }
                            return Html::a('Reactivar', $url, [
                                'class' => 'btn btn-sm btn-outline-success',
                                'data' => ['method' => 'post'],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
        </div>
    </section>

</div>
