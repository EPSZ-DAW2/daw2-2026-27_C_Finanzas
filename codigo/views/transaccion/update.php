<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Transaccion $model */
/** @var app\models\TransaccionEtiquetasForm $etiquetasForm */
/** @var app\models\TransaccionRecibosForm $recibosForm */

$this->title = 'Editar movimiento: ' . $model->descripcion;

$this->params['breadcrumbs'][] = [
    'label' => 'Mis movimientos',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = [
    'label' => $model->descripcion,
    'url' => ['view', 'id' => $model->id],
];

$this->params['breadcrumbs'][] = 'Editar';
?>

<div class="transaccion-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">
        Modifica los datos del movimiento seleccionado.
        Su propietario y ámbito no se pueden cambiar.
    </p>

    <?= $this->render('_form', [
        'model' => $model,
        'etiquetasForm' => $etiquetasForm,
        'recibosForm' => $recibosForm,
    ]) ?>

</div>
