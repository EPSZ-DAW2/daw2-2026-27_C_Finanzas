<?php

use app\models\GrupoMiembro;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Grupo $grupo */
/** @var app\models\InvitacionForm $model */

$this->title = 'Invitar al grupo: ' . $grupo->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $grupo->nombre, 'url' => ['view', 'id' => $grupo->id]];
$this->params['breadcrumbs'][] = 'Invitar';
?>
<div class="grupo-invitar">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">La persona verá la invitación en "Mis invitaciones" y podrá aceptarla o rechazarla.</p>

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'usuario')->textInput(['placeholder' => 'Ej: carlos@finanzas.test o carlos']) ?>

    <?= $form->field($model, 'permiso')->dropDownList(GrupoMiembro::getClasesPermiso())
        ->hint('Solo lectura: ve los datos. Colaborador: además añade movimientos. Gestor: además invita y gestiona miembros.') ?>

    <div class="form-group">
        <?= Html::submitButton('Enviar invitación', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['view', 'id' => $grupo->id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
