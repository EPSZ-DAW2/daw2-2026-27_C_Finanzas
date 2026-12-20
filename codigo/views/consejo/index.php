<?php

use app\models\Consejo;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\ConsejoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaCategorias */

$this->title = 'Consejos financieros';
$this->params['breadcrumbs'][] = $this->title;
$fmt = Yii::$app->formatter;

// Ajustes locales de contraste (modo claro, oscuro y móvil) sobre el sistema común finanzas-ui.css.
$this->registerCss(<<<'CSS'
#main .cf-consejo-ui .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: var(--cf-ui-surface);
    --bs-btn-border-color: #b7c6bf;
    --bs-btn-hover-color: var(--cf-ui-text);
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #8ea39a;
    --bs-btn-active-color: var(--cf-ui-text);
    --bs-btn-active-bg: #dfeae5;
    --bs-btn-active-border-color: #7c9489;
    --bs-btn-focus-shadow-rgb: 31, 111, 92;
}
[data-bs-theme="dark"] #main .cf-consejo-ui .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: rgba(255, 255, 255, .04);
    --bs-btn-border-color: #5b7268;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #7e9a8e;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #324a40;
    --bs-btn-active-border-color: #8fad9f;
}
#main .cf-consejo-ui .btn-outline-success {
    --bs-btn-color: var(--cf-ui-income);
    --bs-btn-border-color: var(--cf-ui-income);
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: var(--cf-ui-brand);
    --bs-btn-hover-border-color: var(--cf-ui-brand);
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: var(--cf-ui-brand-hover);
    --bs-btn-active-border-color: var(--cf-ui-brand-hover);
    --bs-btn-focus-shadow-rgb: 31, 111, 92;
}
[data-bs-theme="dark"] #main .cf-consejo-ui .btn-outline-success {
    --bs-btn-color: #75d6a5;
    --bs-btn-border-color: rgba(117, 214, 165, .58);
}
#main .cf-consejo-ui .btn-outline-danger {
    --bs-btn-color: var(--cf-ui-expense);
    --bs-btn-border-color: var(--cf-ui-expense);
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: #b42318;
    --bs-btn-hover-border-color: #b42318;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #912018;
    --bs-btn-active-border-color: #912018;
}
[data-bs-theme="dark"] #main .cf-consejo-ui .btn-outline-danger {
    --bs-btn-border-color: rgba(255, 154, 148, .55);
}
#main .cf-consejo-ui .table {
    --bs-table-bg: var(--cf-ui-surface);
    --bs-table-color: var(--cf-ui-text);
    --bs-table-hover-bg: var(--cf-ui-hover);
    --bs-table-hover-color: var(--cf-ui-text);
}
#main .cf-consejo-ui .grid-view .summary {
    color: var(--cf-ui-muted);
    font-size: .85rem;
    margin-bottom: .75rem;
}
#main .cf-consejo-ui .cf-consejo-badge-borrador {
    background-color: var(--cf-ui-bg);
    color: var(--cf-ui-muted);
    border: 1px solid var(--cf-ui-border);
    font-weight: 600;
}
[data-bs-theme="dark"] #main .cf-consejo-ui .cf-consejo-badge-borrador {
    background-color: rgba(255, 255, 255, .06);
    color: #c7d6cf;
    border-color: #4a5f56;
}
#main .cf-consejo-ui .pagination {
    --bs-pagination-color: var(--cf-ui-income);
    --bs-pagination-bg: var(--cf-ui-surface);
    --bs-pagination-border-color: var(--cf-ui-border);
    --bs-pagination-hover-color: var(--cf-ui-text);
    --bs-pagination-hover-bg: var(--cf-ui-hover);
    --bs-pagination-hover-border-color: var(--cf-ui-border);
    --bs-pagination-active-color: #fff;
    --bs-pagination-active-bg: var(--cf-ui-brand);
    --bs-pagination-active-border-color: var(--cf-ui-brand);
    --bs-pagination-disabled-color: var(--cf-ui-muted);
    --bs-pagination-disabled-bg: var(--cf-ui-bg);
    --bs-pagination-disabled-border-color: var(--cf-ui-border);
}
CSS, [], 'cf-consejo-ui');
?>
<div class="consejo-index cf-consejo-ui">

    <div class="cf-form-page-header">
        <div>
            <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
            <p class="cf-form-page-description">
                Artículos de educación financiera. Solo los publicados aparecen en la portada y en el portal público.
            </p>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg> Ver portal público',
                ['publicos'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Nuevo consejo',
                ['create'],
                ['class' => 'btn btn-finanzas']
            ) ?>
        </div>
    </div>

    <?= $this->render('_search', [
        'model' => $searchModel,
        'listaCategorias' => $listaCategorias,
    ]) ?>

    <section class="card cf-cuentas-listado">
        <div class="cf-cuentas-listado-header">
            <h2 class="h5 mb-1">Listado de consejos</h2>
            <p class="cf-form-page-description">
                Consulta la temática, el estado de publicación, la fecha y el autor de cada consejo.
            </p>
        </div>

        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
            'tableOptions' => ['class' => 'table table-hover align-middle cf-cuentas-tabla'],
            'emptyText' => 'No hay consejos que coincidan con la búsqueda.',
            'columns' => [
                [
                    'attribute' => 'titulo',
                    'format' => 'raw',
                    'value' => function (Consejo $model) {
                        return Html::a(
                            Html::encode($model->titulo),
                            ['view', 'id' => $model->id],
                            ['class' => 'fw-semibold text-decoration-none']
                        ) . '<div class="small text-body-secondary mt-1">' . Html::encode($model->getExtracto(90)) . '</div>';
                    },
                ],
                [
                    'attribute' => 'categoria',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Consejo $model) {
                        return '<span class="badge cf-badge-primario">' . Html::encode($model->categoria) . '</span>';
                    },
                ],
                [
                    'attribute' => 'visible',
                    'label' => 'Estado',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Consejo $model) {
                        return $model->visible
                            ? '<span class="badge text-bg-success">Publicado</span>'
                            : '<span class="badge cf-consejo-badge-borrador">Borrador</span>';
                    },
                ],
                [
                    'attribute' => 'fecha_publicacion',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Consejo $model) use ($fmt) {
                        return $model->fecha_publicacion ? $fmt->asDatetime($model->fecha_publicacion) : '—';
                    },
                ],
                [
                    'label' => 'Autor',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Consejo $model) {
                        return $model->getNombreAutor();
                    },
                ],
                [
                    'class' => ActionColumn::class,
                    'template' => '{publicar} {view} {update} {delete}',
                    'contentOptions' => ['class' => 'text-nowrap text-end cf-cuenta-acciones'],
                    'urlCreator' => function ($action, Consejo $model) {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'buttons' => [
                        'publicar' => function ($url, Consejo $model) {
                            $texto = $model->visible ? 'Retirar' : 'Publicar';
                            return Html::a($texto, $url, [
                                'class' => 'btn btn-sm ' . ($model->visible ? 'btn-outline-secondary' : 'btn-outline-success'),
                                'title' => $model->visible ? 'Pasar a borrador' : 'Publicar en el portal',
                                'data' => ['method' => 'post'],
                            ]);
                        },
                        'view' => function ($url) {
                            return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-outline-secondary']);
                        },
                        'update' => function ($url) {
                            return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']);
                        },
                        'delete' => function ($url, Consejo $model) {
                            return Html::a('Eliminar', $url, [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => [
                                    'method' => 'post',
                                    'confirm' => '¿Seguro que quieres eliminar el consejo "' . $model->titulo . '"? Esta acción no se puede deshacer.',
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </section>

</div>
