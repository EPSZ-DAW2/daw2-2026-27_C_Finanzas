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
<div class="usuario-aviso-admin cf-avisos cf-form-page">
    <header class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11a8 8 0 0 1-8 8H8l-5 3 1-6a8 8 0 0 1-1-5 9 9 0 0 1 18 0Z"/><path d="M8 9h8M8 13h5"/></svg>
            </span>
            <div>
                <p class="small fw-semibold text-body-secondary text-uppercase mb-1">Administración</p>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description">Solicitudes enviadas por los usuarios al equipo administrador (los avisos personales quedan aislados).</p>
            </div>
        </div>
        <div class="cf-form-page-actions">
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
    </header>

    <div class="alert alert-info mb-4">
        La limpieza de avisos leídos también puede programarse por consola con
        <code>php yii aviso/purgar</code> (retención actual: <strong><?= (int) $diasRetencion ?> días</strong>).
        Las consultas/incidencias sin aceptar, los avisos de vencimientos pendientes y las alertas presupuestarias de periodos vigentes (semanales, mensuales y anuales) quedan protegidos automáticamente.
    </div>

    <section class="card cf-search-panel mb-4">
        <div class="card-body">
            <div class="cf-search-header cf-form-section-header">
                <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/></svg></span>
                <div><h2 class="h5 mb-1">Filtros de búsqueda</h2><p class="text-body-secondary mb-0">Localiza las solicitudes por tipo, estado de gestión o texto.</p></div>
            </div>
            <?php $form = ActiveForm::begin([
                'action' => ['admin'],
                'method' => 'get',
                'options' => ['class' => 'cf-search-form'],
            ]); ?>
            <div class="row g-3">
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
                <div class="col-md-6">
                    <?= $form->field($searchModel, 'q')->textInput(['placeholder' => 'Buscar por título o texto...']) ?>
                </div>
            </div>
            <div class="cf-search-actions d-flex flex-wrap justify-content-end gap-2">
                <?= Html::a('Limpiar', ['admin'], ['class' => 'btn btn-outline-secondary']) ?>
                <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </section>

    <section class="card cf-aviso-table mb-4">
        <div class="card-body">
            <div class="cf-aviso-table-heading cf-form-section-header">
                <span class="cf-form-section-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                <div><h2 class="h5 mb-1">Solicitudes recibidas</h2><p class="text-body-secondary mb-0">Consulta y gestiona las comunicaciones de los usuarios.</p></div>
            </div>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",
                'tableOptions' => ['class' => 'table table-hover align-middle mb-0'],
                'emptyText' => 'No hay consultas ni incidencias con los filtros seleccionados.',
                'columns' => [
                    [
                        'attribute' => 'fecha_aviso',
                        'label' => 'Fecha',
                        'format' => ['datetime', 'php:d/m/Y H:i'],
                        'contentOptions' => ['class' => 'text-nowrap'],
                    ],
                    [
                        'attribute' => 'clase_aviso_id',
                        'label' => 'Tipo',
                        'format' => 'raw',
                        'value' => function (UsuarioAviso $model) {
                            return Html::tag('span', Html::encode($model->getClaseAvisoNombre()), ['class' => 'badge ' . $model->getClaseBadge()]);
                        },
                    ],
                    [
                        'label' => 'Remitente',
                        'contentOptions' => ['class' => 'text-break'],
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
                            return Html::a(Html::encode($model->titulo ?: '(Sin título)'), ['ver-admin', 'id' => $model->id], ['class' => 'cf-aviso-link fw-semibold text-decoration-none text-break']);
                        },
                    ],
                    [
                        'label' => 'Gestión',
                        'format' => 'raw',
                        'value' => function (UsuarioAviso $model) {
                            return $model->esAceptado()
                                ? '<span class="badge bg-success-subtle text-success-emphasis">Aceptada</span>'
                                : '<span class="badge bg-warning-subtle text-warning-emphasis">Pendiente</span>';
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
    </section>
</div>
