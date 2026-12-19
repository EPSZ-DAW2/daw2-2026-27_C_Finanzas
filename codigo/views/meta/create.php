<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Meta $model */
/** @var array<int, string> $gruposGestionables */
/** @var array<int, string> $cuentasAutorizadas */

$this->title = 'Nueva meta de ahorro';
$this->params['breadcrumbs'][] = ['label' => 'Metas de ahorro', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="meta-create">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <div class="card">
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'gruposGestionables' => $gruposGestionables,
                'cuentasAutorizadas' => $cuentasAutorizadas,
            ]) ?>
        </div>
    </div>
</div>
