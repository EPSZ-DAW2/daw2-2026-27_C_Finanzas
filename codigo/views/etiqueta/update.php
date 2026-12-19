<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */

$nombreOriginal = (string) ($model->getOldAttribute('nombre') ?: $model->nombre);
$colorSeguro = $model->getColorSeguro();

$this->title = 'Editar etiqueta';
$this->params['breadcrumbs'][] = ['label' => 'Etiquetas', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $nombreOriginal, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="etiqueta-update cf-form-page cf-etiqueta-ui">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/>
                    <circle cx="7.5" cy="7.5" r="1.3"/>
                </svg>
            </span>
            <div>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description d-flex align-items-center flex-wrap gap-2">
                    <span class="cf-etiqueta-dot" style="background-color:<?= Html::encode($colorSeguro) ?>" aria-hidden="true"></span>
                    <span><?= Html::encode($nombreOriginal) ?></span>
                </p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a(
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver a la ficha',
                ['view', 'id' => $model->id],
                ['class' => 'btn btn-outline-secondary']
            ) ?>
        </div>
    </div>

    <div class="card cf-form-page-card">
        <div class="card-body">
            <?= $this->render('_form', ['model' => $model]) ?>
        </div>
    </div>

</div>
