<?php

use app\models\Presupuesto;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\PresupuestoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaCategorias */
/** @var array $listaGruposVisibles */
/** @var array $resumen ['activos', 'aviso', 'superado'] */

$this->title = 'Presupuestos';
$this->params['breadcrumbs'][] = $this->title;

$uid = Yii::$app->user->id;
$esSysadmin = Yii::$app->user->can('sysadmin');
$f = Yii::$app->formatter;
?>
<div class="presupuesto-index">

    <div class="cf-form-page-header">
        <div>
            <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
            <p class="cf-form-page-description">
                Pon un límite de gasto por categoría y periodo. El consumo es el del periodo actual
                (esta semana, este mes o este año) e incluye las subcategorías.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Simulador', ['simulador'], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Nuevo presupuesto', ['create'], ['class' => 'btn btn-finanzas']) ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Presupuestos vigentes</div>
                    <div class="fs-4 fw-bold"><?= (int)$resumen['activos'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Cerca del límite</div>
                    <div class="fs-4 fw-bold <?= $resumen['aviso'] > 0 ? 'text-warning-emphasis' : 'text-body-secondary' ?>"><?= (int)$resumen['aviso'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Límite superado</div>
                    <div class="fs-4 fw-bold <?= $resumen['superado'] > 0 ? 'importe-gasto' : 'text-body-secondary' ?>"><?= (int)$resumen['superado'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <?= $this->render('_search', [
        'model' => $searchModel,
        'listaCategorias' => $listaCategorias,
        'listaGruposVisibles' => $listaGruposVisibles,
    ]) ?>

    <section class="card cf-cuentas-listado">
        <div class="cf-cuentas-listado-header">
            <h2 class="h5 mb-1">Listado de presupuestos</h2>
            <p class="cf-form-page-description">Barra verde: al día · naranja: cerca del límite · roja: superado · gris: no vigente.</p>
        </div>
    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'emptyText' => 'Todavía no hay presupuestos. Crea el primero con «Nuevo presupuesto».',
            'rowOptions' => function (Presupuesto $model) {
                return $model->estaVigente() ? [] : ['class' => 'opacity-75'];
            },
            'columns' => [
                [
                    'attribute' => 'categoria_id',
                    'format' => 'raw',
                    'value' => function (Presupuesto $model) {
                        $nombre = $model->categoria ? $model->categoria->nombre : '#' . $model->id;
                        $ambito = $model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal';
                        return Html::a(Html::encode($nombre), ['view', 'id' => $model->id], ['class' => 'fw-semibold text-decoration-none'])
                            . '<div class="small text-body-secondary">' . Html::encode($ambito) . '</div>';
                    },
                ],
                [
                    'attribute' => 'clase_periodo_id',
                    'format' => 'raw',
                    'value' => function (Presupuesto $model) {
                        $texto = Presupuesto::getClasesPeriodo()[$model->clase_periodo_id] ?? $model->clase_periodo_id;
                        return '<span class="badge cf-badge-primario">' . Html::encode($texto) . '</span>';
                    },
                ],
                [
                    'label' => 'Consumo del periodo',
                    'format' => 'raw',
                    'headerOptions' => ['style' => 'min-width:220px'],
                    'value' => function (Presupuesto $model) {
                        return $this->render('_consumo', ['model' => $model]);
                    },
                ],
                [
                    'label' => 'Estado',
                    'format' => 'raw',
                    'value' => function (Presupuesto $model) {
                        if (!$model->estaVigente()) {
                            return '<span class="badge text-bg-secondary">No vigente</span>';
                        }
                        switch ($model->getEstadoConsumo()) {
                            case 'superado':
                                return '<span class="badge text-bg-danger">Superado</span>';
                            case 'aviso':
                                return '<span class="badge text-bg-warning">Cerca del límite</span>';
                            default:
                                return '<span class="badge text-bg-success">Al día</span>';
                        }
                    },
                ],
                [
                    'class' => ActionColumn::class,
                    'template' => '{view} {update} {delete}',
                    'contentOptions' => ['class' => 'text-nowrap text-end'],
                    'urlCreator' => function ($action, Presupuesto $model) {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'visibleButtons' => [
                        'update' => function (Presupuesto $model) use ($uid, $esSysadmin) {
                            return $model->puedeEditar($uid, $esSysadmin);
                        },
                        'delete' => function (Presupuesto $model) use ($uid, $esSysadmin) {
                            return $model->puedeEditar($uid, $esSysadmin);
                        },
                    ],
                    'buttons' => [
                        'view' => function ($url) {
                            return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-outline-secondary']);
                        },
                        'update' => function ($url) {
                            return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']);
                        },
                        'delete' => function ($url) {
                            return Html::a('Eliminar', $url, [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => [
                                    'method' => 'post',
                                    'confirm' => '¿Seguro que quieres eliminar este presupuesto?',
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </div>
    </section>

</div>
