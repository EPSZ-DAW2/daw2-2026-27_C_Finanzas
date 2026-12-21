<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Grupo $model */

$this->title = 'Nuevo grupo';
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grupo-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">Al crear el grupo quedarás como su responsable y gestor.</p>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
