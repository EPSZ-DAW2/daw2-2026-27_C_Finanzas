<?php

use app\models\Cuenta;
use app\models\Categoria;
use app\models\Grupo;
use app\models\GrupoMiembro;
use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Transaccion $model */
/** @var app\models\TransaccionEtiquetasForm $etiquetasForm */

$esAlta = $model->isNewRecord;
$usuarioId = (int) Yii::$app->user->id;

// Grupos donde el usuario puede crear y editar movimientos.
$gruposIds = GrupoMiembro::idsGruposDelUsuario(
    $usuarioId,
    GrupoMiembro::PERMISO_COLABORADOR
);

$grupos = ArrayHelper::map(
    Grupo::find()
        ->where(['id' => $gruposIds])
        ->orderBy(['nombre' => SORT_ASC])
        ->all(),
    'id',
    'nombre'
);

// Seleccionar cuentas activas y autorizadas.
$consultaCuentas = Cuenta::find()
    ->where(['activa' => 1])
    ->orderBy(['nombre' => SORT_ASC]);

if ($esAlta) {

    $consultaCuentas->andWhere([
        'or',
        [
            'usuario_id' => $usuarioId,
            'grupo_id' => null,
        ],
        ['grupo_id' => $gruposIds],
    ]);

} elseif ($model->grupo_id === null) {

    $consultaCuentas->andWhere([
        'usuario_id' => $model->usuario_id,
        'grupo_id' => null,
    ]);

} else {

    $consultaCuentas->andWhere([
        'grupo_id' => $model->grupo_id,
    ]);
}

$cuentas = [];
$opcionesCuentas = [];

foreach ($consultaCuentas->all() as $cuenta) {

    $cuentas[$cuenta->id] = $cuenta->nombre;

    $opcionesCuentas[$cuenta->id] = [
        'data-grupo' => (string) $cuenta->grupo_id,
    ];
}

// Categorías activas y compatibles con el tipo.
$categorias = [];
$opcionesCategorias = [];

foreach (
    Categoria::find()
        ->where(['activa' => 1])
        ->orderBy(['nombre' => SORT_ASC])
        ->all() as $categoria
) {
    $categorias[$categoria->id] = $categoria->nombre;

    $opcionesCategorias[$categoria->id] = [
        'data-tipo' => $categoria->clase_movimiento_id,
    ];
}

// Etiquetas disponibles para este movimiento.
$etiquetas = $etiquetasForm->getOpciones();
?>

<div class="transaccion-form">

    <?php $form = ActiveForm::begin([
        'id' => 'transaccion-form',
        'method' => 'post',
        'action' => $esAlta
            ? ['create']
            : ['update', 'id' => $model->id],
        'options' => [
            'data-grupo' => (string) $model->grupo_id,
        ],
    ]); ?>

    <?= $form->errorSummary([$model, $etiquetasForm]) ?>

    <div class="card mb-4">

        <div class="card-body">

            <h5 class="card-title mb-3">
                Datos del movimiento
            </h5>

            <div class="row g-3">

                <div class="col-md-6">

                    <?= $form->field($model, 'clase_movimiento_id')
                        ->dropDownList(
                            Categoria::getClasesMovimiento(),
                            ['class' => 'form-select']
                        ) ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'fecha')
                        ->input('date') ?>

                </div>

                <div class="col-md-6">

                    <?php if ($esAlta): ?>

                        <?= $form->field($model, 'grupo_id')
                            ->dropDownList($grupos, [
                                'prompt' => 'Personal (sin grupo)',
                                'class' => 'form-select',
                            ])
                            ->label('Ámbito del movimiento') ?>

                    <?php else: ?>

                        <label class="form-label">
                            Ámbito del movimiento
                        </label>

                        <div class="form-control bg-body-secondary">
                            <?= Html::encode(
                                $model->grupo_id === null
                                    ? 'Personal'
                                    : ($model->grupo->nombre ?? 'Grupo')
                            ) ?>
                        </div>

                        <div class="form-text">
                            No se puede modificar el ámbito
                            de un movimiento existente.
                        </div>

                    <?php endif; ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'cuenta_id')
                        ->dropDownList($cuentas, [
                            'prompt' => 'Selecciona una cuenta',
                            'class' => 'form-select',
                            'options' => $opcionesCuentas,
                        ]) ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'categoria_id')
                        ->dropDownList($categorias, [
                            'prompt' => 'Selecciona una categoría',
                            'class' => 'form-select',
                            'options' => $opcionesCategorias,
                        ]) ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'importe')
                        ->input('number', [
                            'min' => '0.01',
                            'max' => '9999999999.99',
                            'step' => '0.01',
                            'placeholder' => '0.00',
                        ])
                        ->hint(
                            'Introduce un importe positivo. '
                            . 'El tipo de movimiento determina su signo.'
                        ) ?>

                </div>

                <div class="col-12">

                    <?= $form->field($model, 'descripcion')
                        ->textInput([
                            'maxlength' => 150,
                            'placeholder' => 'Ejemplo: Compra semanal',
                        ]) ?>

                </div>

                <div class="col-12">

                    <?= $form->field($model, 'notas')
                        ->textarea([
                            'rows' => 4,
                            'placeholder' => 'Notas adicionales (opcional)',
                        ]) ?>

                </div>

            </div>

        </div>

    </div>

    <!-- Etiquetas del movimiento -->
    <div class="card mb-4">

        <div class="card-body">

            <h5 class="card-title mb-3">
                Etiquetas del movimiento
            </h5>

            <p class="text-muted">
                Puedes seleccionar varias etiquetas o dejar
                el movimiento sin etiquetas.
            </p>

            <?php if (empty($etiquetas)): ?>

                <p class="text-muted">
                    No hay etiquetas disponibles.
                </p>

            <?php endif; ?>

            <?= $form->field(
                $etiquetasForm,
                'etiquetaIds',
                ['enableClientValidation' => false]
            )->checkboxList($etiquetas, [
                'unselect' => '',
                'item' => function (
                    $index,
                    $label,
                    $name,
                    $checked,
                    $value
                ) {
                    $id = 'etiqueta-' . $value;

                    $checkbox = Html::checkbox(
                        $name,
                        $checked,
                        [
                            'id' => $id,
                            'value' => $value,
                            'class' => 'form-check-input',
                        ]
                    );

                    $texto = Html::label(
                        Html::encode($label),
                        $id,
                        ['class' => 'form-check-label']
                    );

                    return Html::tag(
                        'div',
                        $checkbox . ' ' . $texto,
                        ['class' => 'form-check mb-2']
                    );
                },
            ])->label(false) ?>

        </div>

    </div>

    <div class="form-group mb-4">

        <?= Html::submitButton(
            $esAlta ? 'Registrar movimiento' : 'Guardar cambios',
            ['class' => 'btn btn-success']
        ) ?>

        <?= Html::a(
            'Cancelar',
            $esAlta
                ? ['index']
                : ['view', 'id' => $model->id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>

    </div>

    <?php ActiveForm::end(); ?>

</div>

<?php

// Adaptar las cuentas y categorías al ámbito y tipo seleccionados.
$js = <<<'JS'

const formulario = document.getElementById('transaccion-form');

const grupo = formulario.querySelector(
    'select[name="Transaccion[grupo_id]"]'
);

const cuenta = formulario.querySelector(
    'select[name="Transaccion[cuenta_id]"]'
);

const tipo = formulario.querySelector(
    'select[name="Transaccion[clase_movimiento_id]"]'
);

const categoria = formulario.querySelector(
    'select[name="Transaccion[categoria_id]"]'
);

function filtrarOpciones(selector, atributo, valor) {

    for (const opcion of selector.options) {

        if (opcion.value === '') {
            continue;
        }

        const compatible =
            opcion.getAttribute(atributo) === valor;

        opcion.hidden = !compatible;
        opcion.disabled = !compatible;

        if (!compatible && opcion.selected) {
            selector.value = '';
        }
    }
}

function actualizarCuentas() {

    const grupoSeleccionado = grupo
        ? grupo.value
        : formulario.dataset.grupo;

    filtrarOpciones(
        cuenta,
        'data-grupo',
        grupoSeleccionado
    );
}

function actualizarCategorias() {

    filtrarOpciones(
        categoria,
        'data-tipo',
        tipo.value
    );
}

if (grupo) {
    grupo.addEventListener('change', actualizarCuentas);
}

tipo.addEventListener('change', actualizarCategorias);

actualizarCuentas();
actualizarCategorias();

JS;

$this->registerJs($js);
?>