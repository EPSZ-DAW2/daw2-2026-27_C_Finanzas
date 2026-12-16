<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */
/** @var array $listaCategorias */

$this->title = 'Editar consejo: ' . $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Consejos financieros', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->titulo, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="consejo-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
        'listaCategorias' => $listaCategorias,
    ]) ?>

</div>
