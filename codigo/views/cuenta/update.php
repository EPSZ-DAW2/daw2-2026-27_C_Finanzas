<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cuenta $model */
/** @var array<int, string> $listaGruposGestionables */

$this->title = 'Editar cuenta: ' . $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Cuentas y carteras', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nombre, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="cuenta-update">

    <h1 class="h2 fw-bold mb-3"><?= Html::encode($this->title) ?></h1>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?= $this->render('_form', [
                'model' => $model,
                'listaGruposGestionables' => $listaGruposGestionables,
            ]) ?>
        </div>
    </div>

</div>
