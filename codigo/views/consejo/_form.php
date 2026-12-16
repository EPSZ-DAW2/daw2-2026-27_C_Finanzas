<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */
/** @var yii\widgets\ActiveForm $form */
/** @var array $listaCategorias */

$idLista = 'consejo-categorias-sugeridas';
?>

<div class="consejo-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="row">
        <div class="col-lg-8">
            <?= $form->field($model, 'titulo')->textInput(['maxlength' => true, 'autofocus' => $model->isNewRecord]) ?>
        </div>
        <div class="col-lg-4">
            <?= $form->field($model, 'categoria')
                ->textInput(['maxlength' => true, 'list' => $idLista, 'autocomplete' => 'off'])
                ->hint('Elige una temática sugerida o escribe una nueva.') ?>
            <datalist id="<?= $idLista ?>">
                <?php foreach ($listaCategorias as $categoria): ?>
                    <option value="<?= Html::encode($categoria) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>

    <?= $form->field($model, 'resumen')->textarea(['rows' => 2, 'maxlength' => 500]) ?>

    <?= $form->field($model, 'contenido')->textarea(['rows' => 10]) ?>

    <?= $form->field($model, 'visible')->checkbox() ?>

    <?php if (!$model->isNewRecord): ?>
        <p class="small text-body-secondary">
            La autoría, las fechas de creación, modificación y publicación se registran automáticamente
            y no se pueden editar desde este formulario.
        </p>
    <?php endif; ?>

    <div class="form-group d-flex gap-2 flex-wrap">
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Cancelar', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
