<?php

use yii\helpers\Html;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var app\models\TransaccionSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var bool $accesoGlobal */

$this->title = $accesoGlobal
    ? 'Transacciones del sistema'
    : 'Mis movimientos';

$this->params['breadcrumbs'][] = $this->title;
?>

<div class="transaccion-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">
        Consulta y gestiona tus ingresos y gastos personales
        y compartidos.
    </p>

    <?php if ($accesoGlobal): ?>
        <div class="alert alert-warning">
            Estás consultando los movimientos del sistema
            mediante acceso global de sysadmin.
        </div>
    <?php endif; ?>

    <p>
        <?= Html::a(
            'Registrar movimiento',
            ['create'],
            ['class' => 'btn btn-success']
        ) ?>
    </p>

    <?= $this->render('_search', [
        'model' => $searchModel,
        'accesoGlobal' => $accesoGlobal,
    ]) ?>

    <div class="table-responsive mt-4">

        <?= GridView::widget([
            'dataProvider' => $dataProvider,

            'summary' => 'Mostrando {begin}-{end} de {totalCount} movimientos.',

            'emptyText' => 'No se han encontrado movimientos.',

            'tableOptions' => [
                'class' => 'table table-striped table-bordered align-middle',
            ],

            'columns' => [
                [
                    'attribute' => 'fecha',
                    'label' => 'Fecha',
                ],

                [
                    'attribute' => 'descripcion',
                    'label' => 'Descripción',
                    'format' => 'text',
                ],

                [
                    'attribute' => 'clase_movimiento_id',
                    'label' => 'Tipo',
                    'format' => 'raw',
                    'value' => function ($model) {
                        $clase = $model->clase_movimiento_id === 'I'
                            ? 'bg-success'
                            : 'bg-danger';

                        return Html::tag(
                            'span',
                            Html::encode($model->claseMovimientoNombre),
                            ['class' => 'badge ' . $clase]
                        );
                    },
                ],

                [
                    'label' => 'Cuenta',
                    'value' => function ($model) {
                        return $model->cuenta->nombre ?? 'Sin cuenta';
                    },
                ],

                [
                    'label' => 'Categoría',
                    'value' => function ($model) {
                        return $model->categoria->nombre ?? 'Sin categoría';
                    },
                ],

                [
                    'label' => 'Ámbito',
                    'value' => function ($model) {
                        return $model->grupo_id === null
                            ? 'Personal'
                            : ($model->grupo->nombre ?? 'Grupo');
                    },
                ],

                [
                    'attribute' => 'importe',
                    'label' => 'Importe',
                    'format' => 'raw',

                    'value' => function ($model) {
                        $ingreso = $model->clase_movimiento_id === 'I';

                        $signo = $ingreso ? '+' : '-';

                        $clase = $ingreso
                            ? 'text-success'
                            : 'text-danger';

                        $importe = number_format(
                            (float) $model->importe,
                            2,
                            ',',
                            '.'
                        );

                        $divisa = $model->grupo_id === null
                            ? 'EUR'
                            : ($model->grupo->divisa ?? 'EUR');

                        return Html::tag(
                            'strong',
                            Html::encode(
                                $signo . $importe . ' ' . $divisa
                            ),
                            ['class' => $clase]
                        );
                    },
                ],

                [
                    'label' => 'Acciones',
                    'format' => 'raw',

                    'value' => function ($model) {
                        return Html::a(
                            'Ver',
                            ['view', 'id' => $model->id],
                            ['class' => 'btn btn-sm btn-outline-primary']
                        );
                    },
                ],
            ],
        ]) ?>

    </div>

</div>