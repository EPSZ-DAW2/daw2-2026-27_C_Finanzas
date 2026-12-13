<?php
use yii\helpers\{Html,ArrayHelper};
use yii\widgets\ActiveForm;
use app\models\{Informe,Grupo,C4Acceso};
$this->title='Generar informe';
?>
<h1>Generar informe</h1>
<?php $f=ActiveForm::begin(); ?>
<?= $f->errorSummary($model) ?>
<?= $f->field($model,'grupo_id')->dropDownList(ArrayHelper::map(Grupo::find()->where(['id'=>C4Acceso::grupos(Yii::$app->user->id)])->all(),'id','nombre'),['prompt'=>'Personal']) ?>
<?= $f->field($model,'clase_periodo_id')->dropDownList(Informe::getClasesPeriodo()) ?>
<?= $f->field($model,'fecha_desde')->input('date') ?>
<?= $f->field($model,'fecha_hasta')->input('date')->hint('Para periodos no personalizados se calcula automáticamente.') ?>
<?= Html::submitButton('Generar',['class'=>'btn btn-success']) ?>
<?php ActiveForm::end(); ?>
