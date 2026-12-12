
<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */

use yii\helpers\Html;

$this->title = 'Editar usuario';

$this->params['breadcrumbs'][] = [
    'label' => 'Gestión de usuarios',
    'url' => ['index']
];

$this->params['breadcrumbs'][] = [
    'label' => $model->nick,
    'url' => ['view', 'id' => $model->id]
];

$this->params['breadcrumbs'][] = $this->title;
?>

<div class="usuario-update py-4">

    <header class="d-flex flex-wrap justify-content-between
                   align-items-center gap-3 mb-4">

        <div>
            <p class="small fw-semibold text-body-secondary
                      text-uppercase mb-2">
                Administración
            </p>

            <h1 class="h2 fw-bold mb-2">
                <?= Html::encode($this->title) ?>
            </h1>

            <p class="text-body-secondary mb-0">
                Modifica los datos personales de
                <?= Html::encode($model->nick) ?>.
            </p>
        </div>

        <?= Html::a('← Volver a la ficha', [
            'view', 'id' => $model->id
        ], [
            'class' => 'btn btn-outline-secondary',
        ]) ?>

    </header>

    <?= $this->render('_form', [
        'model' => $model
    ]) ?>

</div>
