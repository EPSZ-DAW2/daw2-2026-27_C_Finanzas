<?php

use app\models\Categoria;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\CategoriaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaPadres */
/** @var array $resumen ['gasto', 'ingreso', 'subcategorias', 'pendientes'] */

$this->title = 'Categorías';
$this->params['breadcrumbs'][] = $this->title;

// Tarjetas de resumen: texto, número y clase del número.
$tarjetas = [
    ['Categorías de gasto', $resumen['gasto'], ''],
    ['Categorías de ingreso', $resumen['ingreso'], ''],
    ['Subcategorías', $resumen['subcategorias'], ''],
    ['Pendientes de revisar', $resumen['pendientes'], $resumen['pendientes'] > 0 ? 'text-warning-emphasis' : 'text-body-secondary'],
];
?>
<div class="categoria-index">

    <div class="cf-form-page-header">
        <div>
            <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
            <p class="cf-form-page-description">
                Categorías comunes para clasificar ingresos y gastos. Una categoría principal puede tener
                subcategorías (por ejemplo, Alimentación → Supermercado).
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?= Html::a('Unificar duplicadas', ['unificar'], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Nueva categoría', ['create'], ['class' => 'btn btn-finanzas']) ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($tarjetas as [$texto, $numero, $clase]): ?>
            <div class="col-6 col-lg-3">
                <div class="card h-100 cf-cuenta-metrica">
                    <div class="card-body">
                        <div class="small text-body-secondary mb-1"><?= Html::encode($texto) ?></div>
                        <div class="fs-4 fw-bold <?= $clase ?>"><?= (int)$numero ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?= $this->render('_search', [
        'model' => $searchModel,
        'listaPadres' => $listaPadres,
    ]) ?>

    <section class="card cf-cuentas-listado">
        <div class="cf-cuentas-listado-header">
            <h2 class="h5 mb-1">Listado de categorías</h2>
            <p class="cf-form-page-description">Las subcategorías aparecen debajo de su categoría principal.</p>
        </div>
    <div class="table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'emptyText' => 'No hay categorías con los criterios seleccionados.',
            'rowOptions' => function (Categoria $model) {
                return $model->activa ? [] : ['class' => 'opacity-75'];
            },
            'columns' => [
                [
                    'attribute' => 'nombre',
                    'format' => 'raw',
                    'value' => function (Categoria $model) {
                        $punto = '<span class="d-inline-block rounded-circle me-2 align-middle" style="width:.75rem;height:.75rem;background:'
                            . Html::encode($model->color ?: '#adb5bd') . '"></span>';
                        $enlace = Html::a(Html::encode($model->nombre), ['view', 'id' => $model->id],
                            ['class' => 'fw-semibold text-decoration-none']);
                        if ($model->categoria_id) {
                            // Las subcategorías van un poco hacia la derecha, debajo de su padre.
                            return '<div class="ps-4">' . $punto . $enlace
                                . '<div class="small text-body-secondary ps-3">Subcategoría de '
                                . Html::encode($model->padre ? $model->padre->nombre : '') . '</div></div>';
                        }
                        return $punto . $enlace;
                    },
                ],
                [
                    'attribute' => 'clase_movimiento_id',
                    'label' => 'Tipo',
                    'format' => 'raw',
                    'value' => function (Categoria $model) {
                        return $model->clase_movimiento_id === Categoria::CLASE_INGRESO
                            ? '<span class="badge bg-success-subtle text-success-emphasis">Ingreso</span>'
                            : '<span class="badge bg-danger-subtle text-danger-emphasis">Gasto</span>';
                    },
                ],
                [
                    'attribute' => 'descripcion',
                    'contentOptions' => ['class' => 'small text-body-secondary d-none d-md-table-cell'],
                    'headerOptions' => ['class' => 'd-none d-md-table-cell'],
                    'value' => function (Categoria $model) {
                        return $model->descripcion ?: '—';
                    },
                ],
                [
                    'attribute' => 'activa',
                    'label' => 'Estado',
                    'format' => 'raw',
                    'value' => function (Categoria $model) {
                        $html = $model->activa
                            ? '<span class="badge text-bg-success">Activa</span>'
                            : '<span class="badge text-bg-secondary">Inactiva</span>';
                        if (!$model->revisada) {
                            $html .= ' <span class="badge bg-warning-subtle text-warning-emphasis">Sin revisar</span>';
                        }
                        return $html;
                    },
                ],
                [
                    'class' => ActionColumn::class,
                    'template' => '{view} {update} {delete}',
                    'contentOptions' => ['class' => 'text-nowrap text-end'],
                    'urlCreator' => function ($action, Categoria $model) {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'buttons' => [
                        'view' => function ($url) {
                            return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-outline-secondary']);
                        },
                        'update' => function ($url) {
                            return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']);
                        },
                        'delete' => function ($url, Categoria $model) {
                            return Html::a('Eliminar', $url, [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => [
                                    'method' => 'post',
                                    'confirm' => '¿Eliminar la categoría "' . $model->nombre . '"? Solo se puede si no se usa en ningún sitio.',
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
