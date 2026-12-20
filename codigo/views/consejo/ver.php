<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\Consejo $model */
/** @var app\models\Consejo[] $relacionados */

$fmt = Yii::$app->formatter;
$urlSimulador = Url::to(['/presupuesto/simulador']);

$this->title = $model->titulo;
$this->params['breadcrumbs'][] = ['label' => 'Consejos', 'url' => ['publicos']];
$this->params['breadcrumbs'][] = $this->title;
$this->params['meta_description'] = $model->getExtracto(155);
$this->params['meta_keywords'] = 'consejo financiero, ' . mb_strtolower($model->categoria);

$claveTematica = strtr(mb_strtolower(trim((string) $model->categoria), 'UTF-8'), [
    'á' => 'a',
    'é' => 'e',
    'í' => 'i',
    'ó' => 'o',
    'ú' => 'u',
    'ü' => 'u',
]);

if (strpos($claveTematica, 'ahorr') !== false) {
    $ilustracionHeader = <<<'SVG'
<svg class="cf-consejo-ver-svg" viewBox="0 0 140 100" width="128" height="92" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="70" cy="54" r="38" fill="var(--cf-consejo-svg-halo)"/>
    <circle cx="67" cy="20" r="11" fill="#d99b26"/>
    <circle cx="67" cy="20" r="8.5" fill="#f7c95c"/>
    <text x="67" y="24" text-anchor="middle" font-size="10.5" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="#7a4e00">€</text>
    <rect x="48" y="72" width="10" height="13" rx="4" fill="#12473a"/>
    <rect x="82" y="72" width="10" height="13" rx="4" fill="#12473a"/>
    <ellipse cx="69" cy="58" rx="34" ry="23" fill="#1f6f5c"/>
    <path d="M84 40l7-9c1.5-2 4.8-.8 5 1.8l1 9-13-1.8Z" fill="#12473a"/>
    <rect x="97" y="51" width="13" height="15" rx="6" fill="#2e856d"/>
    <circle cx="89" cy="51.5" r="2.4" fill="#064e3b"/>
    <rect x="58" y="37" width="18" height="4" rx="2" fill="#064e3b"/>
</svg>
SVG;
} elseif (strpos($claveTematica, 'presupuest') !== false) {
    $ilustracionHeader = <<<'SVG'
<svg class="cf-consejo-ver-svg" viewBox="0 0 140 100" width="128" height="92" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="70" cy="50" r="40" fill="var(--cf-consejo-svg-halo)"/>
    <circle cx="70" cy="50" r="26" stroke="#064e3b" stroke-width="14" stroke-dasharray="79 163.36" transform="rotate(-90 70 50)"/>
    <circle cx="70" cy="50" r="26" stroke="#2d8c73" stroke-width="14" stroke-dasharray="47 163.36" stroke-dashoffset="-82" transform="rotate(-90 70 50)"/>
    <circle cx="70" cy="50" r="26" stroke="#e9b44c" stroke-width="14" stroke-dasharray="30 163.36" stroke-dashoffset="-132" transform="rotate(-90 70 50)"/>
    <circle cx="70" cy="50" r="17" fill="var(--cf-consejo-header-bg)"/>
    <text x="70" y="53.5" text-anchor="middle" font-size="10" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="var(--cf-consejo-svg-ink)">50/30</text>
</svg>
SVG;
} else {
    $ilustracionHeader = <<<'SVG'
<svg class="cf-consejo-ver-svg" viewBox="0 0 140 100" width="128" height="92" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="70" cy="50" r="40" fill="var(--cf-consejo-svg-halo)"/>
    <rect x="30" y="20" width="80" height="60" rx="10" fill="var(--cf-consejo-svg-card)" stroke="var(--cf-consejo-svg-stroke)" stroke-width="1.5"/>
    <rect x="42" y="52" width="11" height="18" rx="3" fill="#9cd3be"/>
    <rect x="57" y="44" width="11" height="26" rx="3" fill="#3a9078"/>
    <rect x="72" y="37" width="11" height="33" rx="3" fill="#1f6f5c"/>
    <rect x="87" y="30" width="11" height="40" rx="3" fill="#064e3b"/>
    <circle cx="92.5" cy="22" r="5.5" fill="#f7c95c" stroke="#d99b26" stroke-width="1.5"/>
</svg>
SVG;
}

$this->registerCss(<<<'CSS'
#main .cf-consejo-ver {
    --cf-consejo-header-bg: #e7f3ed;
    --cf-consejo-header-border: #cde3d8;
    --cf-consejo-svg-halo: rgba(31, 111, 92, .10);
    --cf-consejo-svg-ink: #172b25;
    --cf-consejo-svg-card: #ffffff;
    --cf-consejo-svg-stroke: #cde0d7;
    min-width: 0;
}
[data-bs-theme="dark"] #main .cf-consejo-ver {
    --cf-consejo-header-bg: #182f28;
    --cf-consejo-header-border: #2b4a3f;
    --cf-consejo-svg-halo: rgba(117, 214, 165, .10);
    --cf-consejo-svg-ink: #e5eee9;
    --cf-consejo-svg-card: #1f332c;
    --cf-consejo-svg-stroke: #355449;
}
#main .cf-consejo-ver .cf-consejo-article {
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    border-radius: 14px;
    box-shadow: var(--cf-ui-shadow);
    overflow: hidden;
}
#main .cf-consejo-ver .cf-consejo-article-header {
    background-color: var(--cf-consejo-header-bg);
    border-bottom: 1px solid var(--cf-consejo-header-border);
    padding: clamp(1.35rem, 2.8vw, 2.15rem) clamp(1.35rem, 3vw, 2.35rem);
}
#main .cf-consejo-ver .cf-consejo-badge {
    padding: .4em .78em;
    border-radius: 999px;
    font-size: .78rem;
    font-weight: 600;
}
#main .cf-consejo-ver .cf-consejo-article-title {
    margin: .65rem 0 .65rem;
    color: var(--cf-ui-text);
    font-size: clamp(1.5rem, 2.5vw, 2.05rem);
    font-weight: 750;
    line-height: 1.2;
    letter-spacing: -.025em;
    overflow-wrap: anywhere;
}
#main .cf-consejo-ver .cf-consejo-article-meta {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    color: var(--cf-ui-muted);
    font-size: .86rem;
}
#main .cf-consejo-ver .cf-consejo-ver-svg {
    display: block;
    max-width: 128px;
    height: auto;
}
#main .cf-consejo-ver .cf-consejo-article-body {
    padding: clamp(1.4rem, 3vw, 2.35rem);
}
#main .cf-consejo-ver .cf-consejo-lead-box {
    max-width: 68ch;
    padding: 1rem 1.2rem;
    margin-bottom: 1.6rem;
    border-left: 3.5px solid var(--cf-ui-brand);
    border-radius: 0 10px 10px 0;
    background-color: var(--cf-ui-hover);
    color: var(--cf-ui-text);
    font-size: 1.04rem;
    font-weight: 500;
    line-height: 1.65;
}
#main .cf-consejo-ver .cf-consejo-contenido {
    max-width: 68ch;
    color: var(--cf-ui-text);
    font-size: 1.02rem;
    line-height: 1.82;
    overflow-wrap: anywhere;
}
#main .cf-consejo-ver .cf-consejo-article-footer {
    margin-top: 2rem;
    padding-top: 1.35rem;
    border-top: 1px solid var(--cf-ui-border);
    display: flex;
    flex-wrap: wrap;
    gap: .65rem;
}
#main .cf-consejo-ver .cf-consejo-article-footer .btn {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
}
#main .cf-consejo-ver .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: var(--cf-ui-surface);
    --bs-btn-border-color: #b7c6bf;
    --bs-btn-hover-color: var(--cf-ui-text);
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #8ea39a;
    --bs-btn-active-color: var(--cf-ui-text);
    --bs-btn-active-bg: #dfeae5;
    --bs-btn-active-border-color: #7c9489;
    --bs-btn-focus-shadow-rgb: 31, 111, 92;
}
[data-bs-theme="dark"] #main .cf-consejo-ver .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: rgba(255, 255, 255, .04);
    --bs-btn-border-color: #5b7268;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #7e9a8e;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #324a40;
    --bs-btn-active-border-color: #8fad9f;
}

/* Acceso compacto al simulador */
#main .cf-consejo-ver .cf-consejo-sim-mini {
    background-color: var(--cf-ui-brand);
    color: #fff;
    border-radius: 14px;
    padding: 1.4rem;
    box-shadow: var(--cf-ui-shadow);
}
[data-bs-theme="dark"] #main .cf-consejo-ver .cf-consejo-sim-mini {
    background-color: #165243;
    border: 1px solid #2a6f5d;
}
#main .cf-consejo-ver .cf-consejo-sim-mini h2 {
    color: #fff;
    font-size: 1.05rem;
    font-weight: 700;
    margin: 0 0 .4rem;
}
#main .cf-consejo-ver .cf-consejo-sim-mini p {
    color: #e4f3ec;
    font-size: .88rem;
    line-height: 1.55;
    margin: 0 0 1rem;
}
#main .cf-consejo-ver .cf-consejo-sim-btn {
    background-color: #ffffff;
    border-color: #ffffff;
    color: #064e3b;
    font-weight: 600;
    padding: .55rem 1rem;
    border-radius: 7px;
}
#main .cf-consejo-ver .cf-consejo-sim-btn:hover,
#main .cf-consejo-ver .cf-consejo-sim-btn:focus {
    background-color: #ecf6f1;
    border-color: #ecf6f1;
    color: #064e3b;
}

/* Consejos relacionados */
#main .cf-consejo-ver .cf-consejo-related-card {
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    border-radius: 14px;
    box-shadow: var(--cf-ui-shadow);
    padding: 1.25rem;
}
#main .cf-consejo-ver .cf-consejo-related-item {
    display: block;
    padding: .85rem .9rem;
    border: 1px solid var(--cf-ui-border);
    border-radius: 10px;
    background-color: var(--cf-ui-bg);
    color: var(--cf-ui-text);
    text-decoration: none;
    transition: border-color .15s ease, background-color .15s ease;
}
#main .cf-consejo-ver .cf-consejo-related-item + .cf-consejo-related-item {
    margin-top: .65rem;
}
#main .cf-consejo-ver .cf-consejo-related-item:hover {
    border-color: var(--cf-ui-brand);
    background-color: var(--cf-ui-hover);
}
#main .cf-consejo-ver .cf-consejo-related-title {
    display: block;
    font-weight: 600;
    font-size: .92rem;
    color: var(--cf-ui-text);
    margin-bottom: .25rem;
}
#main .cf-consejo-ver .cf-consejo-related-excerpt {
    display: block;
    font-size: .82rem;
    line-height: 1.5;
    color: var(--cf-ui-muted);
}

@media (max-width: 575.98px) {
    #main .cf-consejo-ver .cf-consejo-article-footer .btn {
        width: 100%;
        justify-content: center;
    }
}
CSS, [], 'cf-consejo-ver');
?>
<div class="consejo-ver cf-consejo-ver">

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <article class="cf-consejo-article">
                <header class="cf-consejo-article-header">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div class="min-w-0">
                            <span class="badge cf-badge-primario cf-consejo-badge">
                                <?= Html::encode($model->categoria) ?>
                            </span>
                            <h1 class="cf-consejo-article-title"><?= Html::encode($model->titulo) ?></h1>
                            <?php if ($model->fecha_publicacion): ?>
                                <p class="cf-consejo-article-meta mb-0">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                                        <path d="M16 2v4M8 2v4M3 10h18"/>
                                    </svg>
                                    <span>
                                        Publicado el
                                        <time datetime="<?= Html::encode($fmt->asDate($model->fecha_publicacion, 'php:Y-m-d')) ?>">
                                            <?= Html::encode($fmt->asDate($model->fecha_publicacion)) ?>
                                        </time>
                                    </span>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="d-none d-sm-block flex-shrink-0">
                            <?= $ilustracionHeader ?>
                        </div>
                    </div>
                </header>

                <div class="cf-consejo-article-body">
                    <?php if ($model->resumen): ?>
                        <p class="cf-consejo-lead-box"><?= Html::encode($model->resumen) ?></p>
                    <?php endif; ?>

                    <div class="cf-consejo-contenido">
                        <?= $fmt->asNtext($model->contenido) ?>
                    </div>

                    <footer class="cf-consejo-article-footer">
                        <?= Html::a(
                            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M5 12h14"/></svg> Volver a los consejos',
                            ['publicos'],
                            ['class' => 'btn btn-outline-secondary']
                        ) ?>
                        <?= Html::a(
                            'Más sobre ' . Html::encode($model->categoria),
                            ['publicos', 'categoria' => $model->categoria],
                            ['class' => 'btn btn-outline-primary']
                        ) ?>
                    </footer>
                </div>
            </article>
        </div>

        <aside class="col-lg-4">
            <section class="cf-consejo-sim-mini mb-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="2" width="16" height="20" rx="2"/>
                        <path d="M8 6h8M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h8"/>
                    </svg>
                    <h2 class="mb-0">Pon en práctica lo aprendido</h2>
                </div>
                <p>
                    Organiza tus ingresos con la regla 50/30/20 en nuestro simulador gratuito.
                </p>
                <?= Html::a('Abrir simulador', $urlSimulador, ['class' => 'btn cf-consejo-sim-btn btn-sm']) ?>
            </section>

            <?php if ($relacionados): ?>
                <section class="cf-consejo-related-card">
                    <h2 class="h6 fw-bold mb-3">Otros consejos de <?= Html::encode($model->categoria) ?></h2>
                    <div>
                        <?php foreach ($relacionados as $relacionado): ?>
                            <?= Html::a(
                                '<span class="cf-consejo-related-title">' . Html::encode($relacionado->titulo) . '</span>'
                                . '<span class="cf-consejo-related-excerpt">' . Html::encode($relacionado->getExtracto(85)) . '</span>',
                                ['ver', 'id' => $relacionado->id],
                                ['class' => 'cf-consejo-related-item']
                            ) ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </aside>
    </div>

</div>
