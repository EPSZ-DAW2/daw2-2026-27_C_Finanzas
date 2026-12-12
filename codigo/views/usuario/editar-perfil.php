
<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Editar mi perfil';

$this->params['breadcrumbs'][] = [
    'label' => 'Mi Perfil',
    'url' => ['perfil'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="usuario-editar-perfil py-4">

    <!-- CABECERA -->

    <header class="d-flex flex-wrap justify-content-between
                   align-items-center gap-3 mb-4">

        <div>

            <p class="small fw-semibold text-body-secondary
                      text-uppercase mb-2">
                Mi cuenta
            </p>

            <h1 class="h2 fw-bold mb-2">
                <?= Html::encode($this->title) ?>
            </h1>

            <p class="text-body-secondary mb-0">
                Actualiza la información personal de tu cuenta.
            </p>

        </div>

        <?= Html::a('← Volver a mi perfil', ['perfil'], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>

    </header>

    <!-- FORMULARIO -->

    <section class="card shadow-sm rounded-3 mb-4">

        <div class="card-body p-4">

            <h2 class="h5 fw-bold mb-2">
                Datos personales
            </h2>

            <p class="small text-body-secondary mb-4">
                Mantén actualizada la información de tu cuenta.
            </p>

            <?php $form = ActiveForm::begin([
                'id' => 'editar-perfil-form',
                'method' => 'post',
                'action' => ['editar-perfil'],
            ]); ?>

            <?= $form->errorSummary($model) ?>

            <div class="row g-3">

                <!-- NOMBRE -->

                <div class="col-md-6">

                    <?= $form->field($model, 'nombre')
                        ->textInput([
                            'maxlength' => 50,
                            'autocomplete' => 'given-name',
                            'autofocus' => true,
                            'class' => 'form-control py-2',
                        ]) ?>

                </div>

                <!-- APELLIDOS -->

                <div class="col-md-6">

                    <?= $form->field($model, 'apellidos')
                        ->textInput([
                            'maxlength' => 100,
                            'autocomplete' => 'family-name',
                            'class' => 'form-control py-2',
                        ])
                        ->label('Apellidos (opcional)') ?>

                </div>

                <!-- NICK -->

                <div class="col-md-6">

                    <?= $form->field($model, 'nick')
                        ->textInput([
                            'maxlength' => 25,
                            'autocomplete' => 'username',
                            'class' => 'form-control py-2',
                        ])
                        ->label('Nombre de usuario')
                        ->hint('Nombre visible dentro de la aplicación.') ?>

                </div>

                <!-- CORREO ELECTRÓNICO -->

                <div class="col-md-6">

                    <?= $form->field($model, 'email')
                        ->input('email', [
                            'maxlength' => 255,
                            'autocomplete' => 'email',
                            'class' => 'form-control py-2',
                        ])
                        ->hint('Correo utilizado para iniciar sesión.') ?>

                </div>

            </div>

            <!-- INFORMACIÓN DE SEGURIDAD -->

            <div class="alert alert-info small mt-3 mb-4">

                <strong>Información de seguridad</strong>

                <p class="mb-0 mt-1">
                    Tu rol, contraseña y estado de acceso
                    no se modificarán desde este formulario.
                    Si cambias tu correo electrónico, deberás
                    utilizar el nuevo correo en futuros accesos.
                </p>

            </div>

            <!-- BOTONES -->

            <div class="d-flex flex-wrap gap-2">

                <?= Html::submitButton('Guardar cambios', [
                    'class' => 'btn login-btn text-white
                                fw-semibold px-4 py-2',
                ]) ?>

                <?= Html::a('Cancelar', ['perfil'], [
                    'class' => 'btn btn-outline-secondary px-4 py-2',
                ]) ?>

            </div>

            <?php ActiveForm::end(); ?>

        </div>

    </section>

    <!-- SEGURIDAD DE LA CUENTA -->

    <section class="card shadow-sm rounded-3">

        <div class="card-body p-4">

            <h2 class="h5 fw-bold mb-2">
                Seguridad de la cuenta
            </h2>

            <p class="text-body-secondary mb-3">
                Si necesitas actualizar tu contraseña,
                utiliza el formulario específico de seguridad.
            </p>

            <?= Html::a('Cambiar contraseña', ['cambiar-password'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </section>

</div>
