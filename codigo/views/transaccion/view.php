<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Transaccion $model */
/** @var bool $puedeEditar */
/** @var bool $puedeBorrar */
/** @var bool $puedeConsultarRecibos */

$this->title = $model->descripcion;

$this->params['breadcrumbs'][] = [
    'label' => 'Mis movimientos',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = $this->title;

$esIngreso = $model->clase_movimiento_id === 'I';

$divisa = $model->grupo_id === null
    ? 'EUR'
    : ($model->grupo->divisa ?? 'EUR');

$importe = number_format(
    (float) $model->importe,
    2,
    ',',
    '.'
);

// Recuperar las etiquetas asociadas al movimiento.
$etiquetas = $model->getEtiquetas()
    ->orderBy(['nombre' => SORT_ASC])
    ->all();
?>

<div class="transaccion-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">
        Información detallada del movimiento.
    </p>

    <div class="mb-4">

        <?= Html::a(
            'Volver a movimientos',
            ['index'],
            ['class' => 'btn btn-outline-secondary']
        ) ?>

        <?php if ($puedeEditar): ?>

            <?= Html::a(
                'Editar movimiento',
                ['update', 'id' => $model->id],
                ['class' => 'btn btn-primary']
            ) ?>

        <?php endif; ?>

        <?php if ($puedeBorrar): ?>

            <?= Html::beginForm(['delete', 'id' => $model->id], 'post', [
                'class' => 'd-inline',
            ]) ?>

            <?= Html::submitButton('Eliminar movimiento', [
                'class' => 'btn btn-danger',
                'data-confirm' => '¿Seguro que quieres eliminar este movimiento? Esta acción no se puede deshacer.',
            ]) ?>

            <?= Html::endForm() ?>

        <?php endif; ?>

    </div>

    <div class="card mb-4">

        <div class="card-body">

            <p class="text-muted mb-1">
                Importe del movimiento
            </p>

            <h2 class="<?= $esIngreso
                ? 'text-success'
                : 'text-danger' ?>">

                <?= Html::encode(
                    ($esIngreso ? '+' : '-')
                    . $importe
                    . ' '
                    . $divisa
                ) ?>

            </h2>

            <?= Html::tag(
                'span',
                Html::encode($model->claseMovimientoNombre),
                [
                    'class' => 'badge ' . (
                        $esIngreso ? 'bg-success' : 'bg-danger'
                    ),
                ]
            ) ?>

        </div>

    </div>

    <div class="card mb-4">

        <div class="card-body">

            <h5 class="card-title mb-3">
                Datos del movimiento
            </h5>

            <?= DetailView::widget([
                'model' => $model,

                'options' => [
                    'class' => 'table table-bordered detail-view',
                ],

                'attributes' => [

                    'id',

                    [
                        'attribute' => 'descripcion',
                        'format' => 'text',
                    ],

                    [
                        'attribute' => 'fecha',
                        'value' => $model->fecha,
                    ],

                    [
                        'attribute' => 'clase_movimiento_id',
                        'value' => $model->claseMovimientoNombre,
                    ],

                    [
                        'attribute' => 'cuenta_id',
                        'value' => $model->cuenta->nombre
                            ?? 'Sin cuenta',
                    ],

                    [
                        'attribute' => 'categoria_id',
                        'value' => $model->categoria->nombre
                            ?? 'Sin categoría',
                    ],

                    [
                        'label' => 'Ámbito',
                        'value' => $model->grupo_id === null
                            ? 'Personal'
                            : 'Compartido',
                    ],

                    [
                        'attribute' => 'grupo_id',
                        'value' => $model->grupo->nombre
                            ?? 'Movimiento personal',
                    ],

                    [
                        'attribute' => 'usuario_id',
                        'value' => $model->usuario->nick
                            ?? 'Sin usuario',
                    ],

                    [
                        'attribute' => 'notas',
                        'format' => 'ntext',
                        'value' => $model->notas
                            ?: 'Sin notas adicionales',
                    ],

                    'crea_fecha',

                    'modi_fecha',
                ],
            ]) ?>

        </div>

    </div>

    <!-- Etiquetas asociadas al movimiento -->
    <div class="card mb-4">

        <div class="card-body">

            <h5 class="card-title mb-3">
                Etiquetas del movimiento
            </h5>

            <?php if (empty($etiquetas)): ?>

                <p class="text-muted mb-0">
                    Este movimiento no tiene etiquetas asociadas.
                </p>

            <?php else: ?>

                <div class="d-flex flex-wrap gap-2">

                    <?php foreach ($etiquetas as $etiqueta): ?>

                        <?php

                        // Validar el color antes de utilizarlo en CSS.
                        $color = preg_match(
                            '/^#[0-9A-Fa-f]{6}$/D',
                            (string) $etiqueta->color
                        )
                            ? $etiqueta->color
                            : '#6c757d';

                        // Elegir un color de texto legible.
                        $rojo = hexdec(substr($color, 1, 2));
                        $verde = hexdec(substr($color, 3, 2));
                        $azul = hexdec(substr($color, 5, 2));

                        $luminosidad = (
                            $rojo * 299
                            + $verde * 587
                            + $azul * 114
                        ) / 1000;

                        $colorTexto = $luminosidad >= 150
                            ? '#000000'
                            : '#FFFFFF';

                        ?>

                        <?= Html::tag(
                            'span',
                            Html::encode($etiqueta->nombre),
                            [
                                'class' => 'badge rounded-pill px-3 py-2',
                                'style' =>
                                    'background-color: ' . $color
                                    . '; color: ' . $colorTexto . ';',
                            ]
                        ) ?>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <?php if ($puedeConsultarRecibos && ($model->clase_movimiento_id === 'G' || $model->getTransaccionesRecibos()->exists())): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3">Recibos y comprobantes digitales</h5>
                <?php $recibos = $model->getTransaccionesRecibos()->orderBy(['orden' => SORT_ASC, 'id' => SORT_ASC])->all(); ?>
                <?php if (!$recibos): ?>
                    <p class="text-muted">Este movimiento no tiene recibos asociados.</p>
                <?php else: ?>
                    <?php foreach ($recibos as $recibo): ?>
                        <div class="border rounded p-3 mb-2">
                            <p class="mb-1"><strong><?= Html::encode($recibo->nombre_original) ?></strong></p>
                            <p class="text-muted small"><?= Html::encode($recibo->tipo_mime) ?> · <?= Html::encode(number_format($recibo->tamanio / 1024, 1, ',', '.')) ?> KiB</p>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if (in_array($recibo->tipo_mime, ['image/jpeg', 'image/png'], true)): ?>
                                    <?= Html::a('Ver imagen', ['ver-recibo', 'id' => $recibo->id], [
                                        'class' => 'btn btn-outline-primary js-ver-recibo',
                                        'data-nombre' => $recibo->nombre_original,
                                        'target' => '_blank', 'rel' => 'noopener',
                                    ]) ?>
                                <?php else: ?>
                                    <?= Html::a('Ver PDF', ['ver-recibo', 'id' => $recibo->id], [
                                        'class' => 'btn btn-outline-primary', 'target' => '_blank', 'rel' => 'noopener',
                                    ]) ?>
                                <?php endif; ?>
                                <?= Html::a('Descargar', ['descargar-recibo', 'id' => $recibo->id], ['class' => 'btn btn-outline-secondary']) ?>
                                <?php if ($puedeEditar): ?>
                                    <?= Html::beginForm(['eliminar-recibo', 'id' => $recibo->id], 'post', ['class' => 'd-inline']) ?>
                                    <?= Html::submitButton('Eliminar recibo', ['class' => 'btn btn-outline-danger',
                                        'data-confirm' => '¿Seguro que quieres eliminar este recibo?']) ?>
                                    <?= Html::endForm() ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($puedeEditar && $model->clase_movimiento_id === 'G'): ?>
                    <?= Html::a('Añadir recibos', ['update', 'id' => $model->id, '#' => 'bloque-recibos'], ['class' => 'btn btn-primary mt-2']) ?>
                <?php endif; ?>
            </div>
        </div>

        <dialog id="visor-recibo" class="border rounded bg-body text-body p-3" style="width:min(90vw,850px);max-height:90vh" aria-labelledby="visor-recibo-titulo">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h5 id="visor-recibo-titulo" class="mb-0 text-break">Recibo</h5>
                <button type="button" class="btn btn-outline-secondary" id="cerrar-visor-recibo">Cerrar</button>
            </div>
            <img id="imagen-visor-recibo" alt="Recibo del movimiento" class="img-fluid d-block mx-auto" style="max-height:70vh;object-fit:contain">
            <p id="error-visor-recibo" class="text-danger mt-2" hidden>No se ha podido cargar el archivo.</p>
        </dialog>
        <?php
        $this->registerJs(<<<'JS'
        (() => {
            const visor = document.getElementById('visor-recibo');
            const imagen = document.getElementById('imagen-visor-recibo');
            const error = document.getElementById('error-visor-recibo');
            if (!visor || typeof visor.showModal !== 'function') return;
            imagen.addEventListener('error', () => { error.hidden = false; });
            document.querySelectorAll('.js-ver-recibo').forEach(enlace => {
                enlace.addEventListener('click', evento => {
                    evento.preventDefault();
                    error.hidden = true;
                    document.getElementById('visor-recibo-titulo').textContent = enlace.dataset.nombre;
                    imagen.src = enlace.href;
                    visor.showModal();
                });
            });
            document.getElementById('cerrar-visor-recibo').addEventListener('click', () => visor.close());
            visor.addEventListener('close', () => imagen.removeAttribute('src'));
        })();
        JS);
        ?>
    <?php endif; ?>

</div>
