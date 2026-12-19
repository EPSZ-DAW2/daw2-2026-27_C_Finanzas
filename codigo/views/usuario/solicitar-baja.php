<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\helpers\Html;

$this->title = 'Solicitar baja de la cuenta';

$this->params['breadcrumbs'][] = [
    'label' => 'Mi Perfil',
    'url' => ['perfil'],
];

$this->params['breadcrumbs'][] = $this->title;

$bajaSolicitada = !empty($model->fecha_baja_solicitada);

?>

<div class="usuario-solicitar-baja cf-form-page">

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
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2"/>
                    <path d="M16 11h6"/>
                </svg>

            </div>

            <div>

                <p class="small fw-semibold text-body-secondary
                          text-uppercase mb-1">
                    Gestión de la cuenta
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Gestiona tu solicitud de baja de Control de Finanzas.
                </p>

            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a('← Volver a mi perfil', ['perfil'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </header>

    <div class="row g-4 align-items-start">

        <!-- GESTIÓN DE LA SOLICITUD -->

        <div class="col-lg-8">

            <section class="card cf-form-page-card border-danger">

                <div class="card-body p-3 p-lg-4">

                    <?php if ($bajaSolicitada): ?>

                        <!-- SOLICITUD YA REGISTRADA -->

                        <div class="cf-form-section-header mb-4">

                            <div class="cf-form-section-icon
                                        bg-warning-subtle text-warning-emphasis"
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
                                    Solicitud pendiente
                                </h2>

                                <p class="cf-form-section-description">
                                    Tu solicitud está pendiente de revisión.
                                </p>

                            </div>

                        </div>

                        <div class="alert alert-warning">

                            <strong>
                                Ya has solicitado la baja de tu cuenta.
                            </strong>

                            <p class="mb-0 mt-2">
                                Fecha de solicitud:
                                <?= Html::encode(
                                    $model->fecha_baja_solicitada
                                ) ?>
                            </p>

                        </div>

                        <p class="text-body-secondary">
                            Un administrador deberá revisar
                            tu solicitud. No necesitas enviarla
                            nuevamente.
                        </p>

                        <div class="cf-form-actions d-flex
                                    justify-content-end
                                    border-top pt-3 mt-4">

                            <?= Html::a('Volver a mi perfil', ['perfil'], [
                                'class' => 'btn btn-outline-secondary',
                            ]) ?>

                        </div>

                    <?php else: ?>

                        <!-- NUEVA SOLICITUD -->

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
                                    Solicitar la baja
                                </h2>

                                <p class="cf-form-section-description">
                                    Revisa la información antes de continuar.
                                </p>

                            </div>

                        </div>

                        <p class="text-body-secondary">
                            Si deseas dejar de utilizar Control
                            de Finanzas, puedes solicitar la baja
                            de tu cuenta.
                        </p>

                        <!-- ADVERTENCIA -->

                        <div class="alert alert-warning mb-4">

                            <div class="d-flex align-items-start gap-3">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                     width="22" height="22"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     class="flex-shrink-0"
                                     aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M12 11v5"/>
                                    <path d="M12 7h.01"/>
                                </svg>

                                <div>

                                    <strong>Antes de continuar</strong>

                                    <p class="mb-0 mt-2">
                                        Esta operación registra una solicitud
                                        que deberá ser revisada por un
                                        administrador. No supone la
                                        eliminación inmediata de tu cuenta.
                                    </p>

                                </div>

                            </div>

                        </div>

                        <!-- CUENTA AFECTADA -->

                        <div class="border rounded-3 p-3 mb-4">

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

                                    <h3 class="h6 fw-semibold mb-1">
                                        Cuenta afectada
                                    </h3>

                                    <p class="small text-body-secondary mb-0">
                                        Datos de la cuenta asociada a la solicitud.
                                    </p>

                                </div>

                            </div>

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <p class="small text-body-secondary mb-1">
                                        Usuario
                                    </p>

                                    <p class="fw-semibold text-break mb-0">
                                        <?= Html::encode($model->nick) ?>
                                    </p>

                                </div>

                                <div class="col-md-6">

                                    <p class="small text-body-secondary mb-1">
                                        Correo electrónico
                                    </p>

                                    <p class="fw-semibold text-break mb-0">
                                        <?= Html::encode($model->email) ?>
                                    </p>

                                </div>

                            </div>

                        </div>

                        <!-- FORMULARIO DE CONFIRMACIÓN -->

                        <div class="cf-entity-form">

                            <?= Html::beginForm(
                                ['solicitar-baja'],
                                'post'
                            ) ?>

                            <div class="form-check mb-4">

                                <?= Html::checkbox('confirmacion', false, [
                                    'id' => 'confirmacion-baja',
                                    'class' => 'form-check-input',
                                    'value' => '1',
                                    'required' => true,
                                ]) ?>

                                <?= Html::label(
                                    'Confirmo que deseo solicitar la baja de mi cuenta.',
                                    'confirmacion-baja',
                                    ['class' => 'form-check-label']
                                ) ?>

                            </div>

                            <!-- ACCIONES -->

                            <div class="cf-form-actions d-flex flex-wrap
                                        justify-content-end gap-2
                                        border-top pt-3 mt-4">

                                <?= Html::a('Cancelar', ['perfil'], [
                                    'class' => 'btn btn-outline-secondary',
                                ]) ?>

                                <?= Html::submitButton(
                                    'Solicitar baja de mi cuenta',
                                    [
                                        'class' => 'btn btn-danger px-4',
                                        'data-confirm' =>
                                            '¿Confirmas la solicitud de baja?',
                                    ]
                                ) ?>

                            </div>

                            <?= Html::endForm() ?>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </div>

        <!-- INFORMACIÓN COMPLEMENTARIA -->

        <div class="col-lg-4">

            <section class="card cf-form-page-card">

                <div class="card-body p-3 p-lg-4">

                    <div class="cf-form-section-header mb-4">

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
                                <rect x="5" y="4"
                                      width="14" height="17" rx="2"/>
                                <rect x="9" y="2"
                                      width="6" height="4" rx="1"/>
                                <path d="m8 11 1 1 2-2"/>
                                <path d="M13 11h3"/>
                                <path d="m8 16 1 1 2-2"/>
                                <path d="M13 16h3"/>
                            </svg>

                        </div>

                        <div>

                            <h2 class="cf-form-section-title">
                                ¿Qué ocurre después?
                            </h2>

                            <p class="cf-form-section-description">
                                Proceso de revisión administrativa.
                            </p>

                        </div>

                    </div>

                    <ul class="small text-body-secondary ps-3 mb-0">

                        <li class="mb-3">
                            Se registra la fecha de tu solicitud.
                        </li>

                        <li class="mb-3">
                            La operación queda registrada
                            en la auditoría.
                        </li>

                        <li class="mb-3">
                            Tus movimientos financieros
                            no se eliminan automáticamente.
                        </li>

                        <li class="mb-3">
                            Tus pertenencias a grupos
                            se mantienen hasta su revisión.
                        </li>

                        <li>
                            Un administrador deberá revisar
                            la solicitud.
                        </li>

                    </ul>

                </div>

            </section>

        </div>

    </div>

</div>