<?php
use yii\helpers\Html;
use yii\grid\GridView;
$this->title='Vencimientos';
?>
<h1><?= Html::encode($this->title) ?></h1>
<p><?= Html::a('Nuevo vencimiento',['create'],['class'=>'btn btn-success']) ?></p>
<?= GridView::widget(['dataProvider'=>$dataProvider,'filterModel'=>$searchModel,'columns'=>['concepto','importe','fecha_vencimiento',['attribute'=>'pagado','format'=>'boolean','filter'=>[0=>'Pendiente',1=>'Pagado']],['class'=>\yii\grid\ActionColumn::class,'template'=>'{view}']]]) ?>
