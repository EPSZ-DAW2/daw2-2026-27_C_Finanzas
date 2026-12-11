<?php

use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */

$this->title = 'Copias de seguridad';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="copia-seguridad-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">
        Cada copia es un archivo .sql con toda la base de datos (estructura y datos).
        Se guardan en el servidor, fuera de la carpeta pública.
    </p>

    <p>
        <?= Html::a('Crear copia ahora', ['crear'], [
            'class' => 'btn btn-success',
            'data' => ['method' => 'post'],
        ]) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => '',
        'emptyText' => 'Todavía no hay ninguna copia.',
        'columns' => [
            [
                'label' => 'Archivo',
                'value' => 'nombre',
            ],
            [
                'label' => 'Fecha',
                'value' => 'fecha',
            ],
            [
                'label' => 'Tamaño',
                'value' => function ($c) {
                    return Yii::$app->formatter->asShortSize($c['tamano']);
                },
            ],
            [
                'label' => '',
                'format' => 'raw',
                'value' => function ($c) {
                    return Html::a('Descargar', ['descargar', 'archivo' => $c['nombre']], ['class' => 'btn btn-sm btn-outline-primary'])
                        . ' ' .
                        Html::a('Borrar', ['borrar', 'archivo' => $c['nombre']], [
                            'class' => 'btn btn-sm btn-outline-danger',
                            'data' => ['method' => 'post', 'confirm' => '¿Borrar esta copia?'],
                        ]);
                },
            ],
        ],
    ]) ?>

</div>
