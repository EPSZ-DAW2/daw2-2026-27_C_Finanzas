<?php

use app\models\MetaAportacion;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Meta $model */
/** @var yii\data\ActiveDataProvider $aportacionesProvider */
/** @var bool $puedeAportar */
/** @var bool $puedeGestionar */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Metas de ahorro', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$uid = (int) Yii::$app->user->id;
$ahorrado = $model->getImporteAhorrado();
$objetivo = (float) $model->importe_objetivo;
$restante = $model->getImporteRestante();
$pct = $model->getPorcentajeProgreso();
$barraPct = $model->getPorcentajeBarra();
$divisa = Html::encode($model->getDivisa());
?>
<div class="meta-view">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
            <span class="badge <?= Html::encode($model->getClaseEstadoBadge()) ?>">
                <?= Html::encode($model->getClaseEstadoNombre()) ?>
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('Volver', ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php if ($puedeGestionar): ?>
                <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
                <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
                    'class' => 'btn btn-danger',
                    'data' => [
                        'method' => 'post',
                        'confirm' => '¿Eliminar esta meta de ahorro y todas sus aportaciones?',
                    ],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row text-center mb-3">
                <div class="col-md-4 mb-2 mb-md-0">
                    <div class="text-body-secondary small">Ahorrado</div>
                    <div class="fs-4 fw-bold text-success"><?= number_format($ahorrado, 2, ',', '.') ?> <?= $divisa ?></div>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <div class="text-body-secondary small">Objetivo</div>
                    <div class="fs-4 fw-bold"><?= number_format($objetivo, 2, ',', '.') ?> <?= $divisa ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-body-secondary small">Pendiente</div>
                    <div class="fs-4 fw-bold text-primary"><?= number_format($restante, 2, ',', '.') ?> <?= $divisa ?></div>
                </div>
            </div>
            <div class="progress" style="height: 22px;">
                <div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-primary' ?>"
                     role="progressbar"
                     style="width: <?= number_format($barraPct, 2, '.', '') ?>%;">
                    <?= number_format($pct, 2, ',', '.') ?> %
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <h2 class="h5 mb-3">Detalles de la meta</h2>
            <?= DetailView::widget([
                'model' => $model,
                'attributes' => [
                    [
                        'label' => 'Ámbito',
                        'value' => $model->getAmbitoNombre(),
                    ],
                    [
                        'label' => 'Propietario',
                        'value' => $model->usuario ? $model->usuario->nick : 'Usuario #' . (int) $model->usuario_id,
                    ],
                    [
                        'label' => 'Cuenta vinculada',
                        'value' => $model->cuenta ? $model->cuenta->nombre : 'Sin cuenta vinculada',
                    ],
                    [
                        'attribute' => 'fecha_limite',
                        'value' => $model->fecha_limite ? Yii::$app->formatter->asDate($model->fecha_limite, 'php:d/m/Y') : 'Sin fecha límite',
                    ],
                    [
                        'attribute' => 'descripcion',
                        'value' => $model->descripcion ?: 'Sin descripción',
                    ],
                ],
            ]) ?>
        </div>

        <div class="col-lg-6">
            <h2 class="h5 mb-3">Aportar o retirar ahorro</h2>
            <?php if ($puedeAportar): ?>
                <div class="card">
                    <div class="card-body">
                        <?= Html::beginForm(['aportar', 'id' => $model->id], 'post') ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <?= Html::label('Operación', 'aportacion-tipo', ['class' => 'form-label']) ?>
                                    <?= Html::dropDownList('tipo', 'aportar', [
                                        'aportar' => 'Aportar (+)',
                                        'retirar' => 'Retirar (-)',
                                    ], ['id' => 'aportacion-tipo', 'class' => 'form-select']) ?>
                                </div>
                                <div class="col-md-6">
                                    <?= Html::label('Importe (' . $divisa . ')', 'aportacion-cantidad', ['class' => 'form-label']) ?>
                                    <?= Html::input('number', 'cantidad', '', [
                                        'id' => 'aportacion-cantidad',
                                        'class' => 'form-control',
                                        'step' => '0.01',
                                        'min' => '0.01',
                                        'required' => true,
                                        'placeholder' => '0.00',
                                    ]) ?>
                                </div>
                                <div class="col-md-6">
                                    <?= Html::label('Fecha', 'aportacion-fecha', ['class' => 'form-label']) ?>
                                    <?= Html::input('date', 'fecha', date('Y-m-d'), [
                                        'id' => 'aportacion-fecha',
                                        'class' => 'form-control',
                                        'required' => true,
                                    ]) ?>
                                </div>
                                <div class="col-md-6">
                                    <?= Html::label('Notas (opcional)', 'aportacion-notas', ['class' => 'form-label']) ?>
                                    <?= Html::textInput('notas', '', [
                                        'id' => 'aportacion-notas',
                                        'class' => 'form-control',
                                        'maxlength' => 255,
                                        'placeholder' => 'Concepto del movimiento...',
                                    ]) ?>
                                </div>
                                <div class="col-12">
                                    <?= Html::submitButton('Registrar movimiento en la meta', ['class' => 'btn btn-success w-100']) ?>
                                </div>
                            </div>
                        <?= Html::endForm() ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary mb-0">
                    <?= $model->clase_estado_id === \app\models\Meta::ESTADO_CANCELADA
                        ? 'Esta meta está cancelada y no admite nuevas aportaciones ni retiradas.'
                        : 'Tu nivel de permiso actual en este grupo es solo de lectura.' ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4">
        <h2 class="h5 mb-3">Historial de aportaciones y retiradas</h2>
        <?= GridView::widget([
            'dataProvider' => $aportacionesProvider,
            'emptyText' => 'Todavía no hay aportaciones registradas en esta meta.',
            'columns' => [
                [
                    'attribute' => 'fecha',
                    'format' => ['date', 'php:d/m/Y'],
                ],
                [
                    'label' => 'Usuario',
                    'value' => function (MetaAportacion $ap) {
                        return $ap->usuario ? $ap->usuario->nick : 'Usuario #' . (int) $ap->usuario_id;
                    },
                ],
                [
                    'attribute' => 'importe',
                    'format' => 'raw',
                    'value' => function (MetaAportacion $ap) use ($divisa) {
                        $val = (float) $ap->importe;
                        $clase = $val >= 0 ? 'text-success fw-semibold' : 'text-danger fw-semibold';
                        $prefijo = $val >= 0 ? '+' : '';
                        return Html::tag('span', $prefijo . number_format($val, 2, ',', '.') . ' ' . $divisa, ['class' => $clase]);
                    },
                ],
                [
                    'attribute' => 'notas',
                    'value' => function (MetaAportacion $ap) {
                        return $ap->notas ?: '—';
                    },
                ],
                [
                    'label' => 'Acción',
                    'format' => 'raw',
                    'value' => function (MetaAportacion $ap) use ($puedeGestionar, $puedeAportar, $uid) {
                        if ($puedeGestionar || ($puedeAportar && (int) $ap->usuario_id === $uid)) {
                            return Html::a('Eliminar', ['eliminar-aportacion', 'id' => $ap->id], [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data' => [
                                    'method' => 'post',
                                    'confirm' => '¿Eliminar este movimiento del historial de la meta?',
                                ],
                            ]);
                        }
                        return '';
                    },
                ],
            ],
        ]); ?>
    </div>

</div>
