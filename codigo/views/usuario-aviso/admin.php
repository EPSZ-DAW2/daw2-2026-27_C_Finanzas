<?php

use app\models\UsuarioAviso;
use yii\bootstrap5\ActiveForm;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAvisoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var int $diasRetencion */

$this->title = 'Gestión de consultas e incidencias';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-aviso-admin">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">
                Solicitudes enviadas por los usuarios al equipo administrador (los avisos personales quedan aislados).
            </p>
        </div>
        <div>
            <?= Html::a(
                "Purgar avisos leídos (> {$diasRetencion} días)",
                ['purgar-leidos'],
                [
                    'class' => 'btn btn-outline-danger',
                    'data' => [
                        'method' => 'post',
                        'confirm' => "¿Eliminar los avisos leídos hace más de {$diasRetencion} días (conservando los vigentes protegidos)?",
                    ],
                ]
            ) ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => ['admin'],
                'method' => 'get',
                'options' => ['class' => 'row g-2 align-items-end'],
            ]); ?>
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'clase_aviso_id')->dropDownList([
                        UsuarioAviso::CLASE_CONSULTA => 'Consulta',
                        UsuarioAviso::CLASE_INCIDENCIA => 'Incidencia',
                    ], ['prompt' => 'Consultas e incidencias']) ?>
                </div>
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'estado_admin')->dropDownList([
                        'pendientes' => 'Pendientes de aceptar',
                        'aceptadas' => 'Aceptadas',
                    ], ['prompt' => 'Todos los estados']) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($searchModel, 'q')->textInput(['placeholder' => 'Buscar por título o texto...']) ?>
                </div>
                <div class="col-md-2 d-flex gap-2 mb-3">
                    <?= Html::submitButton('Filtrar', ['class' => 'btn btn-outline-primary w-100']) ?>
                    <?= Html::a('Limpiar', ['admin'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'No hay consultas ni incidencias con los filtros seleccionados.',
        'columns' => [
            [
                'attribute' => 'fecha_aviso',
                'label' => 'Fecha',
                'format' => ['datetime', 'php:d/m/Y H:i'],
            ],
            [
                'attribute' => 'clase_aviso_id',
                'label' => 'Tipo',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    return Html::tag(
                        'span',
                        Html::encode($model->getClaseAvisoNombre()),
                        ['class' => 'badge ' . $model->getClaseBadge()]
                    );
                },
            ],
            [
                'label' => 'Remitente',
                'value' => function (UsuarioAviso $model) {
                    return $model->origenUsuario
                        ? $model->origenUsuario->nick . ' (' . $model->origenUsuario->email . ')'
                        : 'Usuario eliminado';
                },
            ],
            [
                'attribute' => 'titulo',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    return Html::a(
                        Html::encode($model->titulo ?: '(Sin título)'),
                        ['ver-admin', 'id' => $model->id],
                        ['class' => 'fw-semibold text-decoration-none']
                    );
                },
            ],
            [
                'label' => 'Gestión',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    return $model->esAceptado()
                        ? '<span class="badge bg-success">Aceptada</span>'
                        : '<span class="badge bg-warning text-dark">Pendiente</span>';
                },
            ],
            [
                'label' => 'Acciones',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    $acciones = Html::a('Gestionar', ['ver-admin', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-primary me-1']);
                    if (!$model->esAceptado()) {
                        $acciones .= Html::a('Aceptar', ['aceptar', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-success',
                            'data' => ['method' => 'post'],
                        ]);
                    }
                    return $acciones;
                },
            ],
        ],
    ]); ?>

</div>
