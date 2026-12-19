
<?php

use app\models\UsuarioAviso;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAviso $model */

$this->title = 'Enviar consulta o incidencia';
$this->params['breadcrumbs'][] = [
    'label' => 'Bandeja de avisos',
    'url' => ['index'],
];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="usuario-aviso-crear-consulta cf-form-page cf-aviso-detail">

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

            <div>

                <p class="small text-uppercase fw-semibold
                          text-body-secondary mb-1">
                    Comunicación
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Contacta con el equipo de administración
                    para resolver dudas o comunicar incidencias.
                </p>

            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a(
                'Volver a la bandeja',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>

        </div>

    </header>

    <!-- CONTENIDO PRINCIPAL -->

    <div class="row g-4 align-items-start">

        <!-- FORMULARIO ORIGINAL -->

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
                                <path d="m22 2-7 20-4-9-9-4Z"/>
                                <path d="M22 2 11 13"/>
                            </svg>

                        </div>

                        <div>
                            <h2 class="h5 mb-1">
                                Nueva comunicación
                            </h2>

                            <p class="small text-body-secondary mb-0">
                                Completa los datos de tu solicitud.
                            </p>
                        </div>

                    </div>

                    <?php $form = ActiveForm::begin(); ?>

                    <div class="cf-entity-form">

                        <?= $form->field($model, 'clase_aviso_id')
                            ->dropDownList([
                                UsuarioAviso::CLASE_CONSULTA => 'Consulta',
                                UsuarioAviso::CLASE_INCIDENCIA => 'Incidencia',
                            ]) ?>

                        <?= $form->field($model, 'titulo')->textInput([
                            'maxlength' => 100,
                            'placeholder' =>
                                'Resumen breve de la consulta o incidencia',
                        ]) ?>

                        <?= $form->field($model, 'texto')->textarea([
                            'rows' => 5,
                            'placeholder' =>
                                'Describe qué necesitas o qué problema has encontrado...',
                        ]) ?>

                        <div class="cf-aviso-detail-actions">

                            <?= Html::a(
                                'Cancelar',
                                ['index'],
                                ['class' => 'btn btn-outline-secondary']
                            ) ?>

                            <?= Html::submitButton(
                                'Enviar al equipo de administración',
                                ['class' => 'btn btn-primary']
                            ) ?>

                        </div>

                    </div>

                    <?php ActiveForm::end(); ?>

                </div>

            </section>

        </div>

        <!-- INFORMACIÓN DE AYUDA -->

        <div class="col-12 col-xl-4">

            <section class="card cf-aviso-detail-card mb-3">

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
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 11v5M12 8h.01"/>
                            </svg>

                        </div>

                        <div>
                            <h2 class="h5 mb-1">
                                Antes de enviar
                            </h2>

                            <p class="small text-body-secondary mb-0">
                                Elige el tipo de comunicación adecuado.
                            </p>
                        </div>

                    </div>

                    <!-- CONSULTA -->

                    <div class="d-flex align-items-start gap-3
                                pb-3 mb-3 border-bottom">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg width="21" height="21"
                                 viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8
                                         8.5 8.5 0 0 1-7.6 4.7
                                         8.4 8.4 0 0 1-3.8-.9L3 21
                                         l1.9-5.7a8.4 8.4 0 0 1-.9-3.8
                                         8.5 8.5 0 0 1 4.7-7.6
                                         8.4 8.4 0 0 1 3.8-.9h.5
                                         a8.5 8.5 0 0 1 8 8z"/>
                            </svg>

                        </div>

                        <div>
                            <h3 class="h6 mb-1">Consulta</h3>

                            <p class="small text-body-secondary mb-0">
                                Para dudas sobre el funcionamiento
                                de la aplicación o sus herramientas.
                            </p>
                        </div>

                    </div>

                    <!-- INCIDENCIA -->

                    <div class="d-flex align-items-start gap-3
                                pb-3 mb-3 border-bottom">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg width="21" height="21"
                                 viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 class="text-warning">
                                <path d="M10.3 4.9 2.7 18
                                         A2 2 0 0 0 4.4 21h15.2
                                         a2 2 0 0 0 1.7-3L13.7 4.9
                                         a2 2 0 0 0-3.4 0Z"/>
                                <path d="M12 9v4M12 17h.01"/>
                            </svg>

                        </div>

                        <div>
                            <h3 class="h6 mb-1">Incidencia</h3>

                            <p class="small text-body-secondary mb-0">
                                Para comunicar errores, problemas
                                técnicos o comportamientos inesperados.
                            </p>
                        </div>

                    </div>

                    <!-- SEGUIMIENTO -->

                    <div class="d-flex align-items-start gap-3">

                        <div class="cf-form-section-icon"
                             aria-hidden="true">

                            <svg width="21" height="21"
                                 viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor"
                                 stroke-width="1.7"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M18 8a6 6 0 0 0-12 0
                                         c0 7-3 7-3 9h18
                                         c0-2-3-2-3-9"/>
                                <path d="M10 21h4"/>
                            </svg>

                        </div>

                        <div>
                            <h3 class="h6 mb-1">Seguimiento</h3>

                            <p class="small text-body-secondary mb-0">
                                Consulta el estado de tu solicitud
                                desde tu bandeja de avisos.
                            </p>
                        </div>

                    </div>

                </div>

            </section>

            <!-- RECOMENDACIÓN DE SEGURIDAD -->

            <div class="cf-aviso-detail-message">

                <div class="d-flex align-items-start gap-3">

                    <div class="cf-form-section-icon"
                         aria-hidden="true">

                        <svg width="23" height="23"
                             viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="1.7"
                             stroke-linecap="round"
                             stroke-linejoin="round">
                            <path d="M12 22s8-4 8-11V5
                                     l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>

                    </div>

                    <div>

                        <h3 class="h6 mb-1">
                            Recomendación de seguridad
                        </h3>

                        <p class="small text-body-secondary mb-0">
                            Evita incluir contraseñas o información
                            financiera sensible en tu mensaje.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>
