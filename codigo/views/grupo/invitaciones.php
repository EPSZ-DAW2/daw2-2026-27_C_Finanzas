<?php

use app\models\GrupoMiembro;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $invitaciones */

$this->title = 'Mis invitaciones';
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="grupo-invitaciones">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= GridView::widget([
        'dataProvider' => $invitaciones,
        'summary' => '',
        'emptyText' => 'No tienes invitaciones pendientes.',
        'columns' => [
            [
                'label' => 'Grupo',
                'value' => function (GrupoMiembro $m) {
                    return $m->grupo ? $m->grupo->nombre : '-';
                },
            ],
            [
                'label' => 'Responsable',
                'value' => function (GrupoMiembro $m) {
                    return ($m->grupo && $m->grupo->gestorUsuario) ? $m->grupo->gestorUsuario->nick : '-';
                },
            ],
            [
                'label' => 'Permiso ofrecido',
                'value' => function (GrupoMiembro $m) {
                    return $m->getClasePermisoNombre();
                },
            ],
            'fecha_invitacion:datetime',
            [
                'label' => '',
                'format' => 'raw',
                'value' => function (GrupoMiembro $m) {
                    return Html::a('Aceptar', ['aceptar', 'id' => $m->id], [
                            'class' => 'btn btn-sm btn-success',
                            'data' => ['method' => 'post'],
                        ]) . ' ' .
                        Html::a('Rechazar', ['rechazar', 'id' => $m->id], [
                            'class' => 'btn btn-sm btn-outline-danger',
                            'data' => ['method' => 'post', 'confirm' => '¿Rechazar esta invitación?'],
                        ]);
                },
            ],
        ],
    ]) ?>

    <p><?= Html::a('Volver a mis grupos', ['index'], ['class' => 'btn btn-outline-secondary']) ?></p>

</div>
