<?php
use yii\helpers\Html;
use yii\grid\GridView;
$this->title='Informes';
?>
<h1>Informes</h1>
<p><?= Html::a('Generar informe',['create'],['class'=>'btn btn-success']) ?></p>
<?= GridView::widget(['dataProvider'=>$dataProvider,'columns'=>['fecha_desde','fecha_hasta','total_ingresos','total_gastos','balance_neto',['class'=>\yii\grid\ActionColumn::class,'template'=>'{view}']]]) ?>
