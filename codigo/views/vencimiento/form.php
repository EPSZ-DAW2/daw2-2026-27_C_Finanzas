<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use app\models\{Cuenta,Categoria,Grupo,C4Acceso,Vencimiento};
use yii\helpers\ArrayHelper;
$this->title=$pago?'Registrar pago':($model->isNewRecord?'Nuevo vencimiento':'Editar vencimiento');
$uid=Yii::$app->user->id;
$cuentas=Cuenta::find()->where(['activa'=>1])->andWhere(C4Acceso::ambito($uid,$pago?['C','G']:['G']))->all();
$opciones=[];
foreach ($cuentas as $cuenta) {
    $opciones[$cuenta->id]=['data-grupo'=>(string)($cuenta->grupo_id ?? '')];
}
$grupoFijo=\yii\helpers\Json::htmlEncode((string)($model->grupo_id ?? ''));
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

?>
<h1><?= Html::encode($this->title) ?></h1>
<?php $f=ActiveForm::begin(); ?>
<?= $f->errorSummary($model) ?>
<?php if(!$pago): ?>
<?= $f->field($model,'concepto')->textInput(['maxlength'=>100]) ?>
<?php if($model->isNewRecord): ?>
<?= $f->field($model,'grupo_id')->dropDownList(ArrayHelper::map(Grupo::find()->where(['id'=>C4Acceso::grupos($uid,['G'])])->all(),'id','nombre'),['prompt'=>'Personal']) ?>
<?php endif; ?>
<?= $f->field($model,'fecha_vencimiento')->input('date') ?>
<?= $f->field($model,'clase_periodicidad_id')->dropDownList(Vencimiento::getClasesPeriodicidad()) ?>
<?= $f->field($model,'dias_aviso')->input('number',['min'=>0,'max'=>255]) ?>
<?php endif; ?>
<?= $f->field($model,'importe')->input('number',['step'=>'0.01','min'=>'0.01']) ?>
<?= $f->field($model,'cuenta_id')->dropDownList(ArrayHelper::map($cuentas,'id','nombre'),['prompt'=>'Sin cuenta prevista','options'=>$opciones]) ?>
<?= $f->field($model,'categoria_id')->dropDownList(ArrayHelper::map(Categoria::find()->where(['activa'=>1,'clase_movimiento_id'=>'G'])->all(),'id','nombre'),['prompt'=>'Sin categoría prevista']) ?>
<?= Html::submitButton($pago?'Confirmar pago':'Guardar',['class'=>'btn btn-success']) ?>
<?php ActiveForm::end(); ?>
