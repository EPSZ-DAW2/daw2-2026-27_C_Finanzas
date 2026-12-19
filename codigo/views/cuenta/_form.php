<?php

use app\models\Cuenta;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cuenta $model */
/** @var array<int, string> $listaGruposGestionables */
?>
<div class="cuenta-form cf-entity-form">

    <?php $form = ActiveForm::begin(); ?>

    <!-- 1. Identificación de la cuenta -->
    <section class="cf-form-section">

        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="14" rx="3"/>
                    <path d="M3 10h18M7 15h4"/>
                </svg>
            </span>

            <div>
                <h2 class="cf-form-section-title">Identificación</h2>
                <p class="cf-form-section-description">
                    Define el nombre y el tipo de cuenta.
                </p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-7">
                <?= $form->field($model, 'nombre')->textInput([
                    'maxlength' => true,
                    'autofocus' => $model->isNewRecord,
                    'placeholder' => 'Ej.: Banco Principal, Efectivo, Cuenta común…',
                ]) ?>
            </div>

            <div class="col-md-5">
                <?= $form->field($model, 'clase_cuenta_id')
                    ->dropDownList(Cuenta::clasesCuenta()) ?>
            </div>
        </div>

    </section>

    <!-- 2. Configuración financiera -->
    <section class="cf-form-section">

        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="15" rx="3"/>
                    <path d="M3 9h18M15 14h6"/>
                    <circle cx="16" cy="14" r=".7"/>
                </svg>
            </span>

            <div>
                <h2 class="cf-form-section-title">
                    Configuración financiera
                </h2>
                <p class="cf-form-section-description">
                    Establece el ámbito y el saldo de partida.
                </p>
            </div>
        </div>

        <div class="row g-3">

            <div class="col-md-6">

                <?php if ($model->isNewRecord): ?>

                    <?php if (!empty($listaGruposGestionables)): ?>

                        <?= $form->field($model, 'grupo_id')
                            ->dropDownList(
                                $listaGruposGestionables,
                                ['prompt' => 'Personal (solo yo)']
                            )
                            ->label('Ámbito (personal o grupo)')
                            ->hint('Solo aparecen los grupos donde tienes permiso de gestor (G).') ?>

                    <?php else: ?>

                        <div class="mb-3">
                            <label class="form-label">Ámbito</label>

                            <input type="text"
                                   class="form-control"
                                   value="Personal (solo yo)"
                                   readonly>

                            <div class="form-text">
                                Para crear una cuenta compartida necesitas
                                permiso de gestor (G) en un grupo.
                            </div>
                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="mb-3">
                        <label class="form-label">Ámbito</label>

                        <input type="text"
                               class="form-control"
                               value="<?= Html::encode($model->getAmbitoNombre()) ?>"
                               readonly>

                        <div class="form-text">
                            El ámbito de la cuenta no se puede cambiar tras
                            su creación para mantener coherentes sus movimientos.
                        </div>
                    </div>

                <?php endif; ?>

            </div>

            <div class="col-md-6">
                <?= $form->field($model, 'saldo_inicial')->input('number', [
                    'step' => '0.01',
                    'placeholder' => '0.00',
                ]) ?>
            </div>

        </div>

    </section>

    <!-- 3. Información adicional -->
    <section class="cf-form-section">

        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="3" width="14" height="18" rx="2"/>
                    <path d="M9 8h6M9 12h6M9 16h4"/>
                </svg>
            </span>

            <div>
                <h2 class="cf-form-section-title">
                    Información adicional
                </h2>
                <p class="cf-form-section-description">
                    Añade una descripción y configura el estado de la cuenta.
                </p>
            </div>
        </div>

        <?= $form->field($model, 'descripcion')->textarea([
            'rows' => 3,
            'placeholder' => 'Notas opcionales sobre la cuenta o entidad…',
        ]) ?>

        <div class="cf-form-state">
            <?= $form->field($model, 'activa')->checkbox() ?>
        </div>

        <?php if (!$model->isNewRecord): ?>

            <div class="cf-form-note">
                <svg width="19" height="19" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5M12 8h.01"/>
                </svg>

                <p class="mb-0">
                    Los datos de auditoría (propietario, creación y
                    modificación) se gestionan automáticamente.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <!-- Acciones del formulario -->
    <div class="cf-form-actions">

        <?= Html::a(
            'Cancelar',
            $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>

        <?= Html::submitButton('Guardar', [
            'class' => 'btn btn-finanzas',
        ]) ?>

    </div>

    <?php ActiveForm::end(); ?>

</div>
