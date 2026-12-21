<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Consejos financieros', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$fmt = Yii::$app->formatter;
$usuarioONada = static function ($usuario): string {
    return $usuario ? $usuario->nick : '—';
};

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
#main .cf-consejo-ui .cf-consejo-detail-table {
    --bs-table-bg: transparent;
    --bs-table-color: var(--cf-ui-text);
    --bs-table-border-color: var(--cf-ui-border);
}
#main .cf-consejo-ui .cf-consejo-detail-table th {
    width: 28%;
    color: var(--cf-ui-muted);
    font-weight: 600;
    padding: .85rem .65rem;
    background: transparent;
    vertical-align: top;
}
#main .cf-consejo-ui .cf-consejo-detail-table td {
    padding: .85rem .65rem;
    background: transparent;
    overflow-wrap: anywhere;
    line-height: 1.65;
}
#main .cf-consejo-ui .cf-consejo-audit-table th {
    width: 46%;
}
@media (max-width: 575.98px) {
    #main .cf-consejo-ui .cf-consejo-detail-table th {
        width: 40%;
    }
}
CSS, [], 'cf-consejo-ui-view');
?>
<div class="consejo-view cf-consejo-ui">

    <div class="cf-form-page-header">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h1 class="cf-form-page-title mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="badge cf-badge-primario"><?= Html::encode($model->categoria) ?></span>
                <?php if ($model->visible): ?>
                    <span class="badge text-bg-success">Publicado</span>
                <?php else: ?>
                    <span class="badge cf-consejo-badge-borrador">Borrador</span>
                <?php endif; ?>
            </div>
            <p class="cf-form-page-description">
                Autor: <strong><?= Html::encode($model->getNombreAutor()) ?></strong>
                <?php if ($model->fecha_publicacion): ?>
                    · Publicado el <?= Html::encode($fmt->asDatetime($model->fecha_publicacion)) ?>
                <?php else: ?>
                    · Pendiente de publicación en el portal
                <?php endif; ?>
            </p>
        </div>

        <div class="cf-form-page-actions">
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-finanzas']) ?>
            <?= Html::a(
                $model->visible ? 'Retirar del portal' : 'Publicar',
                ['publicar', 'id' => $model->id],
                [
                    'class' => 'btn ' . ($model->visible ? 'btn-outline-secondary' : 'btn-outline-success'),
                    'data' => ['method' => 'post'],
                ]
            ) ?>
            <?php if ($model->visible): ?>
                <?= Html::a('Ver en el portal', ['ver', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
            <?php endif; ?>
            <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger',
                'data' => [
                    'confirm' => '¿Seguro que quieres eliminar este consejo? Esta acción no se puede deshacer.',
                    'method' => 'post',
                ],
            ]) ?>
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver al listado',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <section class="card cf-cuentas-listado">
                <div class="cf-cuentas-listado-header">
                    <h2 class="h5 mb-1">Contenido del consejo</h2>
                    <p class="cf-form-page-description">Datos editoriales y texto completo del artículo.</p>
                </div>

                <div class="table-responsive">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table align-middle mb-0 cf-consejo-detail-table'],
                        'attributes' => [
                            [
                                'attribute' => 'categoria',
                                'format' => 'raw',
                                'value' => '<span class="badge cf-badge-primario">' . Html::encode($model->categoria) . '</span>',
                            ],
                            [
                                'attribute' => 'visible',
                                'format' => 'raw',
                                'value' => $model->visible
                                    ? '<span class="badge text-bg-success">Publicado</span>'
                                    : '<span class="badge cf-consejo-badge-borrador">Borrador</span>',
                            ],
                            [
                                'attribute' => 'resumen',
                                'format' => 'ntext',
                                'value' => $model->resumen ?: '—',
                            ],
                            'contenido:ntext',
                        ],
                    ]) ?>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card cf-cuentas-listado">
                <div class="cf-cuentas-listado-header">
                    <h2 class="h5 mb-1">Auditoría</h2>
                    <p class="cf-form-page-description">Registro automático de publicación y cambios.</p>
                </div>

                <div class="table-responsive">
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-sm mb-0 cf-consejo-detail-table cf-consejo-audit-table'],
                        'attributes' => [
                            'id',
                            [
                                'attribute' => 'fecha_publicacion',
                                'value' => $model->fecha_publicacion ? $fmt->asDatetime($model->fecha_publicacion) : '—',
                            ],
                            [
                                'attribute' => 'crea_usuario_id',
                                'value' => $usuarioONada($model->creaUsuario),
                            ],
                            [
                                'attribute' => 'crea_fecha',
                                'value' => $model->crea_fecha ? $fmt->asDatetime($model->crea_fecha) : '—',
                            ],
                            [
                                'attribute' => 'modi_usuario_id',
                                'value' => $usuarioONada($model->modiUsuario),
                            ],
                            [
                                'attribute' => 'modi_fecha',
                                'value' => $model->modi_fecha ? $fmt->asDatetime($model->modi_fecha) : '—',
                            ],
                        ],
                    ]) ?>
                </div>
            </section>
        </div>
    </div>

</div>
