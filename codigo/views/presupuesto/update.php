<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var array $listaCategorias */
/** @var array $listaGrupos */

$nombre = $model->categoria ? $model->categoria->nombre : ('#' . $model->id);
$this->title = 'Editar presupuesto: ' . $nombre;
$this->params['breadcrumbs'][] = ['label' => 'Presupuestos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $nombre, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="presupuesto-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
        'listaCategorias' => $listaCategorias,
        'listaGrupos' => $listaGrupos,
    ]) ?>

</div>
