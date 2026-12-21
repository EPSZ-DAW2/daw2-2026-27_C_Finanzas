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
<div class="informe-create cf-form-page">
    <header class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <div class="cf-form-page-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 17v-3m4 3v-6m4 6v-4"/>
                </svg>
            </div>
            <div>
                <p class="small text-uppercase fw-semibold text-body-secondary mb-1">Mis finanzas</p>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description">Consulta ingresos, gastos y balance de un periodo.</p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a('Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-12 col-xl-8">
            <section class="card">
                <div class="card-body p-3 p-lg-4">
                    <div class="cf-form-section-header">
                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="var(--cf-ui-surface)"/><circle cx="15" cy="12" r="2" fill="var(--cf-ui-surface)"/><circle cx="9" cy="18" r="2" fill="var(--cf-ui-surface)"/></svg>
                        </div>
                        <div><h2 class="h5 mb-1">Configuración del informe</h2><p class="small text-body-secondary mb-0">Selecciona el ámbito y el periodo de análisis.</p></div>
                    </div>
                    <?php
                    // Validación en servidor: la fecha final automática se normaliza antes de comparar fechas.
                    $form = ActiveForm::begin(['enableClientValidation' => false]);
                    ?>
                    <?= $form->errorSummary($model, ['class' => 'alert alert-danger']) ?>
                    <div class="cf-entity-form">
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
                        <div class="cf-form-note border rounded p-3 mt-3">
                            <h3 class="h6 mb-2">Cálculo automático del periodo</h3>
                            <p class="small text-body-secondary mb-0">Los periodos mensual, trimestral y anual abarcan el periodo natural completo de la fecha elegida. Selecciona «Personalizado» para indicar ambas fechas.</p>
                        </div>
                        <div class="d-flex flex-wrap justify-content-end gap-2 border-top pt-3 mt-4">
                            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                            <?= Html::submitButton('Generar informe', ['class' => 'btn btn-finanzas']) ?>
                        </div>
                    </div>
                    <?php ActiveForm::end(); ?>
                </div>
            </section>
        </div>
        <aside class="col-12 col-xl-4">
            <section class="card mb-3">
                <div class="card-body p-3 p-lg-4">
                    <div class="cf-form-section-header">
                        <div class="cf-form-section-icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h2m4 0h2M8 17h2"/></svg>
                        </div>
                        <div><h2 class="h5 mb-1">Periodos disponibles</h2><p class="small text-body-secondary mb-0">Elige el intervalo que necesitas.</p></div>
                    </div>
                    <div class="border-bottom pb-3 mb-3"><h3 class="h6 mb-1">Mensual</h3><p class="small text-body-secondary mb-0">Un mes natural completo.</p></div>
                    <div class="border-bottom pb-3 mb-3"><h3 class="h6 mb-1">Trimestral</h3><p class="small text-body-secondary mb-0">El trimestre natural de la fecha elegida.</p></div>
                    <div class="border-bottom pb-3 mb-3"><h3 class="h6 mb-1">Anual</h3><p class="small text-body-secondary mb-0">Un año natural completo.</p></div>
                    <div><h3 class="h6 mb-1">Personalizado</h3><p class="small text-body-secondary mb-0">Un intervalo entre dos fechas elegidas.</p></div>
                </div>
            </section>
            <section class="card">
                <div class="card-body p-3 p-lg-4">
                    <h2 class="h5 mb-3">Contenido del informe</h2>
                    <div class="d-flex align-items-center gap-2 mb-3"><span class="importe-ingreso" aria-hidden="true">↑</span><span>Total de ingresos</span></div>
                    <div class="d-flex align-items-center gap-2 mb-3"><span class="importe-gasto" aria-hidden="true">↓</span><span>Total de gastos</span></div>
                    <div class="d-flex align-items-center gap-2 mb-3"><span aria-hidden="true">=</span><span>Balance neto</span></div>
                    <p class="small text-body-secondary border-top pt-3 mb-0">Podrás descargar el informe guardado en formato CSV desde el listado.</p>
                </div>
            </section>
        </aside>
    </div>
</div>
