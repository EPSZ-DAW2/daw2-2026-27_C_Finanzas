<?php

use app\models\Registro;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\RegistroSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $nicks [id => nick] */
/** @var int $diasRetencion */

$this->title = 'Registro de actividad';
$this->params['breadcrumbs'][] = $this->title;

$colores = [
    Registro::CLASE_ERROR => 'danger',
    Registro::CLASE_AVISO => 'warning',
    Registro::CLASE_INFO => 'info',
    Registro::CLASE_SEGURIDAD => 'dark',
    Registro::CLASE_DEPURACION => 'secondary',
];
?>
<div class="registro-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <div class="card mb-3">
        <div class="card-body">
            <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index']]); ?>
            <div class="row g-2">
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'clase_log_id')->dropDownList(Registro::getClasesLog(), ['prompt' => 'Todos'])->label('Tipo') ?>
                </div>
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'modulo') ?>
                </div>
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'usuarioTexto')->textInput(['placeholder' => 'nick o correo']) ?>
                </div>
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'fechaDesde')->input('date') ?>
                </div>
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'fechaHasta')->input('date') ?>
                </div>
                <div class="col-md-2">
                    <?= $form->field($searchModel, 'texto')->label('Texto contiene') ?>
                </div>
            </div>
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Quitar filtros', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <p>
        <?= Html::a('Limpiar registros de más de ' . $diasRetencion . ' días', ['limpiar'], [
            'class' => 'btn btn-outline-danger',
            'data' => [
                'method' => 'post',
                'confirm' => 'Se borrarán los registros de más de ' . $diasRetencion . ' días. ¿Continuar?',
            ],
        ]) ?>
        <span class="text-muted small">Los días se cambian en Configuración (dias_retencion_registros).</span>
    </p>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'No hay registros con esos filtros.',
        'columns' => [
            'fecha_registro:datetime',
            [
                'attribute' => 'clase_log_id',
                'label' => 'Tipo',
                'format' => 'raw',
                'value' => function (Registro $r) use ($colores) {
                    $color = $colores[$r->clase_log_id] ?? 'secondary';
                    return '<span class="badge bg-' . $color . '">' . Html::encode($r->getClaseLogNombre()) . '</span>';
                },
            ],
            'modulo',
            [
                'attribute' => 'texto',
                'value' => function (Registro $r) {
                    return mb_strimwidth((string)$r->texto, 0, 90, '…');
                },
            ],
            [
                'attribute' => 'usuario_id',
                'label' => 'Usuario',
                'value' => function (Registro $r) use ($nicks) {
                    return $r->usuario_id ? ($nicks[$r->usuario_id] ?? ('#' . $r->usuario_id)) : '(sistema)';
                },
            ],
            'ip',
            [
                'class' => \yii\grid\ActionColumn::class,
                'template' => '{view}',
            ],
        ],
    ]) ?>

</div>
