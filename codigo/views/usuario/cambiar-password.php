
<?php

/** @var yii\web\View $this */
/** @var app\models\CambiarPasswordForm $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Cambiar contraseña';

$this->params['breadcrumbs'][] = [
    'label' => 'Mi Perfil',
    'url' => ['perfil'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="usuario-cambiar-password py-4">

    <!-- CABECERA -->

    <header class="d-flex flex-wrap justify-content-between
                   align-items-center gap-3 mb-4">

        <div>

            <p class="small fw-semibold text-body-secondary
                      text-uppercase mb-2">
                Seguridad de la cuenta
            </p>

            <h1 class="h2 fw-bold mb-2">
                <?= Html::encode($this->title) ?>
            </h1>

            <p class="text-body-secondary mb-0">
                Actualiza tu contraseña y protege el acceso
                a tu cuenta.
            </p>

        </div>

        <?= Html::a('← Volver a mi perfil', ['perfil'], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>

    </header>

    <div class="row g-4">

        <!-- FORMULARIO -->

        <div class="col-lg-7">

            <section class="card shadow-sm rounded-3">

                <div class="card-body p-4">

                    <h2 class="h5 fw-bold mb-2">
                        Actualizar contraseña
                    </h2>

                    <p class="small text-body-secondary mb-4">
                        Introduce tu contraseña actual para
                        verificar tu identidad.
                    </p>

                    <?php $form = ActiveForm::begin([
                        'id' => 'cambiar-password-form',
                        'method' => 'post',
                        'action' => ['cambiar-password'],
                    ]); ?>

                    <?= $form->errorSummary($model) ?>

                    <!-- CONTRASEÑA ACTUAL -->

                    <?= $form->field($model, 'passwordActual')
                        ->passwordInput([
                            'value' => '',
                            'autocomplete' => 'current-password',
                            'placeholder' => 'Introduce tu contraseña actual',
                            'autofocus' => true,
                            'class' => 'form-control py-2',
                        ])
                        ->label('Contraseña actual') ?>

                    <hr class="my-4">

                    <!-- NUEVA CONTRASEÑA -->

                    <?= $form->field($model, 'password1')
                        ->passwordInput([
                            'value' => '',
                            'autocomplete' => 'new-password',
                            'placeholder' => 'Introduce tu nueva contraseña',
                            'class' => 'form-control py-2',
                        ])
                        ->label('Nueva contraseña')
                        ->hint('Mínimo 8 caracteres y máximo 72 bytes.') ?>

                    <!-- CONFIRMAR CONTRASEÑA -->

                    <?= $form->field($model, 'password2')
                        ->passwordInput([
                            'value' => '',
                            'autocomplete' => 'new-password',
                            'placeholder' => 'Repite tu nueva contraseña',
                            'class' => 'form-control py-2',
                        ])
                        ->label('Confirmar nueva contraseña') ?>

                    <!-- AVISO -->

                    <div class="alert alert-info small mt-4">

                        <strong>Información de seguridad</strong>

                        <p class="mb-0 mt-1">
                            Después de cambiar la contraseña,
                            deberás iniciar sesión nuevamente
                            con tus nuevas credenciales.
                        </p>

                    </div>

                    <!-- BOTONES -->

                    <div class="d-flex flex-wrap gap-2 mt-4">

                        <?= Html::submitButton(
                            'Cambiar contraseña',
                            [
                                'class' => 'btn login-btn text-white
                                            fw-semibold px-4 py-2',
                            ]
                        ) ?>

                        <?= Html::a('Cancelar', ['perfil'], [
                            'class' => 'btn btn-outline-secondary
                                        px-4 py-2',
                        ]) ?>

                    </div>

                    <?php ActiveForm::end(); ?>

                </div>

            </section>

        </div>

        <!-- RECOMENDACIONES DE SEGURIDAD -->

        <div class="col-lg-5">

            <section class="card shadow-sm rounded-3 mb-4">

                <div class="card-body p-4">

                    <h2 class="h5 fw-bold mb-3">
                        Requisitos de la contraseña
                    </h2>

                    <ul class="text-body-secondary small
                               ps-3 mb-0">

                        <li class="mb-3">
                            Debe tener al menos 8 caracteres.
                        </li>

                        <li class="mb-3">
                            No puede superar los 72 bytes.
                        </li>

                        <li class="mb-3">
                            Debe ser diferente de la contraseña
                            actual.
                        </li>

                        <li>
                            La nueva contraseña y su confirmación
                            deben coincidir.
                        </li>

                    </ul>

                </div>

            </section>

            <section class="card shadow-sm rounded-3">

                <div class="card-body p-4">

                    <h2 class="h5 fw-bold mb-3">
                        Consejos de seguridad
                    </h2>

                    <p class="small text-body-secondary">
                        Utiliza una contraseña larga, única
                        y difícil de adivinar.
                    </p>

                    <p class="small text-body-secondary">
                        Evita reutilizar contraseñas de otras
                        aplicaciones o servicios.
                    </p>

                    <p class="small text-body-secondary mb-0">
                        No compartas tus credenciales.
                        Las contraseñas se almacenan mediante
                        un hash seguro.
                    </p>

                </div>

            </section>

        </div>

    </div>

</div>
