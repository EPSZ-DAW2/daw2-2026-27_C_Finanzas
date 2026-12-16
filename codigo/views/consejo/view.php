<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Consejos financieros', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$usuarioONada = function ($usuario) {
    return $usuario ? $usuario->nick : null;
};
?>
<div class="consejo-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="d-flex gap-2 flex-wrap">
        <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?= Html::a($model->visible ? 'Retirar del portal' : 'Publicar', ['publicar', 'id' => $model->id], [
            'class' => 'btn ' . ($model->visible ? 'btn-outline-secondary' : 'btn-outline-success'),
            'data' => ['method' => 'post'],
        ]) ?>
        <?php if ($model->visible): ?>
            <?= Html::a('Ver en el portal', ['ver', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
        <?php endif; ?>
        <?= Html::a('Eliminar', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => '¿Seguro que quieres eliminar este consejo? Esta acción no se puede deshacer.',
                'method' => 'post',
            ],
        ]) ?>
        <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <div class="row g-4">
        <div class="col-lg-8">
            <?= DetailView::widget([
                'model' => $model,
                'attributes' => [
                    'categoria',
                    [
                        'attribute' => 'visible',
                        'format' => 'raw',
                        'value' => $model->visible
                            ? '<span class="badge text-bg-success">Publicado</span>'
                            : '<span class="badge text-bg-secondary">Borrador</span>',
                    ],
                    'resumen:ntext',
                    'contenido:ntext',
                ],
            ]) ?>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 bg-body-tertiary">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Auditoría</h2>
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => ['class' => 'table table-sm table-borderless mb-0 small'],
                        'attributes' => [
                            'id',
                            'fecha_publicacion:datetime',
                            [
                                'attribute' => 'crea_usuario_id',
                                'value' => $usuarioONada($model->creaUsuario),
                            ],
                            'crea_fecha:datetime',
                            [
                                'attribute' => 'modi_usuario_id',
                                'value' => $usuarioONada($model->modiUsuario),
                            ],
                            'modi_fecha:datetime',
                        ],
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

</div>
