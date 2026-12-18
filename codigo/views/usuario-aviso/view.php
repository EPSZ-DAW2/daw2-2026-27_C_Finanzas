<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAviso $model */
/** @var bool $esDestinatario */

$this->title = $model->titulo ?: 'Detalle de aviso';
$this->params['breadcrumbs'][] = ['label' => 'Bandeja de avisos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-aviso-view">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a('Volver a la bandeja', ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php if ($esDestinatario && !$model->esLeido()): ?>
                <?= Html::a('Marcar como leído', ['marcar-leido', 'id' => $model->id], [
                    'class' => 'btn btn-success',
                    'data' => [
                        'method' => 'post',
                        'params' => ['volver' => 'view'],
                    ],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="badge <?= Html::encode($model->getClaseBadge()) ?>">
                <?= Html::encode($model->getClaseAvisoNombre()) ?>
            </span>
            <small class="text-body-secondary">
                <?= Yii::$app->formatter->asDatetime($model->fecha_aviso, 'php:d/m/Y H:i') ?>
            </small>
        </div>
        <div class="card-body">
            <p class="card-text fs-6 mb-0"><?= nl2br(Html::encode((string) $model->texto)) ?></p>
        </div>
    </div>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            [
                'label' => 'Remitente',
                'value' => $model->origenUsuario ? $model->origenUsuario->nick : 'Sistema',
            ],
            [
                'label' => 'Ámbito',
                'value' => $model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal',
            ],
            [
                'label' => 'Estado de lectura',
                'format' => 'raw',
                'value' => $model->esLeido()
                    ? '<span class="badge bg-secondary">Leído el ' . Yii::$app->formatter->asDatetime($model->fecha_lectura, 'php:d/m/Y H:i') . '</span>'
                    : '<span class="badge bg-danger">No leído</span>',
            ],
            [
                'label' => 'Estado de gestión',
                'visible' => $model->esConsultaOIncidenciaAdmin(),
                'format' => 'raw',
                'value' => $model->esAceptado()
                    ? '<span class="badge bg-success">Aceptada el ' . Yii::$app->formatter->asDatetime($model->fecha_aceptado, 'php:d/m/Y H:i') . '</span>'
                    : '<span class="badge bg-warning text-dark">Pendiente de revisión por administración</span>',
            ],
            [
                'label' => 'Presupuesto relacionado',
                'visible' => $model->presupuesto_id !== null,
                'format' => 'raw',
                'value' => $model->presupuesto_id !== null
                    ? Html::a('Ver presupuesto #' . (int) $model->presupuesto_id, ['/presupuesto/view', 'id' => $model->presupuesto_id], ['class' => 'btn btn-sm btn-outline-primary'])
                    : null,
            ],
            [
                'label' => 'Vencimiento relacionado',
                'visible' => $model->vencimiento_id !== null,
                'format' => 'raw',
                'value' => $model->vencimiento_id !== null
                    ? Html::a('Ver vencimiento #' . (int) $model->vencimiento_id, ['/vencimiento/view', 'id' => $model->vencimiento_id], ['class' => 'btn btn-sm btn-outline-primary'])
                    : null,
            ],
            [
                'label' => 'Meta relacionada',
                'visible' => $model->meta_id !== null,
                'format' => 'raw',
                'value' => $model->meta_id !== null
                    ? Html::a('Ver meta #' . (int) $model->meta_id, ['/meta/view', 'id' => $model->meta_id], ['class' => 'btn btn-sm btn-outline-primary'])
                    : null,
            ],
        ],
    ]) ?>

</div>
