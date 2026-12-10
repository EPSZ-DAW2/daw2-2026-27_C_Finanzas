<?php

use app\models\GrupoMiembro;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Grupo $model */
/** @var yii\data\ActiveDataProvider $miembros */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$esSysadmin = Yii::$app->user->can('sysadmin');
$esAdmin = Yii::$app->user->can('admin');
?>
<div class="grupo-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?php if ($esSysadmin || $model->puedeGestionarlo()): ?>
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Invitar', ['invitar', 'id' => $model->id], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
        <?php if ($esSysadmin || $model->esResponsable()): ?>
            <?= Html::a('Borrar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => '¿Seguro que quieres borrar este grupo?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif; ?>
        <?= Html::a('Volver', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'nombre',
            'descripcion:ntext',
            'divisa',
            [
                'attribute' => 'gestor_usuario_id',
                'value' => $model->gestorUsuario ? $model->gestorUsuario->nick : '-',
            ],
            'crea_fecha:datetime',
            'modi_fecha:datetime',
            [
                'attribute' => 'notas_admin',
                'format' => 'ntext',
                'visible' => $esAdmin,
            ],
        ],
    ]) ?>

    <h2 class="h4 mt-4">Integrantes</h2>

    <?= GridView::widget([
        'dataProvider' => $miembros,
        'summary' => '',
        'emptyText' => 'El grupo no tiene integrantes.',
        'columns' => [
            [
                'label' => 'Usuario',
                'value' => function (GrupoMiembro $m) {
                    return $m->usuario ? $m->usuario->nick : '-';
                },
            ],
            [
                'label' => 'Permiso',
                'value' => function (GrupoMiembro $m) {
                    return $m->getClasePermisoNombre();
                },
            ],
            [
                'label' => 'Estado',
                'value' => function (GrupoMiembro $m) {
                    return $m->getClaseEstadoNombre();
                },
            ],
            'fecha_alta:datetime',
        ],
    ]) ?>

</div>
