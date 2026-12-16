<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */
/** @var app\models\Consejo[] $relacionados */

$fmt = Yii::$app->formatter;

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Consejos', 'url' => ['publicos']];
$this->params['breadcrumbs'][] = $this->title;
$this->params['meta_description'] = $model->getExtracto(155);
$this->params['meta_keywords'] = 'consejo financiero, ' . mb_strtolower($model->categoria);
?>
<div class="consejo-ver">

    <div class="row g-4">
        <article class="col-lg-8">
            <header class="mb-4">
                <span class="badge cf-badge-primario mb-2"><?= Html::encode($model->categoria) ?></span>
                <h1 class="h2 fw-bold mb-2"><?= Html::encode($model->titulo) ?></h1>
                <?php if ($model->fecha_publicacion): ?>
                    <p class="small text-body-secondary mb-0">
                        Publicado el
                        <time datetime="<?= Html::encode($fmt->asDate($model->fecha_publicacion, 'php:Y-m-d')) ?>">
                            <?= Html::encode($fmt->asDate($model->fecha_publicacion)) ?>
                        </time>
                    </p>
                <?php endif; ?>
            </header>

            <?php if ($model->resumen): ?>
                <p class="lead"><?= Html::encode($model->resumen) ?></p>
            <?php endif; ?>

            <div class="cf-consejo-contenido">
                <?= $fmt->asNtext($model->contenido) ?>
            </div>

            <div class="d-flex gap-2 flex-wrap mt-4">
                <?= Html::a('&larr; Volver a los consejos', ['publicos'], ['class' => 'btn btn-outline-secondary']) ?>
                <?= Html::a('Más sobre ' . Html::encode($model->categoria), ['publicos', 'categoria' => $model->categoria], [
                    'class' => 'btn btn-outline-secondary',
                ]) ?>
            </div>
        </article>

        <aside class="col-lg-4">
            <div class="cf-simulator-banner rounded-4 p-4 mb-4">
                <h2 class="h6 fw-bold mb-2">Simulador de presupuestos</h2>
                <p class="small text-body-secondary mb-3">
                    Calcula cómo repartir tus ingresos con la regla 50/30/20.
                </p>
                <?= Html::a('Abrir simulador', ['/presupuesto/simulador'], ['class' => 'btn btn-finanzas btn-sm']) ?>
            </div>

            <?php if ($relacionados): ?>
                <h2 class="h6 fw-bold mb-3">Otros consejos de <?= Html::encode($model->categoria) ?></h2>
                <div class="list-group">
                    <?php foreach ($relacionados as $relacionado): ?>
                        <?= Html::a(
                            '<span class="fw-semibold d-block">' . Html::encode($relacionado->titulo) . '</span>'
                            . '<span class="small text-body-secondary">' . Html::encode($relacionado->getExtracto(80)) . '</span>',
                            ['ver', 'id' => $relacionado->id],
                            ['class' => 'list-group-item list-group-item-action']
                        ) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>

</div>
