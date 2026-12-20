
<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAviso $model */
/** @var bool $esDestinatario */

$this->title = $model->titulo ?: 'Detalle de aviso';
$this->params['breadcrumbs'][] = [
    'label' => 'Bandeja de avisos',
    'url' => ['index'],
];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="usuario-aviso-view cf-form-page cf-aviso-detail">

    <!-- CABECERA CORPORATIVA -->

    <header class="cf-form-page-header">

        <div class="cf-form-page-heading">

            <div class="cf-form-page-icon" aria-hidden="true">

                <svg width="26" height="26" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M18 8a6 6 0 0 0-12 0
                             c0 7-3 7-3 9h18
                             c0-2-3-2-3-9"/>

                    <path d="M10 21h4"/>

                </svg>

            </div>

            <div class="cf-aviso-detail-heading">

                <p class="small text-uppercase fw-semibold
                          text-body-secondary mb-1">
                    Comunicación
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <div class="d-flex flex-wrap gap-2 mt-2">

                    <span class="badge <?= Html::encode($model->getClaseBadge()) ?>">
                        <?= Html::encode($model->getClaseAvisoNombre()) ?>
                    </span>

                    <?php if ($model->esLeido()): ?>

                        <span class="badge bg-secondary">
                            Leído
                        </span>

                    <?php else: ?>

                        <span class="badge bg-danger">
                            No leído
                        </span>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- ACCIONES ORIGINALES -->

        <div class="cf-form-page-actions d-flex flex-wrap gap-2">

            <?= Html::a(
                'Volver a la bandeja',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>

            <?php if ($esDestinatario && !$model->esLeido()): ?>

                <?= Html::a(
                    'Marcar como leído',
                    ['marcar-leido', 'id' => $model->id],
                    [
                        'class' => 'btn btn-success',
                        'data' => [
                            'method' => 'post',
                            'params' => ['volver' => 'view'],
                        ],
                    ]
                ) ?>

            <?php elseif ($esDestinatario && $model->esLeido()): ?>

                <?= Html::a(
                    'Marcar como no leído',
                    ['marcar-no-leido', 'id' => $model->id],
                    [
                        'class' => 'btn btn-outline-secondary',
                        'data' => [
                            'method' => 'post',
                            'params' => ['volver' => 'view'],
                        ],
                    ]
                ) ?>

            <?php endif; ?>

        </div>

    </header>

    <!-- CONTENIDO PRINCIPAL -->

    <div class="row g-4 align-items-start">

        <!-- MENSAJE DEL AVISO -->

        <div class="col-12 col-xl-8">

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
                                Contenido del aviso
                            </h2>

                            <p class="small text-body-secondary mb-0">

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

        </div>

        <!-- INFORMACIÓN DEL AVISO -->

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
                                Información del aviso
                            </h2>

                            <p class="small text-body-secondary mb-0">
                                Datos, estado y elementos relacionados.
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

                            [
                                'label' => 'Remitente',

                                'value' => $model->origenUsuario
                                    ? $model->origenUsuario->nick
                                    : 'Sistema',
                            ],

                            [
                                'label' => 'Ámbito',

                                'value' => $model->grupo
                                    ? 'Grupo: ' . $model->grupo->nombre
                                    : 'Personal',
                            ],

                            [
                                'label' => 'Estado de lectura',
                                'format' => 'raw',

                                'value' => $model->esLeido()

                                    ? Html::tag(
                                        'span',
                                        Html::encode(
                                            'Leído el '
                                            . Yii::$app->formatter->asDatetime(
                                                $model->fecha_lectura,
                                                'php:d/m/Y H:i'
                                            )
                                        ),
                                        ['class' => 'badge bg-secondary']
                                    )

                                    : Html::tag(
                                        'span',
                                        'No leído',
                                        ['class' => 'badge bg-danger']
                                    ),
                            ],

                            [
                                'label' => 'Estado de gestión',

                                'visible' =>
                                    $model->esConsultaOIncidenciaAdmin(),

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
                                        'Pendiente de revisión por administración',
                                        [
                                            'class' =>
                                                'badge cf-aviso-detail-pending',
                                        ]
                                    ),
                            ],

                            [
                                'label' => 'Presupuesto relacionado',

                                'visible' =>
                                    $model->presupuesto_id !== null,

                                'format' => 'raw',

                                'value' => $model->presupuesto_id !== null

                                    ? Html::a(
                                        'Ver presupuesto #'
                                            . (int) $model->presupuesto_id,
                                        [
                                            '/presupuesto/view',
                                            'id' => $model->presupuesto_id,
                                        ],
                                        [
                                            'class' =>
                                                'btn btn-sm btn-outline-primary',
                                        ]
                                    )

                                    : null,
                            ],

                            [
                                'label' => 'Vencimiento relacionado',

                                'visible' =>
                                    $model->vencimiento_id !== null,

                                'format' => 'raw',

                                'value' => $model->vencimiento_id !== null

                                    ? Html::a(
                                        'Ver vencimiento #'
                                            . (int) $model->vencimiento_id,
                                        [
                                            '/vencimiento/view',
                                            'id' => $model->vencimiento_id,
                                        ],
                                        [
                                            'class' =>
                                                'btn btn-sm btn-outline-primary',
                                        ]
                                    )

                                    : null,
                            ],

                            [
                                'label' => 'Meta relacionada',

                                'visible' =>
                                    $model->meta_id !== null,

                                'format' => 'raw',

                                'value' => $model->meta_id !== null

                                    ? Html::a(
                                        'Ver meta #'
                                            . (int) $model->meta_id,
                                        [
                                            '/meta/view',
                                            'id' => $model->meta_id,
                                        ],
                                        [
                                            'class' =>
                                                'btn btn-sm btn-outline-primary',
                                        ]
                                    )

                                    : null,
                            ],

                        ],
                    ]) ?>

                </div>

            </section>

        </div>

    </div>

</div>
