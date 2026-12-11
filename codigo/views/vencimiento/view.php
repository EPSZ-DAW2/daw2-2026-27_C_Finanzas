<?php
use yii\helpers\Html;
use yii\widgets\DetailView;
use app\models\C4Acceso;
$this->title=$model->concepto;
?>
<h1><?= Html::encode($this->title) ?></h1>
<p><?= Html::a('Volver',['index'],['class'=>'btn btn-secondary']) ?>
<?php if(!$model->pagado && C4Acceso::permite($model,Yii::$app->user->id,['G'])): ?>
<?= Html::a('Editar',['update','id'=>$model->id],['class'=>'btn btn-primary']) ?>
<?= Html::a('Eliminar',['delete','id'=>$model->id],['class'=>'btn btn-danger','data'=>['method'=>'post','confirm'=>'¿Eliminar vencimiento?']]) ?>
<?php endif; ?>
<?php if(!$model->pagado && C4Acceso::permite($model,Yii::$app->user->id,['C','G'])): ?>
<?= Html::a('Marcar pagado',['pagar','id'=>$model->id],['class'=>'btn btn-success']) ?>
<?php endif; ?></p>
<?= DetailView::widget(['model'=>$model,'attributes'=>['concepto', ['label'=>'Grupo','value'=>$model->grupo->nombre ?? 'Personal'], ['label'=>'Cuenta','value'=>$model->cuenta->nombre ?? 'Sin cuenta prevista'], ['label'=>'Categoría','value'=>$model->categoria->nombre ?? 'Sin categoría prevista'], 'importe','fecha_vencimiento','clasePeriodicidadNombre','dias_aviso','pagado:boolean','fecha_pago','transaccion_id']]) ?>
