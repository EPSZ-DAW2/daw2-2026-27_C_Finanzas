<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAviso $model */

$this->title = $model->titulo ?: 'Gestión de solicitud #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Consultas e incidencias', 'url' => ['admin']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-aviso-ver-admin">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="d-flex gap-2">
            <?= Html::a('Volver al listado', ['admin'], ['class' => 'btn btn-secondary']) ?>
            <?php if (!$model->esAceptado()): ?>
                <?= Html::a('Aceptar solicitud', ['aceptar', 'id' => $model->id], [
                    'class' => 'btn btn-success',
                    'data' => ['method' => 'post'],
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
                Enviada el <?= Yii::$app->formatter->asDatetime($model->fecha_aviso, 'php:d/m/Y H:i') ?>
            </small>
        </div>
        <div class="card-body">
            <p class="card-text fs-6 mb-0"><?= nl2br(Html::encode((string) $model->texto)) ?></p>
        </div>
    </div>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            [
                'label' => 'Remitente',
                'value' => $model->origenUsuario
                    ? $model->origenUsuario->nick . ' (' . $model->origenUsuario->email . ')'
                    : 'Usuario no disponible',
            ],
            [
                'label' => 'Estado de gestión',
                'format' => 'raw',
                'value' => $model->esAceptado()
                    ? '<span class="badge bg-success">Aceptada el ' . Yii::$app->formatter->asDatetime($model->fecha_aceptado, 'php:d/m/Y H:i') . '</span>'
                    : '<span class="badge bg-warning text-dark">Pendiente</span>',
            ],
            [
                'label' => 'Fecha de revisión',
                'value' => $model->fecha_lectura
                    ? Yii::$app->formatter->asDatetime($model->fecha_lectura, 'php:d/m/Y H:i')
                    : 'Pendiente',
            ],
        ],
    ]) ?>

    <div class="card mt-4">
        <div class="card-header fw-semibold">Responder al usuario</div>
        <div class="card-body">
            <?= Html::beginForm(['responder', 'id' => $model->id], 'post') ?>
                <div class="mb-3">
                    <?= Html::label('Mensaje de respuesta', 'respuesta-texto', ['class' => 'form-label']) ?>
                    <?= Html::textarea('respuesta', '', [
                        'id' => 'respuesta-texto',
                        'class' => 'form-control',
                        'rows' => 4,
                        'required' => true,
                        'placeholder' => 'Escribe la respuesta que recibirá el usuario en su bandeja de avisos...',
                    ]) ?>
                </div>
                <?= Html::submitButton('Enviar respuesta y marcar gestionada', ['class' => 'btn btn-primary']) ?>
            <?= Html::endForm() ?>
        </div>
    </div>

</div>
