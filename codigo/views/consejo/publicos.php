<?php

use app\models\Consejo;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var app\models\ConsejoSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $listaCategorias */

$this->title = 'Consejos de educación financiera';
$this->params['breadcrumbs'][] = 'Consejos';
$this->params['meta_description'] = 'Consejos prácticos de ahorro, presupuestos y economía doméstica publicados por Control de Finanzas.';
$this->params['meta_keywords'] = 'consejos financieros, ahorro, presupuestos, economía doméstica, deudas';

/** @var Consejo[] $consejos */
$consejos = $dataProvider->getModels();
$hayFiltros = ($searchModel->texto ?? '') !== '' || ($searchModel->categoria ?? '') !== '';
$total = $dataProvider->getTotalCount();
?>
<div class="consejo-publicos">

    <header class="mb-4">
        <h1 class="h2 fw-bold mb-2"><?= Html::encode($this->title) ?></h1>
        <p class="text-body-secondary mb-0">
            Ideas prácticas para organizar tu dinero, ahorrar más y tomar mejores decisiones financieras.
        </p>
    </header>

    <!-- Búsqueda pública (GET con nombres cortos: ?texto=&categoria=) -->
    <form method="get" action="<?= Html::encode(\yii\helpers\Url::to(['publicos'])) ?>"
          class="card card-body border-0 bg-body-tertiary mb-4" role="search">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="consejo-texto" class="form-label fw-semibold small">Buscar</label>
                <input type="search" id="consejo-texto" name="texto" class="form-control"
                       maxlength="100" placeholder="Ej.: fondo de emergencia, regla 50/30/20…"
                       value="<?= Html::encode($searchModel->texto) ?>">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="consejo-categoria" class="form-label fw-semibold small">Temática</label>
                <?= Html::dropDownList('categoria', $searchModel->categoria, $listaCategorias, [
                    'id' => 'consejo-categoria',
                    'class' => 'form-select',
                    'prompt' => 'Todas',
                ]) ?>
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-finanzas flex-fill">Buscar</button>
                <?php if ($hayFiltros): ?>
                    <?= Html::a('Limpiar', ['publicos'], ['class' => 'btn btn-outline-secondary flex-fill']) ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($searchModel->hasErrors()): ?>
            <p class="text-danger small mb-0 mt-2">
                <?= Html::encode(implode(' ', $searchModel->getErrorSummary(true))) ?>
            </p>
        <?php endif; ?>
    </form>

    <?php if ($hayFiltros): ?>
        <p class="small text-body-secondary" aria-live="polite">
            <?= Yii::$app->formatter->asInteger($total) ?>
            <?= $total === 1 ? 'consejo encontrado' : 'consejos encontrados' ?>.
        </p>
    <?php endif; ?>

    <?php if ($consejos): ?>
        <div class="row g-3 mb-4">
            <?php foreach ($consejos as $consejo): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100 border-0 shadow-sm rounded-3 extension-card">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge cf-badge-primario"><?= Html::encode($consejo->categoria) ?></span>
                                <?php if ($consejo->fecha_publicacion): ?>
                                    <time class="small text-body-secondary"
                                          datetime="<?= Html::encode(Yii::$app->formatter->asDate($consejo->fecha_publicacion, 'php:Y-m-d')) ?>">
                                        <?= Html::encode(Yii::$app->formatter->asDate($consejo->fecha_publicacion)) ?>
                                    </time>
                                <?php endif; ?>
                            </div>
                            <h2 class="h6 fw-bold mb-2">
                                <?= Html::a(Html::encode($consejo->titulo), ['ver', 'id' => $consejo->id], [
                                    'class' => 'text-reset text-decoration-none stretched-link',
                                ]) ?>
                            </h2>
                            <p class="text-body-secondary small mb-0 flex-grow-1">
                                <?= Html::encode($consejo->getExtracto()) ?>
                            </p>
                            <span class="small fw-semibold cf-enlace-primario mt-3" aria-hidden="true">Leer consejo &rarr;</span>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?= LinkPager::widget([
            'pagination' => $dataProvider->getPagination(),
            'options' => ['class' => 'd-flex justify-content-center'],
        ]) ?>
    <?php else: ?>
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <h2 class="h6 fw-bold mb-1">
                    <?= $hayFiltros ? 'No hay consejos que coincidan con tu búsqueda' : 'Todavía no hay consejos publicados' ?>
                </h2>
                <p class="text-body-secondary small mb-0">
                    <?= $hayFiltros
                        ? 'Prueba con otras palabras o elige otra temática.'
                        : 'Vuelve pronto: estamos preparando nuevos artículos de educación financiera.' ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <section class="cf-simulator-banner rounded-4 p-4 mt-5 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2 class="h6 fw-bold mb-1">¿Quieres poner en práctica estos consejos?</h2>
            <p class="text-body-secondary small mb-0">
                Reparte tus ingresos con el simulador público de presupuestos, sin necesidad de registrarte.
            </p>
        </div>
        <?= Html::a('Abrir simulador', ['/presupuesto/simulador'], ['class' => 'btn btn-finanzas']) ?>
    </section>

</div>
