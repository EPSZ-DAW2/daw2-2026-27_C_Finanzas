<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use app\models\Usuario;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Mi Perfil';
$this->params['breadcrumbs'][] = $this->title;

$nombre = $model->nombreCompleto ?: $model->nick;

$iniciales = mb_strtoupper(
    mb_substr(trim($model->nombre ?? ''), 0, 1)
    . mb_substr(trim($model->apellidos ?? ''), 0, 1)
);

if ($iniciales === '') {
    $iniciales = mb_strtoupper(mb_substr($model->nick, 0, 2));
}

$roles = Yii::$app->authManager->getRolesByUser(
    (string) $model->id
);

$etiquetasRoles = [
    'normal' => 'Usuario normal',
    'gestor' => 'Gestor',
    'admin' => 'Administrador',
    'sysadmin' => 'Administrador del sistema',
];

$nombresRoles = [];

foreach ($roles as $rol) {
    $nombresRoles[] = $etiquetasRoles[$rol->name] ?? $rol->name;
}

$textoRoles = $nombresRoles
    ? implode(', ', $nombresRoles)
    : 'Sin rol asignado';

$bajaSolicitada = !empty($model->fecha_baja_solicitada);

$opcionesDetalle = [
    'class' => 'table table-borderless align-middle mb-0',
];

?>

<div class="usuario-perfil cf-form-page">

    <!-- CABECERA CORPORATIVA -->

    <header class="cf-form-page-header">

        <div class="cf-form-page-heading">

            <div class="cf-form-page-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="26" height="26"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
                </svg>
            </div>

            <div>

                <p class="small fw-semibold text-body-secondary
                          text-uppercase mb-1">
                    Mi cuenta
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Consulta y gestiona tus datos personales
                    y la seguridad de tu cuenta.
                </p>

            </div>

        </div>

    </header>

    <!-- INFORMACIÓN PRINCIPAL -->

    <section class="card cf-form-page-card mb-4">

        <div class="card-body p-3 p-lg-4 d-flex flex-wrap
                    align-items-center gap-3">

            <div class="rounded-circle text-white
                        d-flex align-items-center
                        justify-content-center
                        fs-3 fw-bold flex-shrink-0"
                 style="width:80px;height:80px;
                 background-color:var(--cf-ui-sidebar,#064e3b)"
                 aria-hidden="true">

                <?= Html::encode($iniciales) ?>

            </div>

            <div class="flex-grow-1">

                <h2 class="h4 fw-bold mb-1 text-break">
                    <?= Html::encode($nombre) ?>
                </h2>

                <p class="text-body-secondary mb-2">
                    <?= Html::encode('@' . $model->nick) ?>
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2">

                    <?php if ($bajaSolicitada): ?>

                        <span class="badge text-bg-warning">
                            Baja solicitada
                        </span>

                    <?php else: ?>

                        <span class="badge text-bg-success">
                            Cuenta activa
                        </span>

                    <?php endif; ?>

                    <span class="small text-body-secondary">
                        <?= Html::encode($textoRoles) ?>
                    </span>

                </div>

            </div>

            <?= Html::a('Editar perfil', ['editar-perfil'], [
                'class' => 'btn login-btn text-white fw-semibold px-4',
            ]) ?>

        </div>

    </section>

    <!-- AVISO DE BAJA PENDIENTE -->

    <?php if ($bajaSolicitada): ?>

        <div class="alert alert-warning mb-4">

            <div class="d-flex align-items-start gap-3">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="24" height="24"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     class="flex-shrink-0"
                     aria-hidden="true">
                    <path d="M12 3 2 21h20L12 3z"/>
                    <path d="M12 9v5"/>
                    <path d="M12 17h.01"/>
                </svg>

                <div>

                    <strong>Solicitud de baja pendiente</strong>

                    <p class="mb-0 mt-1">
                        Has solicitado la baja de tu cuenta.
                        Un administrador deberá revisar tu solicitud.
                        Tus datos todavía se conservan.
                    </p>

                </div>

            </div>

        </div>

    <?php endif; ?>

    <div class="row g-4 mb-4">

        <!-- DATOS PERSONALES -->

        <div class="col-lg-6">

            <section class="card cf-form-page-card h-100">

                <div class="card-body p-3 p-lg-4
                            d-flex flex-column">

                    <div class="cf-form-section-header mb-3">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="cf-form-section-title">
                                Datos personales
                            </h2>

                            <p class="cf-form-section-description">
                                Información asociada a tu cuenta.
                            </p>

                        </div>

                    </div>

                    <div class="table-responsive">

                        <?= DetailView::widget([
                            'model' => $model,
                            'options' => $opcionesDetalle,
                            'attributes' => [
                                'nombre',
                                [
                                    'attribute' => 'apellidos',
                                    'value' => $model->apellidos
                                        ?: 'No especificados',
                                ],
                                'nick:text:Nombre de usuario',
                                'email:text:Correo electrónico',
                            ],
                        ]) ?>

                    </div>

                    <div class="mt-auto pt-3">

                        <?= Html::a(
                            'Modificar datos personales',
                            ['editar-perfil'],
                            [
                                'class' => 'btn btn-outline-secondary',
                            ]
                        ) ?>

                    </div>

                </div>

            </section>

        </div>

        <!-- SEGURIDAD Y ACCESO -->

        <div class="col-lg-6">

            <section class="card cf-form-page-card h-100">

                <div class="card-body p-3 p-lg-4
                            d-flex flex-column">

                    <div class="cf-form-section-header mb-3">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 width="22" height="22"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="cf-form-section-title">
                                Seguridad y acceso
                            </h2>

                            <p class="cf-form-section-description">
                                Consulta el estado de seguridad de tu cuenta.
                            </p>

                        </div>

                    </div>

                    <div class="table-responsive">

                        <?= DetailView::widget([
                            'model' => $model,
                            'options' => $opcionesDetalle,
                            'attributes' => [
                                [
                                    'label' => 'Rol asignado',
                                    'value' => $textoRoles,
                                ],
                                [
                                    'label' => 'Confirmación',
                                    'value' =>
                                        (int) $model->confirmado
                                        === Usuario::CONFIRMADO_SI
                                            ? 'Cuenta confirmada'
                                            : 'Pendiente',
                                ],
                                [
                                    'label' => 'Estado de acceso',
                                    'value' => $model->estadoBloqueoNombre,
                                ],
                                [
                                    'label' => 'Contraseña',
                                    'value' => '••••••••',
                                ],
                            ],
                        ]) ?>

                    </div>

                    <div class="mt-auto pt-3">

                        <?= Html::a(
                            'Cambiar contraseña',
                            ['cambiar-password'],
                            [
                                'class' => 'btn btn-outline-secondary',
                            ]
                        ) ?>

                    </div>

                </div>

            </section>

        </div>

    </div>

    <!-- ACTIVIDAD DE LA CUENTA -->

    <section class="card cf-form-page-card mb-4">

        <div class="card-body p-3 p-lg-4">

            <div class="cf-form-section-header mb-3">

                <div class="cf-form-section-icon"
                     aria-hidden="true">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="22" height="22"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 6v6l4 2"/>
                    </svg>

                </div>

                <div>

                    <h2 class="cf-form-section-title">
                        Actividad de la cuenta
                    </h2>

                    <p class="cf-form-section-description">
                        Información sobre tu registro y tus accesos.
                    </p>

                </div>

            </div>

            <div class="table-responsive">

                <?= DetailView::widget([
                    'model' => $model,
                    'options' => $opcionesDetalle,
                    'attributes' => [
                        [
                            'attribute' => 'fecha_registro',
                            'value' => $model->fecha_registro
                                ?: 'Sin fecha registrada',
                        ],
                        [
                            'attribute' => 'fecha_acceso',
                            'value' => $model->fecha_acceso
                                ?: 'Sin accesos registrados',
                        ],
                        [
                            'attribute' => 'fecha_baja_solicitada',
                            'value' => $model->fecha_baja_solicitada
                                ?: 'Sin solicitud de baja',
                        ],
                    ],
                ]) ?>

            </div>

        </div>

    </section>

    <!-- SOLICITUD DE BAJA -->

    <section class="card cf-form-page-card border-danger mb-4">

        <div class="card-body p-3 p-lg-4">

            <div class="cf-form-section-header mb-3">

                <div class="cf-form-section-icon
                            bg-danger-subtle text-danger"
                     aria-hidden="true">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="22" height="22"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.7"
                         stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M12 3 2 21h20L12 3z"/>
                        <path d="M12 9v5"/>
                        <path d="M12 17h.01"/>
                    </svg>

                </div>

                <div>

                    <h2 class="cf-form-section-title text-danger">
                        Baja de la cuenta
                    </h2>

                    <p class="cf-form-section-description">
                        Gestión de la solicitud de baja.
                    </p>

                </div>

            </div>

            <?php if ($bajaSolicitada): ?>

                <p class="text-body-secondary mb-0">
                    Ya existe una solicitud de baja pendiente.
                    No necesitas realizar otra solicitud.
                </p>

            <?php else: ?>

                <p class="text-body-secondary mb-3">
                    Si deseas dejar de utilizar Control de Finanzas,
                    puedes solicitar la baja de tu cuenta.
                    Esta operación requiere revisión administrativa
                    y no elimina inmediatamente tus datos.
                </p>

                <?= Html::a(
                    'Solicitar baja de mi cuenta',
                    ['solicitar-baja'],
                    [
                        'class' => 'btn btn-outline-danger',
                    ]
                ) ?>

            <?php endif; ?>

        </div>

    </section>

</div>