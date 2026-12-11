<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Registro $model */
/** @var app\models\Usuario|null $usuario */

$this->title = 'Registro #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Registro de actividad', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="registro-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            'fecha_registro:datetime',
            [
                'label' => 'Tipo',
                'value' => $model->getClaseLogNombre(),
            ],
            'modulo',
            'texto:ntext',
            [
                'label' => 'Usuario',
                'value' => $usuario ? ($usuario->nick . ' (' . $usuario->email . ')') : '(sistema o invitado)',
            ],
            'ip',
            'browser:ntext',
        ],
    ]) ?>

    <p><?= Html::a('Volver', ['index'], ['class' => 'btn btn-outline-secondary']) ?></p>

</div>
