<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */
/** @var array $listaPadres */

$this->title = 'Editar categoría';
$this->params['breadcrumbs'][] = ['label' => 'Categorías', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->getOldAttribute('nombre'), 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="categoria-update cf-form-page">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.3"/></svg></span>
            <div>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description"><?= Html::encode($model->getOldAttribute('nombre')) ?></p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver a la ficha', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <div class="card cf-form-page-card">
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'listaPadres' => $listaPadres,
            ]) ?>
        </div>
    </div>

</div>
