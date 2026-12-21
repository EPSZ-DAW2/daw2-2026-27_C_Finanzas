<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */
/** @var yii\rbac\Role[] $roles */
/** @var bool $puedeGestionar */

use app\models\Usuario;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Detalle del usuario';
$this->params['breadcrumbs'][] = [
    'label' => 'Gestión de usuarios',
    'url' => ['index'],
];
$this->params['breadcrumbs'][] = $model->nick;

// Estados de acceso y solicitudes de baja.
$confirmado = (int) $model->confirmado === Usuario::CONFIRMADO_SI;
$bloqueado = (int) $model->bloqueado !== Usuario::BLOQUEADO_NO;

$bajaAceptada = $model->bajaAceptada;
$bajaPendiente = $model->bajaPendiente;

// Estado principal de la cuenta.
if ($bajaAceptada) {
    $estado = 'Cuenta dada de baja';
    $colorEstado = 'secondary';
} elseif ($bloqueado) {
    $estado = 'Cuenta bloqueada';
    $colorEstado = 'danger';
} else {
    $estado = $confirmado
        ? 'Cuenta activa y confirmada'
        : 'Pendiente de validación';

    $colorEstado = $confirmado ? 'success' : 'warning';
}

$nombre = $model->nombreCompleto ?: $model->nick;

$iniciales = mb_strtoupper(
    mb_substr(trim($model->nombre ?? ''), 0, 1)
    . mb_substr(trim($model->apellidos ?? ''), 0, 1)
);

if ($iniciales === '') {
    $iniciales = mb_strtoupper(mb_substr($model->nick, 0, 2));
}

$etiquetasRoles = [
    'normal' => 'Normal',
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

$opcionesDetalle = [
    'class' => 'table table-borderless align-middle mb-0',
];

// Validar los motivos antes de confirmar la resolución de una baja.
if ($bajaPendiente && $puedeGestionar) {
    $this->registerJs(<<<'JS'
    const formulariosBaja = [
        ['form-aceptar-baja', '¿Aceptar la baja y desactivar esta cuenta?'],
        ['form-rechazar-baja', '¿Rechazar esta solicitud de baja?']
    ];

    formulariosBaja.forEach(function ([id, mensaje]) {
        const formulario = document.getElementById(id);
        if (!formulario) return;

        const motivo = formulario.querySelector('textarea[name="motivo"]');
        if (!motivo) return;

        function validarMotivo() {
            const longitud = Array.from(motivo.value.trim()).length;
            motivo.setCustomValidity(longitud < 1 || longitud > 500
                ? 'Indica un motivo de resolución de 1 a 500 caracteres.'
                : '');
        }

        motivo.addEventListener('input', validarMotivo);
        formulario.addEventListener('submit', function (event) {
            validarMotivo();
            if (!formulario.reportValidity()) {
                event.preventDefault();
                return;
            }
            if (!window.confirm(mensaje)) {
                event.preventDefault();
            }
        });
    });
JS);
}

?>

<div class="usuario-view cf-form-page">

    <!-- CABECERA -->

    <header class="cf-form-page-header">

        <div class="cf-form-page-heading">
            <div class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></svg>
            </div>
            <div>
            <p class="text-body-secondary small fw-semibold mb-2">
                ADMINISTRACIÓN
            </p>

            <h1 class="cf-form-page-title">
                <?= Html::encode($this->title) ?>
            </h1>

            <p class="cf-form-page-description">
                Información y estado de la cuenta.
            </p>
        </div>

        </div>

        <div class="cf-form-page-actions">

            <?php
            // C1: "actuar como" (solo sysadmin, cuentas activas y nunca otro sysadmin).
            $puedeActuarComo = Yii::$app->user->can('sysadmin')
                && !\app\widgets\ActuarComoAviso::activo()
                && (int) $model->id !== (int) Yii::$app->user->id
                && $confirmado && !$bloqueado && !$bajaAceptada
                && !Yii::$app->authManager->checkAccess((string) $model->id, 'sysadmin');
            ?>
            <?php if ($puedeActuarComo): ?>
                <?= Html::beginForm(['/actuar-como/iniciar', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
                <?= Html::submitButton('Actuar como este usuario', [
                    'class' => 'btn btn-outline-primary',
                    'data-confirm' => '¿Usar la aplicación como ' . $model->nick . '? Podrás volver a tu cuenta en cualquier momento.',
                ]) ?>
                <?= Html::endForm() ?>
            <?php endif; ?>

            <?php if ($puedeGestionar && !$bajaAceptada): ?>

                <?= Html::a('Editar usuario', [
                    'update',
                    'id' => $model->id,
                ], [
                    'class' => 'btn login-btn text-white fw-semibold',
                ]) ?>

            <?php endif; ?>

            <?= Html::a('← Volver al listado', ['index'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </header>

    <!-- IDENTIFICACIÓN DEL USUARIO -->

    <section class="card cf-form-page-card mb-4">

        <div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">

            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fs-4 fw-bold flex-shrink-0"
                 style="width:64px;height:64px;background-color:var(--cf-ui-sidebar,#064e3b)"
                 aria-hidden="true">

                <?= Html::encode($iniciales) ?>

            </div>

            <div class="flex-grow-1">

                <h2 class="h4 fw-bold mb-1 text-break">
                    <?= Html::encode($nombre) ?>
                </h2>

                <p class="text-body-secondary mb-2">
                    <?= Html::encode('@' . $model->nick . ' · ID ' . $model->id) ?>
                </p>

                <div class="d-flex flex-wrap gap-2">

                    <span class="badge text-bg-<?= $colorEstado ?>">
                        <?= Html::encode($estado) ?>
                    </span>

                    <?php if ($bajaPendiente): ?>

                        <span class="badge text-bg-warning">
                            Solicitud de baja pendiente
                        </span>

                    <?php endif; ?>

                </div>

            </div>

            <span class="fw-semibold text-break">
                <?= Html::encode($textoRoles) ?>
            </span>

        </div>

    </section>

    <!-- DATOS PERSONALES Y SEGURIDAD -->

    <div class="row g-4 mb-4">

        <div class="col-lg-6">

            <section class="card cf-form-page-card h-100">

                <div class="card-body p-4">

                    <div class="cf-form-section-header mb-3">
                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></svg>
                        </div>
                        <h2 class="cf-form-section-title mb-0">Datos personales</h2>
                    </div>

                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => $opcionesDetalle,
                        'attributes' => [
                            'id',
                            'nombre',
                            'apellidos',
                            'email:text:Correo electrónico',
                            'nick:text:Nombre de usuario',
                        ],
                    ]) ?>

                </div>

            </section>

        </div>

        <div class="col-lg-6">

            <section class="card cf-form-page-card h-100">

                <div class="card-body p-4">

                    <div class="cf-form-section-header mb-3">
                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="m9 12 2 2 4-4"/></svg>
                        </div>
                        <h2 class="cf-form-section-title mb-0">Seguridad y acceso</h2>
                    </div>

                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => $opcionesDetalle,
                        'attributes' => [
                            [
                                'label' => 'Roles asignados',
                                'value' => $textoRoles,
                            ],
                            [
                                'label' => 'Confirmación',
                                'value' => $confirmado
                                    ? 'Confirmada'
                                    : 'Pendiente',
                            ],
                            [
                                'label' => 'Estado de acceso',
                                'value' => $bajaAceptada
                                    ? 'Cuenta dada de baja'
                                    : $model->estadoBloqueoNombre,
                            ],
                            'num_accesos:integer:Intentos fallidos',
                            [
                                'attribute' => 'fecha_bloqueo',
                                'label' => $bajaAceptada
                                    ? 'Fecha de aceptación de baja'
                                    : 'Fecha de bloqueo',
                                'value' => $model->fecha_bloqueo
                                    ?: 'Sin fecha de bloqueo',
                            ],
                            [
                                'attribute' => 'notas_bloqueo',
                                'value' => $model->notas_bloqueo
                                    ?: 'Sin motivo registrado',
                                'format' => 'ntext',
                            ],
                        ],
                    ]) ?>

                </div>

            </section>

        </div>

    </div>

    <!-- INFORMACIÓN DE REGISTRO Y ACTIVIDAD -->

    <section class="card cf-form-page-card mb-4">

        <div class="card-body p-4">

            <div class="cf-form-section-header mb-3">
                <div class="cf-form-section-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </div>
                <h2 class="cf-form-section-title mb-0">Información de registro y actividad</h2>
            </div>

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
                        'value' => $bajaAceptada
                            ? 'Solicitud resuelta: baja aceptada'
                            : ($model->fecha_baja_solicitada
                                ?: 'Sin solicitud pendiente'),
                    ],
                ],
            ]) ?>

        </div>

    </section>

    <!-- GESTIÓN ADMINISTRATIVA DE SOLICITUDES DE BAJA -->

    <?php if ($bajaPendiente || $bajaAceptada): ?>

        <section class="card cf-form-page-card mb-4 <?= $bajaPendiente
            ? 'border-warning'
            : 'border-secondary' ?>">

            <div class="card-body p-4">

                <div class="cf-form-section-header mb-3">
                    <div class="cf-form-section-icon" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3z"/><path d="M12 9v4m0 3h.01"/></svg>
                    </div>
                    <h2 class="cf-form-section-title mb-0">Gestión de solicitud de baja</h2>
                </div>

                <?php if ($bajaAceptada): ?>

                    <!-- BAJA ACEPTADA -->

                    <div class="alert alert-secondary mb-3">

                        <strong>Baja aceptada</strong>

                        <p class="mb-0 mt-2">
                            La cuenta ha sido desactivada
                            administrativamente. Sus datos
                            financieros se conservan.
                        </p>

                    </div>

                    <p class="mb-2">

                        <strong>Fecha de resolución:</strong>

                        <?= Html::encode(
                            $model->fecha_bloqueo
                                ?: 'Sin fecha registrada'
                        ) ?>

                    </p>

                    <p class="text-body-secondary small mb-0">
                        Consulta el registro de auditoría para
                        conocer el motivo de la resolución.
                    </p>

                <?php elseif ($bajaPendiente): ?>

                    <!-- SOLICITUD PENDIENTE -->

                    <div class="alert alert-warning mb-4">

                        <strong>
                            Solicitud pendiente de resolución
                        </strong>

                        <p class="mb-0 mt-2">
                            El usuario ha solicitado la baja
                            de su cuenta. Debe revisarse antes
                            de desactivar su acceso.
                        </p>

                    </div>

                    <p class="mb-2">

                        <strong>Fecha de solicitud:</strong>

                        <?= Html::encode(
                            $model->fecha_baja_solicitada
                        ) ?>

                    </p>

                    <p class="mb-4">

                        <strong>Estado:</strong>

                        <span class="badge text-bg-warning">
                            Pendiente
                        </span>

                    </p>

                    <?php if ($puedeGestionar): ?>

                        <div class="row g-4">

                            <!-- ACEPTAR SOLICITUD -->

                            <div class="col-lg-6">

                                <div class="border rounded-3 p-3 h-100">

                                    <h3 class="h6 fw-bold">
                                        Aceptar solicitud
                                    </h3>

                                    <p class="small text-body-secondary">
                                        Desactiva el acceso del usuario
                                        sin eliminar sus movimientos
                                        ni sus datos financieros.
                                    </p>

                                    <?= Html::beginForm([
                                        'aceptar-baja',
                                        'id' => $model->id,
                                    ], 'post', ['id' => 'form-aceptar-baja']) ?>

                                    <?= Html::label(
                                        'Motivo de la aceptación',
                                        'motivo-aceptacion',
                                        ['class' => 'form-label']
                                    ) ?>

                                    <?= Html::textarea('motivo', '', [
                                        'id' => 'motivo-aceptacion',
                                        'class' => 'form-control mb-3',
                                        'rows' => 3,
                                        'maxlength' => 500,
                                        'required' => true,
                                        'placeholder' =>
                                            'Indica el motivo de la aceptación.',
                                    ]) ?>

                                    <?= Html::submitButton(
                                        'Aceptar baja',
                                        [
                                            'class' => 'btn login-btn text-white',
                                        ]
                                    ) ?>

                                    <?= Html::endForm() ?>

                                </div>

                            </div>

                            <!-- RECHAZAR SOLICITUD -->

                            <div class="col-lg-6">

                                <div class="border rounded-3 p-3 h-100">

                                    <h3 class="h6 fw-bold">
                                        Rechazar solicitud
                                    </h3>

                                    <p class="small text-body-secondary">
                                        Cancela la solicitud de baja
                                        sin modificar el estado de
                                        acceso anterior de la cuenta.
                                    </p>

                                    <?= Html::beginForm([
                                        'rechazar-baja',
                                        'id' => $model->id,
                                    ], 'post', ['id' => 'form-rechazar-baja']) ?>

                                    <?= Html::label(
                                        'Motivo del rechazo',
                                        'motivo-rechazo',
                                        ['class' => 'form-label']
                                    ) ?>

                                    <?= Html::textarea('motivo', '', [
                                        'id' => 'motivo-rechazo',
                                        'class' => 'form-control mb-3',
                                        'rows' => 3,
                                        'maxlength' => 500,
                                        'required' => true,
                                        'placeholder' =>
                                            'Indica el motivo del rechazo.',
                                    ]) ?>

                                    <?= Html::submitButton(
                                        'Rechazar baja',
                                        [
                                            'class' => 'btn btn-outline-danger',
                                        ]
                                    ) ?>

                                    <?= Html::endForm() ?>

                                </div>

                            </div>

                        </div>

                        <p class="small text-body-secondary mt-4 mb-0">
                            Ambas operaciones quedan registradas
                            en la auditoría. Los usuarios con
                            responsabilidades de gestión en grupos
                            deberán resolverlas antes de tramitar
                            su baja.
                        </p>

                    <?php else: ?>

                        <p class="text-body-secondary mb-0">
                            No tienes autorización para resolver
                            la solicitud de esta cuenta.
                        </p>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- ACCIONES ADMINISTRATIVAS -->

    <section class="card cf-form-page-card mb-4">

        <div class="card-body p-4">

            <div class="cf-form-section-header mb-3">
                <div class="cf-form-section-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <h2 class="cf-form-section-title mb-0">Acciones administrativas</h2>
            </div>

            <?php if ($bajaAceptada): ?>

                <div class="alert alert-secondary mb-0">

                    <strong>Cuenta dada de baja.</strong>

                    <p class="mb-0 mt-1">
                        La solicitud de baja ha sido aceptada.
                        Esta cuenta no puede reactivarse mediante
                        un desbloqueo ordinario.
                    </p>

                </div>

            <?php elseif (!$puedeGestionar): ?>

                <p class="text-body-secondary mb-0">
                    Esta cuenta está protegida frente a
                    modificaciones administrativas desde tu sesión.
                </p>

            <?php else: ?>

                <p class="text-body-secondary small">
                    Las operaciones quedan registradas en la
                    auditoría. Confirmar una cuenta no elimina
                    un bloqueo existente.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-3">

                    <?= Html::a('Restablecer credenciales', [
                        'restablecer-password',
                        'id' => $model->id,
                    ], [
                        'class' => 'btn btn-outline-primary',
                    ]) ?>

                    <?php if (!$confirmado): ?>

                        <?= Html::beginForm([
                            'confirmar',
                            'id' => $model->id,
                        ], 'post') ?>

                        <?= Html::submitButton('Confirmar cuenta', [
                            'class' => 'btn login-btn text-white',
                            'data-confirm' => '¿Confirmar esta cuenta?',
                        ]) ?>

                        <?= Html::endForm() ?>

                    <?php endif; ?>

                    <?php if ($bloqueado): ?>

                        <?= Html::beginForm([
                            'desbloquear',
                            'id' => $model->id,
                        ], 'post') ?>

                        <?= Html::submitButton('Desbloquear cuenta', [
                            'class' => 'btn btn-outline-success',
                            'data-confirm' => '¿Desbloquear esta cuenta?',
                        ]) ?>

                        <?= Html::endForm() ?>

                    <?php endif; ?>

                </div>

                <?php if ((int) $model->bloqueado !== Usuario::BLOQUEADO_ADMIN): ?>

                    <div class="border rounded-3 p-3">

                        <h3 class="h6 fw-semibold">
                            Bloqueo administrativo
                        </h3>

                        <?= Html::beginForm([
                            'bloquear',
                            'id' => $model->id,
                        ], 'post') ?>

                        <?= Html::label(
                            'Motivo del bloqueo',
                            'motivo-bloqueo',
                            ['class' => 'form-label']
                        ) ?>

                        <?= Html::textarea('motivo', '', [
                            'id' => 'motivo-bloqueo',
                            'class' => 'form-control mb-3',
                            'rows' => 3,
                            'maxlength' => 500,
                            'required' => true,
                            'placeholder' =>
                                'Indica el motivo del bloqueo (visible para el usuario).',
                        ]) ?>

                        <?= Html::submitButton('Bloquear cuenta', [
                            'class' => 'btn btn-outline-danger',
                            'data-confirm' => '¿Bloquear esta cuenta?',
                        ]) ?>

                        <?= Html::endForm() ?>

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </div>

    </section>

    <?= Html::a('Volver a gestión de usuarios', ['index'], [
        'class' => 'btn login-btn text-white',
    ]) ?>

</div>
