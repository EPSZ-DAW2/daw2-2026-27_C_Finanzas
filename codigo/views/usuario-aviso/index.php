<?php

use app\models\UsuarioAviso;
use yii\bootstrap5\ActiveForm;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAvisoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var yii\data\ActiveDataProvider $enviadasProvider */
/** @var int $noLeidos */

$this->title = 'Bandeja de avisos';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-aviso-index">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">
                Alertas de vencimientos, presupuestos, metas y respuestas de administración.
                <span class="badge <?= $noLeidos > 0 ? 'bg-danger' : 'bg-success' ?> ms-1">
                    <?= (int) $noLeidos ?> sin leer
                </span>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?= Html::a('Enviar consulta o incidencia', ['crear-consulta'], ['class' => 'btn btn-primary']) ?>
            <?php if ($noLeidos > 0): ?>
                <?= Html::a('Marcar todos como leídos', ['marcar-todos-leidos'], [
                    'class' => 'btn btn-outline-secondary',
                    'data' => [
                        'method' => 'post',
                        'confirm' => '¿Marcar todos tus avisos pendientes como leídos?',
                    ],
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['class' => 'row g-2 align-items-end'],
            ]); ?>
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'clase_aviso_id')->dropDownList(
                        UsuarioAviso::getClasesAviso(),
                        ['prompt' => 'Todos los tipos']
                    ) ?>
                </div>
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'solo_no_leidos')->dropDownList(
                        ['1' => 'Solo no leídos', '0' => 'Solo leídos'],
                        ['prompt' => 'Todos']
                    ) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($searchModel, 'q')->textInput(['placeholder' => 'Buscar por título o mensaje...']) ?>
                </div>
                <div class="col-md-2 d-flex gap-2 mb-3">
                    <?= Html::submitButton('Filtrar', ['class' => 'btn btn-outline-primary w-100']) ?>
                    <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'No tienes avisos en tu bandeja con los filtros actuales.',
        'rowOptions' => function (UsuarioAviso $model) {
            return $model->esLeido() ? [] : ['class' => 'table-warning fw-semibold'];
        },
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
                'attribute' => 'titulo',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    $titulo = Html::encode($model->titulo ?: '(Sin título)');
                    $texto = Html::encode(mb_strimwidth((string) $model->texto, 0, 90, '...'));
                    return Html::a($titulo, ['view', 'id' => $model->id], ['class' => 'text-decoration-none d-block'])
                        . Html::tag('small', $texto, ['class' => 'text-body-secondary fw-normal']);
                },
            ],
            [
                'label' => 'Ámbito',
                'value' => function (UsuarioAviso $model) {
                    return $model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal';
                },
            ],
            [
                'label' => 'Estado',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    return $model->esLeido()
                        ? '<span class="badge bg-secondary">Leído</span>'
                        : '<span class="badge bg-danger">No leído</span>';
                },
            ],
            [
                'label' => 'Acciones',
                'format' => 'raw',
                'value' => function (UsuarioAviso $model) {
                    $botones = Html::a('Ver', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-primary me-1']);
                    if (!$model->esLeido()) {
                        $botones .= Html::a('Marcar leído', ['marcar-leido', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-success',
                            'data' => ['method' => 'post'],
                        ]);
                    }
                    return $botones;
                },
            ],
        ],
    ]); ?>

    <?php if ($enviadasProvider->getTotalCount() > 0): ?>
        <div class="mt-5">
            <h2 class="h4 mb-3">Mis consultas e incidencias enviadas</h2>
            <?= GridView::widget([
                'dataProvider' => $enviadasProvider,
                'summary' => '',
                'columns' => [
                    [
                        'attribute' => 'fecha_aviso',
                        'label' => 'Enviada',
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
                        'attribute' => 'titulo',
                        'format' => 'raw',
                        'value' => function (UsuarioAviso $model) {
                            return Html::a(Html::encode($model->titulo ?: '(Sin título)'), ['view', 'id' => $model->id]);
                        },
                    ],
                    [
                        'label' => 'Estado',
                        'format' => 'raw',
                        'value' => function (UsuarioAviso $model) {
                            if ($model->esAceptado()) {
                                return '<span class="badge bg-success">Aceptada / gestionada</span>';
                            }
                            return '<span class="badge bg-warning text-dark">Pendiente de revisión</span>';
                        },
                    ],
                ],
            ]); ?>
        </div>
    <?php endif; ?>

</div>
