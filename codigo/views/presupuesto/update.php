<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var array $listaCategorias */
/** @var array $listaGrupos */

$nombre = $model->categoria ? $model->categoria->nombre : ('#' . $model->id);
$this->title = 'Editar presupuesto';
$this->params['breadcrumbs'][] = ['label' => 'Presupuestos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $nombre, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="presupuesto-update">

    <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="text-body-secondary mb-4">
        <?= Html::encode($nombre) ?> · <?= Html::encode($model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal') ?>
    </p>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?= $this->render('_form', [
                'model' => $model,
                'listaCategorias' => $listaCategorias,
                'listaGrupos' => $listaGrupos,
            ]) ?>
        </div>
    </div>

</div>
