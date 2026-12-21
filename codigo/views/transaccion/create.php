<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Transaccion $model */
/** @var app\models\TransaccionEtiquetasForm $etiquetasForm */
/** @var app\models\TransaccionRecibosForm $recibosForm */

$this->title = 'Registrar movimiento';

$this->params['breadcrumbs'][] = [
    'label' => 'Mis movimientos',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = $this->title;
?>

<div class="transaccion-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">
        Registra un nuevo ingreso o gasto personal o compartido.
    </p>

    <?= $this->render('_form', [
        'model' => $model,
        'etiquetasForm' => $etiquetasForm,
        'recibosForm' => $recibosForm,
    ]) ?>

</div>
