<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\helpers\Html;

$this->title = 'Editar usuario';

$this->params['breadcrumbs'][] = [
    'label' => 'Gestión de usuarios',
    'url' => ['index']
];

$this->params['breadcrumbs'][] = [
    'label' => $model->nick,
    'url' => ['view', 'id' => $model->id]
];

$this->params['breadcrumbs'][] = $this->title;
?>

<div class="usuario-update cf-form-page">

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
                    <path d="M2 21v-2a4 4 0 0 1 4-4h5"/>
                    <path d="m16 13 3 3"/>
                    <path d="m14 21 1-4 5-5a2.1 2.1 0 0 1 3 3l-5 5-4 1z"/>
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
                    Modifica los datos personales de
                    <?= Html::encode($model->nick) ?>.
                </p>

            </div>

        </div>

        <div class="cf-form-page-actions">

            <?= Html::a('← Volver a la ficha', [
                'view', 'id' => $model->id
            ], [
                'class' => 'btn btn-outline-secondary',
            ]) ?>

        </div>

    </header>

    <?= $this->render('_form', [
        'model' => $model
    ]) ?>

</div>