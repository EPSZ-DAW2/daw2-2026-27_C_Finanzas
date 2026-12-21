<?php

use app\models\Configuracion;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Configuracion $model */

$tipo = Configuracion::getTiposConocidos()[$model->variable] ?? null;
?>
<div class="configuracion-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'variable')->textInput(['maxlength' => true, 'readonly' => !$model->isNewRecord]) ?>

    <?php if ($tipo === Configuracion::TIPO_BOOLEANO): ?>
        <?= $form->field($model, 'valor')->dropDownList(['1' => 'Sí (1)', '0' => 'No (0)']) ?>
    <?php elseif ($tipo === Configuracion::TIPO_ENTERO): ?>
        <?= $form->field($model, 'valor')->input('number', ['min' => 1, 'step' => 1]) ?>
    <?php else: ?>
        <?= $form->field($model, 'valor')->textInput() ?>
    <?php endif; ?>

    <?= $form->field($model, 'descripcion')->textarea(['rows' => 3]) ?>

    <div class="form-group">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
