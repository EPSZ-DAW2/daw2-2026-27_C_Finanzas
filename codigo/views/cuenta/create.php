<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cuenta $model */
/** @var array<int, string> $listaGruposGestionables */

$this->title = 'Nueva cuenta';
$this->params['breadcrumbs'][] = ['label' => 'Cuentas y carteras', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="cuenta-create cf-form-page">

    <!-- Cabecera de la página -->
    <div class="cf-form-page-header">

        <div class="cf-form-page-heading">

            <span class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="14" rx="3"/>
                    <path d="M3 10h18"/>
                    <path d="M7 15h4"/>
                </svg>
            </span>

            <div>
                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Configura una cuenta personal o compartida
                    para gestionar tus finanzas.
                </p>
            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24"
                      fill="none" stroke="currentColor"
                      stroke-width="1.8"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      aria-hidden="true">
                    <path d="m12 19-7-7 7-7"/>
                    <path d="M5 12h14"/>
                </svg> Volver al listado',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>

        </div>

    </div>

    <!-- Formulario de creación -->
    <div class="card cf-form-page-card">

        <div class="card-body">

            <?= $this->render('_form', [
                'model' => $model,
                'listaGruposGestionables' => $listaGruposGestionables,
            ]) ?>

        </div>

    </div>

</div>
