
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

<div class="usuario-solicitar-baja py-4">

    <!-- CABECERA -->

    <header class="d-flex flex-wrap justify-content-between
                   align-items-center gap-3 mb-4">

        <div>

            <p class="small fw-semibold text-body-secondary
                      text-uppercase mb-2">
                Gestión de la cuenta
            </p>

            <h1 class="h2 fw-bold mb-2">
                <?= Html::encode($this->title) ?>
            </h1>

            <p class="text-body-secondary mb-0">
                Gestiona tu solicitud de baja de Control de Finanzas.
            </p>

        </div>

        <?= Html::a('← Volver a mi perfil', ['perfil'], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>

    </header>

    <div class="row g-4">

        <div class="col-lg-8">

            <section class="card shadow-sm border-danger rounded-3">

                <div class="card-body p-4">

                    <?php if ($bajaSolicitada): ?>

                        <h2 class="h5 fw-bold mb-3">
                            Solicitud pendiente
                        </h2>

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

                        <?= Html::a('Volver a mi perfil', ['perfil'], [
                            'class' => 'btn btn-outline-secondary',
                        ]) ?>

                    <?php else: ?>

                        <h2 class="h5 fw-bold text-danger mb-3">
                            Solicitar la baja
                        </h2>

                        <p class="text-body-secondary">
                            Si deseas dejar de utilizar Control
                            de Finanzas, puedes solicitar la baja
                            de tu cuenta.
                        </p>

                        <div class="alert alert-warning mb-4">

                            <strong>Antes de continuar</strong>

                            <p class="mb-0 mt-2">
                                Esta operación registra una solicitud
                                que deberá ser revisada por un
                                administrador. No supone la
                                eliminación inmediata de tu cuenta.
                            </p>

                        </div>

                        <div class="border rounded-3 p-3 mb-4">

                            <h3 class="h6 fw-semibold">
                                Cuenta afectada
                            </h3>

                            <p class="mb-1">
                                <strong>Usuario:</strong>
                                <?= Html::encode($model->nick) ?>
                            </p>

                            <p class="mb-0">
                                <strong>Correo electrónico:</strong>
                                <?= Html::encode($model->email) ?>
                            </p>

                        </div>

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

                        <div class="d-flex flex-wrap gap-2">

                            <?= Html::submitButton(
                                'Solicitar baja de mi cuenta',
                                [
                                    'class' => 'btn btn-danger px-4',
                                    'data-confirm' =>
                                        '¿Confirmas la solicitud de baja?',
                                ]
                            ) ?>

                            <?= Html::a('Cancelar', ['perfil'], [
                                'class' => 'btn btn-outline-secondary',
                            ]) ?>

                        </div>

                        <?= Html::endForm() ?>

                    <?php endif; ?>

                </div>

            </section>

        </div>

        <!-- INFORMACIÓN COMPLEMENTARIA -->

        <div class="col-lg-4">

            <section class="card shadow-sm rounded-3">

                <div class="card-body p-4">

                    <h2 class="h5 fw-bold mb-3">
                        ¿Qué ocurre después?
                    </h2>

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
