<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cuenta $model */
/** @var array<int, string> $listaGruposGestionables */

$this->title = 'Editar cuenta: ' . $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Cuentas y carteras', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nombre, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>

<div class="cuenta-update cf-form-page">

    <!-- Cabecera de la página -->
    <div class="cf-form-page-header">

        <div class="cf-form-page-heading">

            <span class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M12 3H5a2 2 0 0 0-2 2v14
                             a2 2 0 0 0 2 2h14
                             a2 2 0 0 0 2-2v-7"/>
                    <path d="m16 3 5 5"/>
                    <path d="m21 3-9 9-1 5 5-1 9-9"/>
                </svg>
            </span>

            <div>
                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Actualiza la información y configuración
                    de tu cuenta.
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
                </svg> Volver al detalle',
                ['view', 'id' => $model->id],
                ['class' => 'btn btn-outline-secondary']
            ) ?>

        </div>

    </div>

    <!-- Formulario de edición -->
    <div class="card cf-form-page-card">

        <div class="card-body">

            <?= $this->render('_form', [
                'model' => $model,
                'listaGruposGestionables' => $listaGruposGestionables,
            ]) ?>

        </div>

    </div>

</div>
