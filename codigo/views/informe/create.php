<?php

use app\models\{Informe, Grupo, C4Acceso};
use yii\bootstrap5\ActiveForm;
use yii\helpers\{Html, ArrayHelper};

/** @var yii\web\View $this */
/** @var app\models\Informe $model */

$this->title = 'Generar informe';
$this->params['breadcrumbs'][] = ['label' => 'Informes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$grupos = ArrayHelper::map(Grupo::find()->where(['id' => C4Acceso::grupos(Yii::$app->user->id)])->orderBy(['nombre' => SORT_ASC])->all(), 'id', 'nombre');

// Los periodos automáticos se calculan en el servidor a partir de la fecha de referencia.
$this->registerJs(<<<JS
function actualizarPeriodoC4() {
    const personalizado = $('#informe-clase_periodo_id').val() === 'P';
    $('#informe-fin-personalizado').toggle(personalizado);
    $('#informe-fecha_hasta').prop('disabled', !personalizado).prop('required', personalizado);
    $('#informe-etiqueta-desde').text(personalizado ? 'Fecha desde' : 'Fecha de referencia');
}
actualizarPeriodoC4();
$('#informe-clase_periodo_id').on('change', actualizarPeriodoC4);
JS);
?>
<div class="informe-create">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">Consulta ingresos, gastos y balance de un periodo.</p>
        </div>
        <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?php
    // Validación en servidor: la fecha final automática se normaliza antes de comparar fechas.
    $form = ActiveForm::begin(['enableClientValidation' => false]);
    ?>
    <?= $form->errorSummary($model, ['class' => 'alert alert-danger']) ?>
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <h2 class="h5 mb-3">Ámbito y periodo</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <?= $form->field($model, 'grupo_id')->dropDownList($grupos, ['prompt' => 'Personal'])
                        ->label('Ámbito')->hint('Selecciona tus datos personales o un grupo al que perteneces.') ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'clase_periodo_id')->dropDownList(Informe::getClasesPeriodo()) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'fecha_desde')->input('date', ['required' => true])
                        ->label('Fecha de referencia', ['id' => 'informe-etiqueta-desde']) ?>
                </div>
                <div id="informe-fin-personalizado" class="col-md-6">
                    <?= $form->field($model, 'fecha_hasta')->input('date') ?>
                </div>
            </div>
            <p class="small text-body-secondary mb-0">
                Los periodos mensual, trimestral y anual abarcan el periodo natural completo de la fecha elegida.
                Selecciona «Personalizado» para indicar ambas fechas.
            </p>
        </div>
    </section>
    <div class="d-flex gap-2 flex-wrap">
        <?= Html::submitButton('Generar informe', ['class' => 'btn btn-finanzas']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
