<?php

use app\models\Presupuesto;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var array $listaCategorias */
/** @var array $listaGrupos */

// Campo con un texto pegado a la derecha (€ o %).
$conSufijo = function ($sufijo) {
    return ['template' => "{label}\n<div class=\"input-group\">{input}<span class=\"input-group-text\">$sufijo</span></div>\n{hint}\n{error}"];
};
?>
<div class="presupuesto-form">

    <?php $form = ActiveForm::begin(); ?>

    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3">Qué quieres controlar</h2>

    <div class="row g-3">
        <div class="col-md-6">
            <?= $form->field($model, 'categoria_id')
                ->dropDownList($listaCategorias, ['prompt' => 'Selecciona una categoría de gasto'])
                ->hint('Si eliges una categoría principal, también cuentan sus subcategorías.') ?>
        </div>
        <div class="col-md-6">
            <?php if ($model->isNewRecord): ?>
                <?= $form->field($model, 'grupo_id')
                    ->dropDownList($listaGrupos, ['prompt' => 'Personal (solo para mí)'])
                    ->label('Ámbito')
                    ->hint('Para un presupuesto compartido, elige uno de los grupos que gestionas.') ?>
            <?php else: ?>
                <div class="mb-3">
                    <label class="control-label">Ámbito</label>
                    <input type="text" class="form-control" readonly
                           value="<?= Html::encode($model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal') ?>">
                    <div class="form-text">El ámbito no se puede cambiar. Si lo necesitas, crea un presupuesto nuevo.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mt-4 mb-3">Límite y aviso</h2>

    <div class="row g-3">
        <div class="col-sm-6 col-md-4">
            <?= $form->field($model, 'importe_limite', $conSufijo('€'))
                ->input('number', ['step' => '0.01', 'min' => '0.01', 'placeholder' => '0,00']) ?>
        </div>
        <div class="col-sm-6 col-md-4">
            <?= $form->field($model, 'clase_periodo_id')->dropDownList(Presupuesto::getClasesPeriodo()) ?>
        </div>
        <div class="col-sm-6 col-md-4">
            <?= $form->field($model, 'porcentaje_aviso', $conSufijo('%'))
                ->input('number', ['min' => 1, 'max' => 100])
                ->hint('Te avisaremos al llegar a este % del límite.') ?>
        </div>
    </div>

    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mt-4 mb-3">Vigencia</h2>

    <div class="row g-3">
        <div class="col-sm-6 col-md-4">
            <?= $form->field($model, 'fecha_inicio')->input('date') ?>
        </div>
        <div class="col-sm-6 col-md-4">
            <?= $form->field($model, 'fecha_fin')->input('date')->hint('Déjalo vacío si no tiene fin.') ?>
        </div>
        <div class="col-md-4 d-flex align-items-center">
            <?= $form->field($model, 'activo', ['options' => ['class' => 'form-check form-switch mb-3']])
                ->checkbox(['class' => 'form-check-input', 'role' => 'switch'], false)
                ->label(null, ['class' => 'form-check-label']) ?>
        </div>
    </div>

    <div class="d-flex gap-2 flex-wrap border-top pt-3 mt-2">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
        <?= Html::a('Cancelar', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
