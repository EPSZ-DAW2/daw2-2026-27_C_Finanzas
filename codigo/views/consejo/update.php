<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */
/** @var array $listaCategorias */

$tituloOriginal = (string) ($model->getOldAttribute('titulo') ?: $model->titulo);

$this->title = 'Editar consejo';
$this->params['breadcrumbs'][] = ['label' => 'Consejos financieros', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $tituloOriginal, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="consejo-update cf-form-page cf-consejo-ui">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
            </span>
            <div>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description"><?= Html::encode($tituloOriginal) ?></p>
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
            <?= $this->render('_form', [
                'model' => $model,
                'listaCategorias' => $listaCategorias,
            ]) ?>
        </div>
    </div>

</div>
