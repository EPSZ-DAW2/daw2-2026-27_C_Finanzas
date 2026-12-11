<?php

use app\models\Configuracion;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Configuración';
$this->params['breadcrumbs'][] = $this->title;
$esSysadmin = Yii::$app->user->can('sysadmin');
?>
<div class="configuracion-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">Parámetros generales de la aplicación. Si un parámetro no existe, se usa su valor por defecto.</p>

    <?php if ($esSysadmin): ?>
        <p><?= Html::a('Nuevo parámetro', ['create'], ['class' => 'btn btn-success']) ?></p>
    <?php endif; ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'No hay parámetros guardados; se usan los valores por defecto.',
        'columns' => [
            'variable',
            [
                'attribute' => 'valor',
                'value' => function (Configuracion $m) {
                    $tipo = Configuracion::getTiposConocidos()[$m->variable] ?? null;
                    if ($tipo === Configuracion::TIPO_BOOLEANO) {
                        return $m->valor === '1' ? 'Sí (1)' : 'No (0)';
                    }
                    return $m->valor;
                },
            ],
            'descripcion:ntext',
            [
                'class' => ActionColumn::class,
                'template' => '{update} {delete}',
                'urlCreator' => function ($action, Configuracion $m) {
                    return Url::toRoute([$action, 'variable' => $m->variable]);
                },
                'visibleButtons' => [
                    'delete' => $esSysadmin,
                ],
            ],
        ],
    ]) ?>

</div>
