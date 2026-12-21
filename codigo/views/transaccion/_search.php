<?php

use app\models\Cuenta;
use app\models\Categoria;
use app\models\Grupo;
use app\models\GrupoMiembro;
use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\TransaccionSearch $model */
/** @var bool $accesoGlobal */

$usuarioId = (int) Yii::$app->user->id;

$gruposIds = GrupoMiembro::idsGruposDelUsuario($usuarioId);

$consultaCuentas = Cuenta::find()
    ->orderBy(['nombre' => SORT_ASC]);

$consultaGrupos = Grupo::find()
    ->orderBy(['nombre' => SORT_ASC]);

// Mostrar únicamente cuentas y grupos autorizados.
if (!$accesoGlobal) {

    $consultaCuentas->andWhere([
        'or',
        [
            'usuario_id' => $usuarioId,
            'grupo_id' => null,
        ],
        ['grupo_id' => $gruposIds],
    ]);

    $consultaGrupos->andWhere(['id' => $gruposIds]);
}

$cuentas = ArrayHelper::map(
    $consultaCuentas->all(),
    'id',
    'nombre'
);

$grupos = ArrayHelper::map(
    $consultaGrupos->all(),
    'id',
    'nombre'
);

$categorias = ArrayHelper::map(
    Categoria::find()
        ->orderBy(['nombre' => SORT_ASC])
        ->all(),
    'id',
    'nombre'
);
?>

<div class="transaccion-search card mb-4">

    <div class="card-body">

        <h5 class="card-title mb-3">
            Buscar y filtrar movimientos
        </h5>

        <?php $form = ActiveForm::begin([
            'action' => ['index'],
            'method' => 'get',
        ]); ?>

        <?= $form->errorSummary($model) ?>

        <div class="row g-3">

            <div class="col-md-6">

                <?= $form->field($model, 'descripcion')
                    ->textInput([
                        'placeholder' => 'Buscar por descripción...',
                        'maxlength' => 150,
                    ]) ?>

            </div>

            <div class="col-md-3">

                <?= $form->field($model, 'clase_movimiento_id')
                    ->dropDownList(
                        Categoria::getClasesMovimiento(),
                        [
                            'prompt' => 'Todos los tipos',
                            'class' => 'form-select',
                        ]
                    ) ?>

            </div>

            <div class="col-md-3">

                <?= $form->field($model, 'ambito')
                    ->dropDownList([
                        'todos' => 'Todos',
                        'personal' => 'Personal',
                        'compartido' => 'Compartido',
                    ], [
                        'class' => 'form-select',
                    ]) ?>

            </div>

            <div class="col-md-4">

                <?= $form->field($model, 'cuenta_id')
                    ->dropDownList($cuentas, [
                        'prompt' => 'Todas las cuentas',
                        'class' => 'form-select',
                    ]) ?>

            </div>

            <div class="col-md-4">

                <?= $form->field($model, 'categoria_id')
                    ->dropDownList($categorias, [
                        'prompt' => 'Todas las categorías',
                        'class' => 'form-select',
                    ]) ?>

            </div>

            <div class="col-md-4">

                <?= $form->field($model, 'grupo_id')
                    ->dropDownList($grupos, [
                        'prompt' => 'Todos los grupos',
                        'class' => 'form-select',
                    ]) ?>

            </div>

            <div class="col-md-6">

                <?= $form->field($model, 'fecha_desde')
                    ->input('date') ?>

            </div>

            <div class="col-md-6">

                <?= $form->field($model, 'fecha_hasta')
                    ->input('date') ?>

            </div>

        </div>

        <div class="form-group mt-3">

            <?= Html::submitButton(
                'Buscar',
                ['class' => 'btn btn-primary']
            ) ?>

            <?= Html::a(
                'Limpiar filtros',
                ['index'],
                ['class' => 'btn btn-outline-secondary']
            ) ?>

        </div>

        <?php ActiveForm::end(); ?>

    </div>

</div>