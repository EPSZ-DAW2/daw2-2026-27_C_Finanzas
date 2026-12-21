<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */
/** @var int $numUsos */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Etiquetas', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$colorSeguro = $model->getColorSeguro();

$r = hexdec(substr($colorSeguro, 1, 2)) / 255;
$g = hexdec(substr($colorSeguro, 3, 2)) / 255;
$b = hexdec(substr($colorSeguro, 5, 2)) / 255;
$lin = static function (float $c): float {
    return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
};
$luminancia = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
$colorTextoPill = $luminancia > 0.225 ? '#172b25' : '#ffffff';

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
    font-size: .85rem;
}
#main .cf-etiqueta-ui .cf-etiqueta-hex code {
    color: inherit;
    font-size: inherit;
    font-weight: 600;
}
#main .cf-etiqueta-ui .cf-etiqueta-dot {
    display: inline-block;
    width: 15px;
    height: 15px;
    border-radius: 50%;
    flex-shrink: 0;
    box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .2);
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .cf-etiqueta-dot {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .28);
}
#main .cf-etiqueta-ui .cf-etiqueta-detail-table {
    --bs-table-bg: transparent;
    --bs-table-color: var(--cf-ui-text);
    --bs-table-border-color: var(--cf-ui-border);
}
#main .cf-etiqueta-ui .cf-etiqueta-detail-table th {
    width: 34%;
    color: var(--cf-ui-muted);
    font-weight: 600;
    padding: .8rem .65rem;
    background: transparent;
}
#main .cf-etiqueta-ui .cf-etiqueta-detail-table td {
    padding: .8rem .65rem;
    background: transparent;
    overflow-wrap: anywhere;
}
@media (max-width: 575.98px) {
    #main .cf-etiqueta-ui .cf-etiqueta-detail-table th {
        width: 42%;
    }
}
CSS, [], 'cf-etiqueta-ui-view');
?>
<div class="etiqueta-view cf-etiqueta-ui">

    <div class="cf-form-page-header">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h1 class="cf-form-page-title mb-0"><?= Html::encode($this->title) ?></h1>
                <span class="etiqueta-color cf-etiqueta-pill" style="background-color:<?= Html::encode($colorSeguro) ?>;color:<?= $colorTextoPill ?>;">
                    #<?= Html::encode($model->nombre) ?>
                </span>
                <?php if ($model->esRevisada()): ?>
                    <span class="badge text-bg-success">Revisada</span>
                <?php else: ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pendiente de revisión</span>
                <?php endif; ?>
            </div>
            <p class="cf-form-page-description">
                Asociada actualmente a <strong><?= Html::encode((string) $numUsos) ?></strong>
                <?= $numUsos === 1 ? 'movimiento' : 'movimientos' ?>.
            </p>
        </div>

        <div class="cf-form-page-actions">
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-finanzas']) ?>
            <?= Html::a('Unificar con otra', ['unificar', 'origen_id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
            <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger',
                'data' => [
                    'method' => 'post',
                    'confirm' => '¿Seguro que quieres eliminar la etiqueta "' . $model->nombre . '"?'
                        . ($numUsos > 0 ? ' Se desvinculará de ' . $numUsos . ($numUsos === 1 ? ' movimiento.' : ' movimientos.') : ''),
                ],
            ]) ?>
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver al listado',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-1">Movimientos asociados</div>
                    <div class="fs-4 fw-bold"><?= Html::encode((string) $numUsos) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-2">Color hexadecimal</div>
                    <div>
                        <span class="cf-etiqueta-hex">
                            <span class="cf-etiqueta-dot" style="background-color:<?= Html::encode($colorSeguro) ?>" aria-hidden="true"></span>
                            <code><?= Html::encode($colorSeguro) ?></code>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card h-100 cf-cuenta-metrica">
                <div class="card-body">
                    <div class="small text-body-secondary mb-2">Estado de revisión</div>
                    <div>
                        <?php if ($model->esRevisada()): ?>
                            <span class="badge text-bg-success">Revisada</span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pendiente de revisión</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($numUsos > 0): ?>
        <div class="alert alert-info py-2 small mb-4">
            Esta etiqueta está asociada a <?= Html::encode((string) $numUsos) ?> <?= $numUsos === 1 ? 'movimiento' : 'movimientos' ?>.
            Si está duplicada y no quieres perder sus asociaciones, puedes
            <?= Html::a('unificarla con otra etiqueta', ['unificar', 'origen_id' => $model->id], ['class' => 'alert-link']) ?>.
        </div>
    <?php endif; ?>

    <section class="card cf-cuentas-listado">
        <div class="cf-cuentas-listado-header">
            <h2 class="h5 mb-1">Detalles de la etiqueta</h2>
            <p class="cf-form-page-description">Información registrada y apariencia visual de la etiqueta.</p>
        </div>

        <div class="table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table align-middle mb-0 cf-etiqueta-detail-table'],
                'attributes' => [
                    'id',
                    'nombre',
                    [
                        'attribute' => 'color',
                        'format' => 'raw',
                        'value' => '<span class="cf-etiqueta-hex">'
                            . '<span class="cf-etiqueta-dot" style="background-color:' . Html::encode($colorSeguro) . '" aria-hidden="true"></span>'
                            . '<code>' . Html::encode($colorSeguro) . '</code>'
                            . '</span>',
                    ],
                    [
                        'attribute' => 'descripcion',
                        'format' => 'ntext',
                        'value' => $model->descripcion ?: '—',
                    ],
                    [
                        'attribute' => 'revisada',
                        'format' => 'raw',
                        'value' => $model->esRevisada()
                            ? '<span class="badge text-bg-success">Sí</span>'
                            : '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">No</span>',
                    ],
                    [
                        'label' => 'Movimientos asociados',
                        'value' => (string) $numUsos,
                    ],
                ],
            ]) ?>
        </div>
    </section>

</div>
