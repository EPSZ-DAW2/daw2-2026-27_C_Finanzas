<?php

use app\models\{Cuenta, Categoria, Grupo, C4Acceso, Vencimiento};
use yii\bootstrap5\ActiveForm;
use yii\helpers\{Html, ArrayHelper, Json};

/** @var yii\web\View $this */
/** @var app\models\Vencimiento $model */
/** @var bool $pago */

$this->title = $pago ? 'Registrar pago' : ($model->isNewRecord ? 'Nuevo vencimiento' : 'Editar vencimiento');
$this->params['breadcrumbs'][] = ['label' => 'Vencimientos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$uid = Yii::$app->user->id;
$cuentas = Cuenta::find()->where(['activa' => 1])
    ->andWhere(C4Acceso::ambito($uid, $pago ? ['C', 'G'] : ['G']))
    ->orderBy(['nombre' => SORT_ASC])->all();
$grupos = ArrayHelper::map(Grupo::find()->where(['id' => C4Acceso::grupos($uid, ['G'])])->orderBy(['nombre' => SORT_ASC])->all(), 'id', 'nombre');
$categorias = ArrayHelper::map(Categoria::find()->where(['activa' => 1, 'clase_movimiento_id' => 'G'])->orderBy(['nombre' => SORT_ASC])->all(), 'id', 'nombre');

// Cada opción lleva el ámbito de su cuenta para filtrar el selector en el navegador.
$opciones = [];
foreach ($cuentas as $cuenta) {
    $opciones[$cuenta->id] = ['data-grupo' => (string) ($cuenta->grupo_id ?? '')];
}
$grupoFijo = Json::htmlEncode((string) ($model->grupo_id ?? ''));

// El servidor vuelve a validar el ámbito: el filtro JavaScript solo facilita el formulario.
$this->registerJs(<<<JS
function filtrarCuentasC4() {
    const grupo = document.getElementById('vencimiento-grupo_id');
    const cuenta = document.getElementById('vencimiento-cuenta_id');
    if (!cuenta) return;
    const ambito = grupo ? grupo.value : $grupoFijo;
    for (const opcion of cuenta.options) {
        const valido = opcion.value === '' || opcion.dataset.grupo === ambito;
        opcion.hidden = !valido;
        opcion.disabled = !valido;
        if (!valido && opcion.selected) cuenta.value = '';
    }
}
filtrarCuentasC4();
$('#vencimiento-grupo_id').on('change', filtrarCuentasC4);
JS);
$volver = $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id];
$ambito = $model->grupo_id === null ? 'Personal' : ($model->grupo->nombre ?? 'Grupo #' . $model->grupo_id);
?>
<div class="vencimiento-form">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1"><?= Html::encode($this->title) ?></h1>
            <?php if ($pago): ?>
                <p class="text-body-secondary mb-0"><?= Html::encode($model->concepto) ?> · <?= Html::encode($ambito) ?></p>
            <?php endif; ?>
        </div>
        <?= Html::a('Volver', $volver, ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php $form = ActiveForm::begin(); ?>
    <?php if ($model->hasErrors()): ?>
        <?= $form->errorSummary($model, ['class' => 'error-summary alert alert-danger', 'role' => 'alert']) ?>
    <?php endif; ?>

    <?php if (!$pago): ?>
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-body p-3 p-md-4">
                <h2 class="h5 mb-3">Datos del vencimiento</h2>
                <div class="row g-3">
                    <div class="col-md-7">
                        <?= $form->field($model, 'concepto')->textInput(['maxlength' => 100, 'placeholder' => 'Ej.: Factura de la luz']) ?>
                    </div>
                    <div class="col-md-5">
                        <?php if ($model->isNewRecord): ?>
                            <?= $form->field($model, 'grupo_id')->dropDownList($grupos, ['prompt' => 'Personal'])->label('Ámbito') ?>
                        <?php else: ?>
                            <div class="mb-3">
                                <label class="form-label" for="vencimiento-ambito">Ámbito</label>
                                <?= Html::textInput('ambito_visual', $ambito, ['id' => 'vencimiento-ambito', 'class' => 'form-control', 'readonly' => true, 'disabled' => true]) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'fecha_vencimiento')->input('date') ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'clase_periodicidad_id')->dropDownList(Vencimiento::getClasesPeriodicidad()) ?>
                    </div>
                    <div class="col-md-4">
                        <?= $form->field($model, 'dias_aviso')->input('number', ['min' => 0, 'max' => 255])->hint('Días antes del vencimiento.') ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <h2 class="h5 mb-3"><?= $pago ? 'Datos del pago' : 'Previsión del gasto' ?></h2>
            <p class="small text-body-secondary mb-3"><?= $pago
                ? 'Se registrará un movimiento de gasto y el vencimiento quedará pagado. Los tres campos son obligatorios.'
                : 'Estos datos pueden dejarse sin definir hasta el momento del pago.' ?></p>
            <div class="row g-3">
                <div class="col-md-4">
                    <?= $form->field($model, 'importe')->input('number', ['step' => '0.01', 'min' => '0.01', 'max' => '9999999999.99', 'required' => $pago])
                        ->label($pago ? 'Importe del pago' : 'Importe previsto') ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'cuenta_id')->dropDownList(ArrayHelper::map($cuentas, 'id', 'nombre'), [
                        'prompt' => $pago ? 'Seleccionar cuenta' : 'Sin cuenta prevista',
                        'options' => $opciones, 'required' => $pago,
                    ]) ?>
                </div>
                <div class="col-md-4">
                    <?= $form->field($model, 'categoria_id')->dropDownList($categorias, [
                        'prompt' => $pago ? 'Seleccionar categoría' : 'Sin categoría prevista',
                        'required' => $pago,
                    ]) ?>
                </div>
            </div>
        </div>
    </section>

    <div class="d-flex gap-2 flex-wrap">
        <?= Html::submitButton($pago ? 'Confirmar pago' : 'Guardar vencimiento', ['class' => 'btn btn-finanzas']) ?>
        <?= Html::a('Cancelar', $volver, ['class' => 'btn btn-outline-secondary']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
