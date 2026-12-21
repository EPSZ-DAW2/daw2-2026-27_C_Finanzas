<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\helpers\Html;

$this->title = 'Nuevo usuario';

$this->params['breadcrumbs'][] = [
    'label' => 'Gestión de usuarios',
    'url' => ['index']
];

$this->params['breadcrumbs'][] = $this->title;
?>

<div class="usuario-create cf-form-page">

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
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M19 8v6"/>
                    <path d="M16 11h6"/>
                </svg>
            </div>

            <div>

                <p class="small fw-semibold text-body-secondary
                          text-uppercase mb-1">
                    Administración
                </p>

                <h1 class="cf-form-page-title">
                    <?= Html::encode($this->title) ?>
                </h1>

                <p class="cf-form-page-description">
                    Crea una cuenta desde el panel administrativo.
                </p>

            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a('← Volver al listado', ['index'], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </header>

    <?= $this->render('_form', [
        'model' => $model
    ]) ?>

</div>