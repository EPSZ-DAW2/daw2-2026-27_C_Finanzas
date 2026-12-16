<?php

use app\models\Consejo;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\ConsejoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaCategorias */

$this->title = 'Consejos financieros';
$this->params['breadcrumbs'][] = $this->title;
$estados = [Consejo::VISIBLE_SI => 'Publicado', Consejo::VISIBLE_NO => 'Borrador'];
?>
<div class="consejo-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-body-secondary">
        Artículos de educación financiera. Solo los publicados aparecen en la portada y en el
        <?= Html::a('listado público de consejos', ['publicos']) ?>.
    </p>

    <p>
        <?= Html::a('Nuevo consejo', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?= $this->render('_search', ['model' => $searchModel]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'emptyText' => 'No hay consejos que coincidan con la búsqueda.',
        'columns' => [
            [
                'attribute' => 'titulo',
                'format' => 'raw',
                'value' => function (Consejo $model) {
                    return Html::a(Html::encode($model->titulo), ['view', 'id' => $model->id])
                        . '<div class="small text-body-secondary">' . Html::encode($model->getExtracto(90)) . '</div>';
                },
            ],
            [
                'attribute' => 'categoria',
                'filter' => $listaCategorias,
            ],
            [
                'attribute' => 'visible',
                'label' => 'Estado',
                'filter' => $estados,
                'format' => 'raw',
                'value' => function (Consejo $model) use ($estados) {
                    $clase = $model->visible ? 'text-bg-success' : 'text-bg-secondary';
                    return '<span class="badge ' . $clase . '">' . $estados[(int) $model->visible] . '</span>';
                },
            ],
            [
                'attribute' => 'fecha_publicacion',
                'format' => 'datetime',
                'filter' => false,
            ],
            [
                'label' => 'Autor',
                'value' => function (Consejo $model) {
                    return $model->getNombreAutor();
                },
            ],
            [
                'class' => ActionColumn::class,
                'template' => '{publicar} {view} {update} {delete}',
                'contentOptions' => ['class' => 'text-nowrap'],
                'urlCreator' => function ($action, Consejo $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
                'buttons' => [
                    'publicar' => function ($url, Consejo $model) {
                        $texto = $model->visible ? 'Retirar' : 'Publicar';
                        return Html::a($texto, $url, [
                            'class' => 'btn btn-sm ' . ($model->visible ? 'btn-outline-secondary' : 'btn-outline-success'),
                            'title' => $model->visible ? 'Pasar a borrador' : 'Publicar en el portal',
                            'data' => ['method' => 'post'],
                        ]);
                    },
                ],
            ],
        ],
    ]); ?>

</div>
