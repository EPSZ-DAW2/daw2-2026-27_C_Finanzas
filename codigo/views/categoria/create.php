<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */
/** @var array $listaPadres */

$this->title = 'Nueva categoría';
$this->params['breadcrumbs'][] = ['label' => 'Categorías', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="categoria-create">

    <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="text-body-secondary mb-4">La categoría estará disponible para todos los usuarios en sus movimientos y presupuestos.</p>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?= $this->render('_form', [
                'model' => $model,
                'listaPadres' => $listaPadres,
            ]) ?>
        </div>
    </div>

</div>
