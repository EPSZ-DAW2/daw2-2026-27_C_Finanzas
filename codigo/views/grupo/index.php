<?php

use app\models\Grupo;
use app\models\GrupoMiembro;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\GrupoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Mis grupos';
$this->params['breadcrumbs'][] = $this->title;
$esSysadmin = Yii::$app->user->can('sysadmin');
?>
<div class="grupo-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <?php
    $pendientes = GrupoMiembro::find()->where([
        'usuario_id' => Yii::$app->user->id,
        'clase_estado_id' => GrupoMiembro::ESTADO_INVITADO,
    ])->count();
    ?>
    <p>
        <?php if (Yii::$app->user->can('gestor')): ?>
            <?= Html::a('Nuevo grupo', ['create'], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
        <?= Html::a('Mis invitaciones' . ($pendientes > 0 ? ' <span class="badge bg-danger">' . $pendientes . '</span>' : ''),
            ['invitaciones'], ['class' => 'btn btn-outline-primary']) ?>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'emptyText' => 'Todavía no perteneces a ningún grupo.',
        'columns' => [
            'nombre',
            'descripcion:ntext',
            'divisa',
            [
                'attribute' => 'gestor_usuario_id',
                'label' => 'Responsable',
                'filter' => false,
                'value' => function (Grupo $model) {
                    return $model->gestorUsuario ? $model->gestorUsuario->nick : '-';
                },
            ],
            [
                'label' => 'Mi permiso',
                'value' => function (Grupo $model) {
                    $permiso = GrupoMiembro::permisoEnGrupo($model->id);
                    return $permiso ? GrupoMiembro::getClasesPermiso()[$permiso] : '-';
                },
            ],
            [
                'class' => ActionColumn::class,
                'urlCreator' => function ($action, Grupo $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
                'visibleButtons' => [
                    'update' => function (Grupo $model) use ($esSysadmin) {
                        return $esSysadmin || $model->puedeGestionarlo();
                    },
                    'delete' => function (Grupo $model) use ($esSysadmin) {
                        return $esSysadmin || $model->esResponsable();
                    },
                ],
            ],
        ],
    ]); ?>

</div>
