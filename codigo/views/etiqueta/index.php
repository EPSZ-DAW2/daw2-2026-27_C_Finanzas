<?php

use app\models\Etiqueta;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\EtiquetaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array<int, int> $usosPorEtiqueta */

$this->title = 'Etiquetas';
$this->params['breadcrumbs'][] = $this->title;

// Ajustes locales de contraste (modo claro, oscuro y móvil) sobre el sistema común finanzas-ui.css.
$this->registerCss(<<<'CSS'
#main .cf-etiqueta-ui .btn-outline-secondary {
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
[data-bs-theme="dark"] #main .cf-etiqueta-ui .btn-outline-secondary {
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
#main .cf-etiqueta-ui .btn-outline-danger {
    --bs-btn-color: var(--cf-ui-expense);
    --bs-btn-border-color: var(--cf-ui-expense);
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: #b42318;
    --bs-btn-hover-border-color: #b42318;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #912018;
    --bs-btn-active-border-color: #912018;
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .btn-outline-danger {
    --bs-btn-border-color: rgba(255, 154, 148, .55);
}
#main .cf-etiqueta-ui .table {
    --bs-table-bg: var(--cf-ui-surface);
    --bs-table-color: var(--cf-ui-text);
    --bs-table-hover-bg: var(--cf-ui-hover);
    --bs-table-hover-color: var(--cf-ui-text);
}
#main .cf-etiqueta-ui .grid-view .summary {
    color: var(--cf-ui-muted);
    font-size: .85rem;
    margin-bottom: .75rem;
}
#main .cf-etiqueta-ui .cf-etiqueta-pill {
    font-weight: 600;
    box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .14);
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .cf-etiqueta-pill {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .18);
}
#main .cf-etiqueta-ui .cf-etiqueta-hex {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .2rem .55rem;
    border-radius: 999px;
    background-color: var(--cf-ui-bg);
    border: 1px solid var(--cf-ui-border);
    color: var(--cf-ui-text);
    font-size: .82rem;
}
#main .cf-etiqueta-ui .cf-etiqueta-hex code {
    color: inherit;
    font-size: inherit;
    font-weight: 600;
}
#main .cf-etiqueta-ui .cf-etiqueta-dot {
    display: inline-block;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    flex-shrink: 0;
    box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .2);
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .cf-etiqueta-dot {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .28);
}
#main .cf-etiqueta-ui .cf-etiqueta-count {
    background-color: var(--cf-ui-bg);
    color: var(--cf-ui-text);
    border: 1px solid var(--cf-ui-border);
    font-variant-numeric: tabular-nums;
    font-weight: 600;
    font-size: .82rem;
    padding: .35em .65em;
}
#main .cf-etiqueta-ui .pagination {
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
CSS, [], 'cf-etiqueta-ui');

$colorTextoPill = static function (string $hex): string {
    $r = hexdec(substr($hex, 1, 2)) / 255;
    $g = hexdec(substr($hex, 3, 2)) / 255;
    $b = hexdec(substr($hex, 5, 2)) / 255;
    $lin = static function (float $c): float {
        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    $luminancia = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
    return $luminancia > 0.225 ? '#172b25' : '#ffffff';
};
?>
<div class="etiqueta-index cf-etiqueta-ui">

    <div class="cf-form-page-header">
        <div>
            <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
            <p class="cf-form-page-description">
                Gestiona las etiquetas temáticas transversales para clasificar movimientos y unifica etiquetas duplicadas sin perder asociaciones.
            </p>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="12" r="2.5"/><path d="M8.5 6.5c4 .5 5 3 7 5M8.5 17.5c4-.5 5-3 7-5"/></svg> Unificar etiquetas',
                ['unificar'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Nueva etiqueta',
                ['create'],
                ['class' => 'btn btn-finanzas']
            ) ?>
        </div>
    </div>

    <?= $this->render('_search', ['model' => $searchModel]) ?>

    <section class="card cf-cuentas-listado">
        <div class="cf-cuentas-listado-header">
            <h2 class="h5 mb-1">Listado de etiquetas</h2>
            <p class="cf-form-page-description">
                Consulta el color hexadecimal, el estado de revisión y los movimientos asociados a cada etiqueta.
            </p>
        </div>

        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
            'tableOptions' => ['class' => 'table table-hover align-middle cf-cuentas-tabla'],
            'emptyText' => 'No se han encontrado etiquetas con los criterios indicados.',
            'columns' => [
                [
                    'attribute' => 'nombre',
                    'format' => 'raw',
                    'value' => function (Etiqueta $model) use ($colorTextoPill) {
                        $color = $model->getColorSeguro();
                        $textoColor = $colorTextoPill($color);
                        $badge = '<span class="etiqueta-color cf-etiqueta-pill me-2" style="background-color:'
                            . Html::encode($color) . ';color:' . $textoColor . '">#'
                            . Html::encode($model->nombre) . '</span>';
                        $enlace = Html::a(
                            Html::encode($model->nombre),
                            ['view', 'id' => $model->id],
                            ['class' => 'fw-semibold text-decoration-none']
                        );
                        $html = '<div class="d-flex align-items-center flex-wrap gap-1">' . $badge . $enlace . '</div>';
                        if (!empty($model->descripcion)) {
                            $html .= '<div class="small text-body-secondary mt-1">'
                                . Html::encode(StringHelper::truncate(trim($model->descripcion), 80))
                                . '</div>';
                        }
                        return $html;
                    },
                ],
                [
                    'attribute' => 'color',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Etiqueta $model) {
                        $color = Html::encode($model->getColorSeguro());
                        return '<span class="cf-etiqueta-hex">'
                            . '<span class="cf-etiqueta-dot" style="background-color:' . $color . '" aria-hidden="true"></span>'
                            . '<code>' . $color . '</code>'
                            . '</span>';
                    },
                ],
                [
                    'attribute' => 'revisada',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-nowrap'],
                    'value' => function (Etiqueta $model) {
                        return $model->esRevisada()
                            ? '<span class="badge text-bg-success">Revisada</span>'
                            : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pendiente</span>';
                    },
                ],
                [
                    'label' => 'Movimientos',
                    'format' => 'raw',
                    'contentOptions' => ['class' => 'text-end text-nowrap'],
                    'headerOptions' => ['class' => 'text-end'],
                    'value' => function (Etiqueta $model) use ($usosPorEtiqueta) {
                        $usos = (int) ($usosPorEtiqueta[(int) $model->id] ?? 0);
                        return '<span class="badge cf-etiqueta-count">' . $usos . '</span>';
                    },
                ],
                [
                    'class' => ActionColumn::class,
                    'template' => '{view} {update} {delete}',
                    'contentOptions' => ['class' => 'text-nowrap text-end cf-cuenta-acciones'],
                    'urlCreator' => function ($action, Etiqueta $model) {
                        return Url::toRoute([$action, 'id' => $model->id]);
                    },
                    'buttons' => [
                        'view' => function ($url) {
                            return Html::a('Ver', $url, ['class' => 'btn btn-sm btn-outline-secondary']);
                        },
                        'update' => function ($url) {
                            return Html::a('Editar', $url, ['class' => 'btn btn-sm btn-outline-primary']);
                        },
                        'delete' => function ($url, Etiqueta $model) use ($usosPorEtiqueta) {
                            $usos = $usosPorEtiqueta[(int) $model->id] ?? 0;
                            $avisoUsos = $usos > 0
                                ? ' Está asociada a ' . $usos . ($usos === 1 ? ' movimiento' : ' movimientos') . ' (se desvinculará, o puedes unificarla antes).'
                                : '';
                            return Html::a('Eliminar', $url, [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => [
                                    'method' => 'post',
                                    'confirm' => '¿Eliminar la etiqueta "' . $model->nombre . '"?' . $avisoUsos,
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>
    </section>

</div>
