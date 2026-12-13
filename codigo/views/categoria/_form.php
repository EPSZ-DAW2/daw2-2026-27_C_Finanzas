<?php

use app\models\Categoria;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Categoria $model */
/** @var yii\widgets\ActiveForm $form */
/** @var array $listaPadres */

$tieneHijas = !$model->isNewRecord && $model->getHijas()->exists();
?>

<div class="categoria-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'nombre')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'clase_movimiento_id')->dropDownList(Categoria::getClasesMovimiento()) ?>

    <?php if ($tieneHijas): ?>
        <div class="mb-3">
            <label class="form-label">Categoría padre</label>
            <p class="form-text">Es una categoría principal con subcategorías, así que no puede tener categoría padre.</p>
        </div>
    <?php else: ?>
        <?= $form->field($model, 'categoria_id')->dropDownList($listaPadres, ['prompt' => '— Ninguna (categoría principal) —'])
            ->hint('Solo las categorías principales pueden ser padre. Ejemplo: Supermercado → Alimentación.') ?>
    <?php endif; ?>

    <?= $form->field($model, 'descripcion')->textarea(['rows' => 3]) ?>

    <?= $form->field($model, 'color')->input('color', ['style' => 'width:80px;height:40px;padding:2px'])
        ->hint('Color que se usará en las gráficas.') ?>

    <?= $form->field($model, 'icono')->textInput(['maxlength' => true, 'placeholder' => 'Ejemplo: fa-utensils']) ?>

    <?= $form->field($model, 'activa')->checkbox() ?>

    <?= $form->field($model, 'revisada')->checkbox() ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
