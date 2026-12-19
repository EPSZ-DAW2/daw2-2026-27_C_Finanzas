<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Presupuesto $model */
/** @var array $listaCategorias */
/** @var array $listaGrupos */

$nombre = $model->categoria ? $model->categoria->nombre : ('#' . $model->id);
$this->title = 'Editar presupuesto';
$this->params['breadcrumbs'][] = ['label' => 'Presupuestos', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $nombre, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Editar';
?>
<div class="presupuesto-update cf-form-page">

    <div class="cf-form-page-header">
        <div class="cf-form-page-heading">
            <span class="cf-form-page-icon" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
            <div>
                <h1 class="cf-form-page-title"><?= Html::encode($this->title) ?></h1>
                <p class="cf-form-page-description"><?= Html::encode($nombre) ?> · <?= Html::encode($model->grupo ? 'Grupo: ' . $model->grupo->nombre : 'Personal') ?></p>
            </div>
        </div>
        <div class="cf-form-page-actions">
            <?= Html::a('<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver a la ficha', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <div class="card cf-form-page-card">
        <div class="card-body">
            <?= $this->render('_form', [
                'model' => $model,
                'listaCategorias' => $listaCategorias,
                'listaGrupos' => $listaGrupos,
            ]) ?>
        </div>
    </div>

</div>
