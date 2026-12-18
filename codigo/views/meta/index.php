<?php

use app\models\Meta;
use yii\bootstrap5\ActiveForm;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\MetaSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $ambitosFiltro */
/** @var bool $puedeCrearGrupal */

$this->title = 'Metas de ahorro';
$this->params['breadcrumbs'][] = $this->title;
$uid = (int) Yii::$app->user->id;
?>
<div class="meta-index">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="mb-1"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">
                Objetivos de ahorro personales y compartidos con seguimiento de aportaciones y retiradas.
            </p>
        </div>
        <div>
            <?= Html::a('Nueva meta de ahorro', ['create'], ['class' => 'btn btn-success']) ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'options' => ['class' => 'row g-2 align-items-end'],
            ]); ?>
                <div class="col-md-4">
                    <?= $form->field($searchModel, 'nombre')->textInput(['placeholder' => 'Buscar por nombre...']) ?>
                </div>
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'clase_estado_id')->dropDownList(
                        Meta::getClasesEstado(),
                        ['prompt' => 'Todos los estados']
                    ) ?>
                </div>
                <div class="col-md-3">
                    <?= $form->field($searchModel, 'ambito')->dropDownList(
                        $ambitosFiltro,
                        ['prompt' => 'Todos los ámbitos']
                    ) ?>
                </div>
                <div class="col-md-2 d-flex gap-2 mb-3">
                    <?= Html::submitButton('Filtrar', ['class' => 'btn btn-outline-primary w-100']) ?>
                    <?= Html::a('Limpiar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
                </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'No tienes metas de ahorro registradas con estos filtros.',
        'columns' => [
            [
                'attribute' => 'nombre',
                'format' => 'raw',
                'value' => function (Meta $model) {
                    $link = Html::a(Html::encode($model->nombre), ['view', 'id' => $model->id], ['class' => 'fw-semibold text-decoration-none']);
                    if (!empty($model->descripcion)) {
                        $link .= Html::tag('small', Html::encode(mb_strimwidth((string) $model->descripcion, 0, 70, '...')), ['class' => 'd-block text-body-secondary']);
                    }
                    return $link;
                },
            ],
            [
                'label' => 'Ámbito',
                'value' => function (Meta $model) {
                    return $model->getAmbitoNombre();
                },
            ],
            [
                'label' => 'Progreso',
                'format' => 'raw',
                'value' => function (Meta $model) {
                    $ahorrado = $model->getImporteAhorrado();
                    $pct = $model->getPorcentajeProgreso();
                    $barraPct = $model->getPorcentajeBarra();
                    $color = $pct >= 100 ? 'bg-success' : 'bg-primary';

                    $resumen = sprintf(
                        '<div class="small mb-1"><strong>%s %s</strong> / %s %s (%s%%)</div>',
                        number_format($ahorrado, 2, ',', '.'),
                        Html::encode($model->getDivisa()),
                        number_format((float) $model->importe_objetivo, 2, ',', '.'),
                        Html::encode($model->getDivisa()),
                        number_format($pct, 2, ',', '.')
                    );
                    $barra = sprintf(
                        '<div class="progress" style="height: 8px;"><div class="progress-bar %s" role="progressbar" style="width: %.2F%%;"></div></div>',
                        $color,
                        $barraPct
                    );
                    return $resumen . $barra;
                },
            ],
            [
                'attribute' => 'fecha_limite',
                'value' => function (Meta $model) {
                    return $model->fecha_limite ? Yii::$app->formatter->asDate($model->fecha_limite, 'php:d/m/Y') : 'Sin límite';
                },
            ],
            [
                'attribute' => 'clase_estado_id',
                'format' => 'raw',
                'value' => function (Meta $model) {
                    return Html::tag(
                        'span',
                        Html::encode($model->getClaseEstadoNombre()),
                        ['class' => 'badge ' . $model->getClaseEstadoBadge()]
                    );
                },
            ],
            [
                'label' => 'Acciones',
                'format' => 'raw',
                'value' => function (Meta $model) use ($uid) {
                    $botones = Html::a('Ver / Aportar', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-primary me-1']);
                    if ($model->puedeGestionar($uid)) {
                        $botones .= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']);
                    }
                    return $botones;
                },
            ],
        ],
    ]); ?>

</div>
