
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

<div class="usuario-perfil py-4">

    <!-- CABECERA -->

    <header class="mb-4">

        <p class="small fw-semibold text-body-secondary
                  text-uppercase mb-2">
            Mi cuenta
        </p>

        <h1 class="h2 fw-bold mb-2">
            <?= Html::encode($this->title) ?>
        </h1>

        <p class="text-body-secondary mb-0">
            Consulta y gestiona tus datos personales
            y la seguridad de tu cuenta.
        </p>

    </header>

    <!-- INFORMACIÓN PRINCIPAL -->

    <section class="card shadow-sm rounded-3 mb-4">

        <div class="card-body p-4 d-flex flex-wrap
                    align-items-center gap-3">

            <div class="rounded-circle text-white
                        d-flex align-items-center
                        justify-content-center
                        fs-3 fw-bold flex-shrink-0"
                 style="width:80px;height:80px;
                 background-color:var(--cf-primario-oscuro,#17564A)"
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

                <?php if ($bajaSolicitada): ?>

                    <span class="badge text-bg-warning">
                        Baja solicitada
                    </span>

                <?php else: ?>

                    <span class="badge text-bg-success">
                        Cuenta activa
                    </span>

                <?php endif; ?>

                <span class="small text-body-secondary ms-2">
                    <?= Html::encode($textoRoles) ?>
                </span>

            </div>

            <?= Html::a('Editar perfil', ['editar-perfil'], [
                'class' => 'btn login-btn text-white fw-semibold px-4',
            ]) ?>

        </div>

    </section>

    <!-- AVISO DE BAJA PENDIENTE -->

    <?php if ($bajaSolicitada): ?>

        <div class="alert alert-warning mb-4">

            <strong>Solicitud de baja pendiente</strong>

            <p class="mb-0 mt-1">
                Has solicitado la baja de tu cuenta.
                Un administrador deberá revisar tu solicitud.
                Tus datos todavía se conservan.
            </p>

        </div>

    <?php endif; ?>

    <div class="row g-4 mb-4">

        <!-- DATOS PERSONALES -->

        <div class="col-lg-6">

            <section class="card h-100 shadow-sm rounded-3">

                <div class="card-body p-4">

                    <h2 class="h5 fw-bold mb-2">
                        Datos personales
                    </h2>

                    <p class="small text-body-secondary mb-3">
                        Información asociada a tu cuenta.
                    </p>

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

                    <?= Html::a(
                        'Modificar datos personales',
                        ['editar-perfil'],
                        [
                            'class' => 'btn btn-outline-secondary mt-3',
                        ]
                    ) ?>

                </div>

            </section>

        </div>

        <!-- SEGURIDAD Y ACCESO -->

        <div class="col-lg-6">

            <section class="card h-100 shadow-sm rounded-3">

                <div class="card-body p-4">

                    <h2 class="h5 fw-bold mb-2">
                        Seguridad y acceso
                    </h2>

                    <p class="small text-body-secondary mb-3">
                        Consulta el estado de seguridad de tu cuenta.
                    </p>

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

                    <?= Html::a(
                        'Cambiar contraseña',
                        ['cambiar-password'],
                        [
                            'class' => 'btn btn-outline-secondary mt-3',
                        ]
                    ) ?>

                </div>

            </section>

        </div>

    </div>

    <!-- ACTIVIDAD DE LA CUENTA -->

    <section class="card shadow-sm rounded-3 mb-4">

        <div class="card-body p-4">

            <h2 class="h5 fw-bold mb-2">
                Actividad de la cuenta
            </h2>

            <p class="small text-body-secondary mb-3">
                Información sobre tu registro y tus accesos.
            </p>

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

    </section>

    <!-- SOLICITUD DE BAJA -->

    <section class="card border-danger rounded-3 mb-4">

        <div class="card-body p-4">

            <h2 class="h5 fw-bold text-danger mb-2">
                Baja de la cuenta
            </h2>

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
