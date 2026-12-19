<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAviso $model */

$this->title = $model->titulo ?: 'Gestión de solicitud #' . $model->id;
$this->params['breadcrumbs'][] = [
    'label' => 'Consultas e incidencias',
    'url' => ['admin'],
];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="usuario-aviso-ver-admin cf-form-page cf-aviso-detail">

    <!-- CABECERA CORPORATIVA -->

    <header class="cf-form-page-header">

        <div class="cf-form-page-heading">

            <div class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8
                             8.5 8.5 0 0 1-7.6 4.7
                             8.4 8.4 0 0 1-3.8-.9L3 21
                             l1.9-5.7a8.4 8.4 0 0 1-.9-3.8
                             8.5 8.5 0 0 1 4.7-7.6
                             8.4 8.4 0 0 1 3.8-.9h.5
                             a8.5 8.5 0 0 1 8 8z"/>
                    <path d="M8 10h8M8 14h5"/>
                </svg>
            </div>

            <div class="cf-aviso-detail-heading">

                <p class="small text-uppercase fw-semibold
                          text-body-secondary mb-1">
                    Gestión de solicitud
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <div class="d-flex flex-wrap gap-2 mt-2">

                    <span class="badge <?= Html::encode($model->getClaseBadge()) ?>">
                        <?= Html::encode($model->getClaseAvisoNombre()) ?>
                    </span>

                    <?php if ($model->esAceptado()): ?>

                        <span class="badge cf-aviso-detail-accepted">
                            Aceptada
                        </span>

                    <?php else: ?>

                        <span class="badge cf-aviso-detail-pending">
                            Pendiente
                        </span>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <div class="cf-form-page-actions d-flex flex-wrap gap-2">

            <?= Html::a(
                'Volver al listado',
                ['admin'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>

            <?php if (!$model->esAceptado()): ?>

                <?= Html::a(
                    'Aceptar solicitud',
                    ['aceptar', 'id' => $model->id],
                    [
                        'class' => 'btn btn-success',
                        'data' => ['method' => 'post'],
                    ]
                ) ?>

            <?php endif; ?>

        </div>

    </header>

    <!-- DISTRIBUCIÓN PRINCIPAL -->

    <div class="row g-4 align-items-start">

        <!-- MENSAJE Y RESPUESTA -->

        <div class="col-12 col-xl-8">

            <!-- MENSAJE ORIGINAL -->

            <section class="card cf-aviso-detail-card mb-4">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg width="24" height="24"
                                 viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="3" y="5" width="18"
                                      height="14" rx="2"/>
                                <path d="m3 7 9 6 9-6"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="h5 mb-1">
                                Mensaje recibido
                            </h2>

                            <p class="small text-body-secondary mb-0">

                                Enviada el
                                <?= Yii::$app->formatter->asDatetime(
                                    $model->fecha_aviso,
                                    'php:d/m/Y H:i'
                                ) ?>

                            </p>

                        </div>

                    </div>

                    <div class="cf-aviso-detail-message">

                        <p class="mb-0">
                            <?= nl2br(Html::encode((string) $model->texto)) ?>
                        </p>

                    </div>

                </div>

            </section>

            <!-- FORMULARIO DE RESPUESTA -->

            <section class="card cf-aviso-detail-card mb-4">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg width="24" height="24"
                                 viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="m22 2-7 20-4-9-9-4Z"/>
                                <path d="M22 2 11 13"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="h5 mb-1">
                                Responder al usuario
                            </h2>

                            <p class="small text-body-secondary mb-0">
                                Gestiona la solicitud y envía una respuesta
                                al usuario.
                            </p>

                        </div>

                    </div>

                    <?= Html::beginForm(
                        ['responder', 'id' => $model->id],
                        'post'
                    ) ?>

                    <div class="mb-3">

                        <?= Html::label(
                            'Mensaje de respuesta',
                            'respuesta-texto',
                            ['class' => 'form-label']
                        ) ?>

                        <?= Html::textarea('respuesta', '', [
                            'id' => 'respuesta-texto',
                            'class' => 'form-control',
                            'rows' => 4,
                            'required' => true,
                            'placeholder' =>
                                'Escribe la respuesta que recibirá el usuario en su bandeja de avisos...',
                        ]) ?>

                    </div>

                    <div class="cf-aviso-detail-actions">

                        <?= Html::submitButton(
                            'Enviar respuesta y marcar gestionada',
                            ['class' => 'btn btn-primary']
                        ) ?>

                    </div>

                    <?= Html::endForm() ?>

                </div>

            </section>

        </div>

        <!-- INFORMACIÓN DE GESTIÓN -->

        <div class="col-12 col-xl-4">

            <section class="card cf-aviso-detail-card mb-4">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg width="24" height="24"
                                 viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <rect x="8" y="3" width="8"
                                      height="4" rx="1"/>
                                <path d="M16 5h3a2 2 0 0 1 2 2v13
                                         a2 2 0 0 1-2 2H5
                                         a2 2 0 0 1-2-2V7
                                         a2 2 0 0 1 2-2h3"/>
                                <path d="M8 12h8M8 16h8"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="h5 mb-1">
                                Información de gestión
                            </h2>

                            <p class="small text-body-secondary mb-0">
                                Datos y estado de la solicitud.
                            </p>

                        </div>

                    </div>

                    <?= DetailView::widget([
                        'model' => $model,

                        'options' => [
                            'class' =>
                                'table cf-aviso-detail-table mb-0',
                        ],

                        'attributes' => [

                            'id',

                            [
                                'label' => 'Remitente',

                                'value' => $model->origenUsuario
                                    ? $model->origenUsuario->nick
                                        . ' ('
                                        . $model->origenUsuario->email
                                        . ')'
                                    : 'Usuario no disponible',
                            ],

                            [
                                'label' => 'Estado de gestión',
                                'format' => 'raw',

                                'value' => $model->esAceptado()

                                    ? Html::tag(
                                        'span',
                                        Html::encode(
                                            'Aceptada el '
                                            . Yii::$app->formatter->asDatetime(
                                                $model->fecha_aceptado,
                                                'php:d/m/Y H:i'
                                            )
                                        ),
                                        [
                                            'class' =>
                                                'badge cf-aviso-detail-accepted',
                                        ]
                                    )

                                    : Html::tag(
                                        'span',
                                        'Pendiente',
                                        [
                                            'class' =>
                                                'badge cf-aviso-detail-pending',
                                        ]
                                    ),
                            ],

                            [
                                'label' => 'Fecha de revisión',

                                'value' => $model->fecha_lectura

                                    ? Yii::$app->formatter->asDatetime(
                                        $model->fecha_lectura,
                                        'php:d/m/Y H:i'
                                    )

                                    : 'Pendiente',
                            ],

                        ],
                    ]) ?>

                </div>

            </section>

        </div>

    </div>

</div>