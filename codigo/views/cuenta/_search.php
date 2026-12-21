<?php

use app\models\Cuenta;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\CuentaSearch $model */
/** @var array<string, string> $listaAmbitos */
?>
<div class="cuenta-search cf-search-panel card mb-4">

    <div class="card-body">

        <!-- Cabecera de filtros -->
        <div class="cf-search-header">

            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                    <circle cx="8" cy="7" r="2"
                            fill="currentColor"/>
                    <circle cx="16" cy="12" r="2"
                            fill="currentColor"/>
                    <circle cx="10" cy="17" r="2"
                            fill="currentColor"/>
                </svg>
            </span>

            <div>
                <h2 class="cf-form-section-title">
                    Filtros de búsqueda
                </h2>

                <p class="cf-form-section-description">
                    Encuentra tus cuentas personales y compartidas.
                </p>
            </div>

        </div>

        <?php $form = ActiveForm::begin([
            'action' => ['index'],
            'method' => 'get',
            'options' => ['class' => 'cf-search-form'],
        ]); ?>

        <!-- Campos de búsqueda -->
        <div class="row g-3 align-items-start">

            <!-- Nombre -->
            <div class="col-12 col-md-6 col-xl-4">

                <?= $form->field($model, 'nombre', [
                    'options' => ['class' => 'mb-0'],
                ])
                    ->textInput([
                        'placeholder' => 'Buscar por nombre…',
                        'class' => 'form-control',
                    ])
                    ->label('Nombre', [
                        'class' => 'form-label small fw-semibold',
                    ]) ?>

            </div>

            <!-- Tipo de cuenta -->
            <div class="col-12 col-sm-6 col-md-6 col-xl-2">

                <?= $form->field($model, 'clase_cuenta_id', [
                    'options' => ['class' => 'mb-0'],
                ])
                    ->dropDownList(Cuenta::clasesCuenta(), [
                        'prompt' => 'Todos',
                        'class' => 'form-select',
                    ])
                    ->label('Tipo', [
                        'class' => 'form-label small fw-semibold',
                    ]) ?>

            </div>

            <!-- Ámbito -->
            <div class="col-12 col-sm-6 col-md-6 col-xl-3">

                <?= $form->field($model, 'ambito', [
                    'options' => ['class' => 'mb-0'],
                ])
                    ->dropDownList($listaAmbitos, [
                        'prompt' => 'Todos',
                        'class' => 'form-select',
                    ])
                    ->label('Ámbito', [
                        'class' => 'form-label small fw-semibold',
                    ]) ?>

            </div>

            <!-- Estado -->
            <div class="col-12 col-sm-6 col-md-6 col-xl-3">

                <?= $form->field($model, 'activa', [
                    'options' => ['class' => 'mb-0'],
                ])
                    ->dropDownList(Cuenta::getEstadosActiva(), [
                        'prompt' => 'Todos',
                        'class' => 'form-select',
                    ])
                    ->label('Estado', [
                        'class' => 'form-label small fw-semibold',
                    ]) ?>

            </div>

        </div>

        <!-- Acciones de búsqueda -->
        <div class="cf-search-actions">

            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24"
                      fill="none" stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true">
                    <path d="M3 12a9 9 0 1 1 9 9"/>
                    <path d="M3 5v7h7"/>
                </svg> Limpiar',
                ['index'],
                [
                    'class' => 'btn btn-outline-secondary',
                ]
            ) ?>

            <?= Html::submitButton(
                '<svg width="16" height="16" viewBox="0 0 24 24"
                      fill="none" stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-4-4"/>
                </svg> Filtrar',
                [
                    'class' => 'btn btn-finanzas',
                ]
            ) ?>

        </div>

        <?php ActiveForm::end(); ?>

    </div>

</div>
