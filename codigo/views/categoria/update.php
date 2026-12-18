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
<div class="categoria-update">

    <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="text-body-secondary mb-4"><?= Html::encode($model->getOldAttribute('nombre')) ?></p>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?= $this->render('_form', [
                'model' => $model,
                'listaPadres' => $listaPadres,
            ]) ?>
        </div>
    </div>

</div>
