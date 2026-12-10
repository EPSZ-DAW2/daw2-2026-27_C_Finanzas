<?php

use app\models\Presupuesto;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var yii\widgets\ActiveForm $form */
/** @var array $listaCategorias */
/** @var array $listaGrupos */
?>

<div class="presupuesto-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'categoria_id')->dropDownList($listaCategorias, ['prompt' => '— Selecciona una categoría de gasto —'])
        ->hint('Si eliges una categoría principal, también cuentan los gastos de sus subcategorías.') ?>

    <?php if ($model->isNewRecord): ?>
        <?= $form->field($model, 'grupo_id')->dropDownList($listaGrupos, ['prompt' => 'Personal (solo para mí)'])
            ->label('Ámbito')
            ->hint('Para un presupuesto compartido, elige uno de los grupos que gestionas.') ?>
    <?php else: ?>
        <div class="mb-3">
            <label class="form-label">Ámbito</label>
            <input type="text" class="form-control" disabled
                value="<?= Html::encode($model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal') ?>">
            <div class="form-text">El ámbito no se puede cambiar. Si lo necesitas, crea un presupuesto nuevo.</div>
        </div>
    <?php endif; ?>

    <?= $form->field($model, 'importe_limite')->input('number', ['step' => '0.01', 'min' => '0.01']) ?>

    <?= $form->field($model, 'clase_periodo_id')->dropDownList(Presupuesto::getClasesPeriodo()) ?>

    <?= $form->field($model, 'porcentaje_aviso')->input('number', ['min' => 1, 'max' => 100])
        ->hint('Se avisará cuando el gasto llegue a este porcentaje del límite.') ?>

    <div class="row">
        <div class="col-md-6"><?= $form->field($model, 'fecha_inicio')->input('date') ?></div>
        <div class="col-md-6"><?= $form->field($model, 'fecha_fin')->input('date')->hint('Déjalo vacío si no tiene fin.') ?></div>
    </div>

    <?= $form->field($model, 'activo')->checkbox() ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
