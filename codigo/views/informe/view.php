<?php
use yii\helpers\Html;
use yii\widgets\DetailView;
$this->title='Informe financiero';
?>
<h1>Informe financiero</h1>
<p><?= Html::a('Volver',['index'],['class'=>'btn btn-secondary']) ?> <?= Html::a('Exportar CSV',['exportar','id'=>$model->id],['class'=>'btn btn-success']) ?></p>
<?= DetailView::widget(['model'=>$model,'attributes'=>['clasePeriodoNombre','fecha_desde','fecha_hasta','total_ingresos','total_gastos','balance_neto','fecha_generacion']]) ?>
