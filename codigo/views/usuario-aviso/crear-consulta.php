<?php

use app\models\UsuarioAviso;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\UsuarioAviso $model */

$this->title = 'Enviar consulta o incidencia';
$this->params['breadcrumbs'][] = ['label' => 'Bandeja de avisos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="usuario-aviso-crear-consulta">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('Volver a la bandeja', ['index'], ['class' => 'btn btn-secondary']) ?>
    </div>

    <div class="card">
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>

                <?= $form->field($model, 'clase_aviso_id')->dropDownList([
                    UsuarioAviso::CLASE_CONSULTA => 'Consulta',
                    UsuarioAviso::CLASE_INCIDENCIA => 'Incidencia',
                ]) ?>

                <?= $form->field($model, 'titulo')->textInput([
                    'maxlength' => 100,
                    'placeholder' => 'Resumen breve de la consulta o incidencia',
                ]) ?>

                <?= $form->field($model, 'texto')->textarea([
                    'rows' => 5,
                    'placeholder' => 'Describe qué necesitas o qué problema has encontrado...',
                ]) ?>

                <div class="d-flex gap-2">
                    <?= Html::submitButton('Enviar al equipo de administración', ['class' => 'btn btn-primary']) ?>
                    <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>

</div>
