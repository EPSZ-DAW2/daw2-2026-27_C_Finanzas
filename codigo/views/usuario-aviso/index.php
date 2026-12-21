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
/** @var int $pendientesRevision */

$this->title = 'Bandeja de avisos';
$this->params['breadcrumbs'][] = $this->title;
$totalEnviadas = $enviadasProvider->getTotalCount();
?>
<div class="usuario-aviso-index cf-avisos cf-form-page">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span>
            <div>
            <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
            <p class="cf-form-page-description">
                Alertas de vencimientos, presupuestos, metas y respuestas de administración.
                <span class="badge <?= $noLeidos > 0 ? 'bg-danger' : 'bg-success' ?> ms-1">
                    <?= (int) $noLeidos ?> sin leer
                </span>
            </p>
            </div>
        </div>
        <div class="cf-form-page-actions">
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

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="cf-aviso-kpi cf-aviso-kpi-primary">
                <span>Avisos sin leer</span>
                <strong><?= (int) $noLeidos ?></strong>
                <small>Pendientes de lectura</small>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="cf-aviso-kpi">
                <span>Comunicaciones enviadas</span>
                <strong><?= (int) $totalEnviadas ?></strong>
                <small>Consultas e incidencias</small>
            </div>
        </div>
        <?php if (isset($pendientesRevision)): ?>
            <div class="col-12 col-md-4">
                <div class="cf-aviso-kpi cf-aviso-kpi-pending">
                    <span>Pendientes de revisión</span>
                    <strong><?= (int) $pendientesRevision ?></strong>
                    <small>Sin aceptar por administración</small>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card cf-search-panel mb-4">
        <div class="card-body">
            <div class="cf-search-header cf-form-section-header">
                <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2" fill="currentColor"/><circle cx="16" cy="12" r="2" fill="currentColor"/><circle cx="10" cy="18" r="2" fill="currentColor"/></svg></span>
                <div><h2 class="h5 mb-1">Filtros de búsqueda</h2><p class="text-body-secondary mb-0">Encuentra tus avisos y notificaciones.</p></div>
            </div>
            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['class' => 'cf-search-form'],
            ]); ?>
                <div class="row g-3">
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
                <div class="col-md-6">
                    <?= $form->field($searchModel, 'q')->textInput(['placeholder' => 'Buscar por título o mensaje...']) ?>
                </div>
                </div>
                <div class="cf-search-actions">
                    <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                    <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <section class="card cf-aviso-table mb-4">
        <div class="card-body">
            <div class="cf-aviso-table-heading"><h2 class="h5 mb-1">Avisos recibidos</h2><p class="text-body-secondary mb-0">Alertas financieras y notificaciones personales.</p></div>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
        'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
        'emptyText' => 'No tienes avisos en tu bandeja con los filtros actuales.',
        'rowOptions' => function (UsuarioAviso $model) {
            return $model->esLeido() ? [] : ['class' => 'cf-aviso-unread fw-semibold'];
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
                    return Html::a($titulo, ['view', 'id' => $model->id], ['class' => 'cf-aviso-link text-decoration-none d-block'])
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
                    } else {
                        $botones .= Html::a('Marcar no leído', ['marcar-no-leido', 'id' => $model->id], [
                            'class' => 'btn btn-sm btn-outline-secondary',
                            'data' => ['method' => 'post'],
                        ]);
                    }
                    return $botones;
                },
            ],
        ],
    ]); ?>

        </div>
    </section>

    <?php if ($totalEnviadas > 0): ?>
        <section class="card cf-aviso-table">
            <div class="card-body">
            <div class="cf-aviso-table-heading"><h2 class="h5 mb-1">Mis consultas e incidencias enviadas</h2><p class="text-body-secondary mb-0">Seguimiento de tus comunicaciones con administración.</p></div>
            <?= GridView::widget([
                'dataProvider' => $enviadasProvider,
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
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
                            return Html::a(Html::encode($model->titulo ?: '(Sin título)'), ['view', 'id' => $model->id], ['class' => 'cf-aviso-link']);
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
        </section>
    <?php endif; ?>

</div>
