<?php

use app\models\Consejo;
use yii\helpers\Html;
use yii\helpers\Url;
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
$total = (int) $dataProvider->getTotalCount();
$urlSimulador = Url::to(['/presupuesto/simulador']);

$normalizarTematica = static function (?string $categoria): string {
    $texto = mb_strtolower(trim((string) $categoria), 'UTF-8');
    $reemplazos = [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'ü' => 'u',
    ];
    return strtr($texto, $reemplazos);
};

$renderIlustracionTematica = static function (?string $categoria) use ($normalizarTematica): array {
    $clave = $normalizarTematica($categoria);

    if (strpos($clave, 'ahorr') !== false) {
        return [
            'clase' => 'cf-consejo-media-ahorro',
            'svg' => <<<'SVG'
<svg class="cf-consejo-card-svg" viewBox="0 0 240 120" width="220" height="110" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="120" cy="64" r="46" fill="var(--cf-consejo-svg-halo)"/>
    <ellipse cx="120" cy="103" rx="50" ry="5.5" fill="var(--cf-consejo-svg-shadow)"/>
    <circle cx="116" cy="24" r="14.5" fill="#d99b26"/>
    <circle cx="116" cy="24" r="11.5" fill="#f7c95c"/>
    <circle cx="116" cy="24" r="9" stroke="#d99b26" stroke-width="1.2" stroke-dasharray="2 2"/>
    <text x="116" y="29" text-anchor="middle" font-size="13.5" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="#7a4e00">€</text>
    <path d="M92 22l-5-3M140 22l5-3M116 4v4" stroke="#d99b26" stroke-width="2" stroke-linecap="round"/>
    <path d="M74 68c-11-1.5-13-11-5-13 4-1 6 3.5 2.5 5.5" stroke="#175747" stroke-width="3.5" stroke-linecap="round" fill="none"/>
    <rect x="90" y="86" width="12" height="16" rx="5" fill="#12473a"/>
    <rect x="134" y="86" width="12" height="16" rx="5" fill="#12473a"/>
    <ellipse cx="118" cy="70" rx="43" ry="29" fill="#1f6f5c"/>
    <path d="M88 57c10-9 28-13 44-9" stroke="#75d6a5" stroke-opacity="0.45" stroke-width="3" stroke-linecap="round"/>
    <path d="M137 47l9-12c2-2.5 6-1 6.5 2.2l1.5 11.8-17-2Z" fill="#12473a"/>
    <path d="M141 46.5l5.5-7.5c1-1.3 3.2-.5 3.4 1.2l.8 6.8-9.7-.5Z" fill="#3a8f79"/>
    <rect x="154" y="61" width="17" height="19" rx="7.5" fill="#2e856d"/>
    <circle cx="160.5" cy="70.5" r="1.8" fill="#064e3b"/>
    <circle cx="166" cy="70.5" r="1.8" fill="#064e3b"/>
    <circle cx="143.5" cy="61.5" r="3" fill="#064e3b"/>
    <circle cx="144.5" cy="60.5" r="1" fill="#ffffff"/>
    <rect x="104" y="43.5" width="24" height="5" rx="2.5" fill="#064e3b"/>
    <circle cx="64" cy="40" r="3" fill="#75d6a5" fill-opacity="0.7"/>
    <circle cx="180" cy="44" r="2.5" fill="#f7c95c"/>
</svg>
SVG,
        ];
    }

    if (strpos($clave, 'presupuest') !== false) {
        return [
            'clase' => 'cf-consejo-media-presupuestos',
            'svg' => <<<'SVG'
<svg class="cf-consejo-card-svg" viewBox="0 0 240 120" width="220" height="110" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="102" cy="60" r="46" fill="var(--cf-consejo-svg-halo)"/>
    <circle cx="102" cy="60" r="31" stroke="#064e3b" stroke-width="17" stroke-dasharray="94 194.78" stroke-dashoffset="0" transform="rotate(-90 102 60)"/>
    <circle cx="102" cy="60" r="31" stroke="#2d8c73" stroke-width="17" stroke-dasharray="56 194.78" stroke-dashoffset="-97.5" transform="rotate(-90 102 60)"/>
    <circle cx="102" cy="60" r="31" stroke="#e9b44c" stroke-width="17" stroke-dasharray="36 194.78" stroke-dashoffset="-157" transform="rotate(-90 102 60)"/>
    <circle cx="102" cy="60" r="21" fill="var(--cf-consejo-donut-core)"/>
    <text x="102" y="58" text-anchor="middle" font-size="11" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="var(--cf-consejo-svg-ink)">50/30</text>
    <text x="102" y="70" text-anchor="middle" font-size="9.5" font-weight="600" font-family="system-ui, -apple-system, sans-serif" fill="var(--cf-consejo-svg-muted)">20%</text>
    <g transform="translate(154 36)">
        <circle cx="5" cy="6" r="4.5" fill="#064e3b"/>
        <rect x="16" y="2.5" width="44" height="7" rx="3.5" fill="var(--cf-consejo-svg-bar-strong)"/>
        <circle cx="5" cy="24" r="4.5" fill="#2d8c73"/>
        <rect x="16" y="20.5" width="34" height="7" rx="3.5" fill="var(--cf-consejo-svg-bar-mid)"/>
        <circle cx="5" cy="42" r="4.5" fill="#e9b44c"/>
        <rect x="16" y="38.5" width="26" height="7" rx="3.5" fill="var(--cf-consejo-svg-bar-soft)"/>
    </g>
    <circle cx="54" cy="30" r="3" fill="#75d6a5" fill-opacity="0.7"/>
    <circle cx="196" cy="26" r="2.5" fill="#e9b44c"/>
</svg>
SVG,
        ];
    }

    return [
        'clase' => 'cf-consejo-media-general',
        'svg' => <<<'SVG'
<svg class="cf-consejo-card-svg" viewBox="0 0 240 120" width="220" height="110" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle cx="120" cy="60" r="46" fill="var(--cf-consejo-svg-halo)"/>
    <rect x="64" y="24" width="112" height="72" rx="12" fill="var(--cf-consejo-svg-card)" stroke="var(--cf-consejo-svg-stroke)" stroke-width="1.5"/>
    <path d="M78 82h84" stroke="var(--cf-consejo-svg-stroke)" stroke-width="1.5" stroke-linecap="round"/>
    <rect x="84" y="60" width="14" height="22" rx="4" fill="#9cd3be"/>
    <rect x="104" y="50" width="14" height="32" rx="4" fill="#3a9078"/>
    <rect x="124" y="42" width="14" height="40" rx="4" fill="#1f6f5c"/>
    <rect x="144" y="34" width="14" height="48" rx="4" fill="#064e3b"/>
    <path d="M88 49l22-9 20-5 21-10" stroke="#1f6f5c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
    <circle cx="151" cy="25" r="7" fill="#f7c95c" stroke="#d99b26" stroke-width="1.8"/>
    <circle cx="50" cy="40" r="3.5" fill="#75d6a5" fill-opacity="0.7"/>
    <circle cx="192" cy="76" r="3" fill="#f7c95c"/>
</svg>
SVG,
    ];
};

$this->registerCss(<<<'CSS'
#main .cf-consejos-portal {
    --cf-consejo-hero-bg: #e7f3ed;
    --cf-consejo-hero-border: #cde3d8;
    --cf-consejo-media-ahorro: #e7f4ee;
    --cf-consejo-media-presupuestos: #e6f1f0;
    --cf-consejo-media-general: #ebf4ef;
    --cf-consejo-svg-halo: rgba(31, 111, 92, .10);
    --cf-consejo-svg-shadow: rgba(6, 78, 59, .14);
    --cf-consejo-donut-core: #f5faf7;
    --cf-consejo-svg-ink: #172b25;
    --cf-consejo-svg-muted: #52635d;
    --cf-consejo-svg-card: #ffffff;
    --cf-consejo-svg-stroke: #cde0d7;
    --cf-consejo-svg-bar-strong: #175747;
    --cf-consejo-svg-bar-mid: #4e9d87;
    --cf-consejo-svg-bar-soft: #96cbb8;
    min-width: 0;
}
[data-bs-theme="dark"] #main .cf-consejos-portal {
    --cf-consejo-hero-bg: #182f28;
    --cf-consejo-hero-border: #2b4a3f;
    --cf-consejo-media-ahorro: #1a332b;
    --cf-consejo-media-presupuestos: #193033;
    --cf-consejo-media-general: #1b312a;
    --cf-consejo-svg-halo: rgba(117, 214, 165, .10);
    --cf-consejo-svg-shadow: rgba(0, 0, 0, .35);
    --cf-consejo-donut-core: #193033;
    --cf-consejo-svg-ink: #e5eee9;
    --cf-consejo-svg-muted: #aabdb4;
    --cf-consejo-svg-card: #1f332c;
    --cf-consejo-svg-stroke: #355449;
    --cf-consejo-svg-bar-strong: #75d6a5;
    --cf-consejo-svg-bar-mid: #50a489;
    --cf-consejo-svg-bar-soft: #3a6e5e;
}

/* Hero introductorio */
#main .cf-consejos-portal .cf-consejo-hero {
    background-color: var(--cf-consejo-hero-bg);
    border: 1px solid var(--cf-consejo-hero-border);
    border-radius: 16px;
    padding: clamp(1.5rem, 3.2vw, 2.75rem);
}
#main .cf-consejos-portal .cf-consejo-kicker {
    display: inline-block;
    margin-bottom: .75rem;
    padding: .28rem .72rem;
    border-radius: 999px;
    background-color: rgba(31, 111, 92, .12);
    color: var(--cf-ui-brand);
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .09em;
    text-transform: uppercase;
}
[data-bs-theme="dark"] #main .cf-consejos-portal .cf-consejo-kicker {
    background-color: rgba(117, 214, 165, .14);
    color: #75d6a5;
}
#main .cf-consejos-portal .cf-consejo-hero-title {
    margin: 0 0 .85rem;
    color: var(--cf-ui-text);
    font-size: clamp(1.7rem, 3vw, 2.45rem);
    font-weight: 750;
    line-height: 1.15;
    letter-spacing: -.03em;
}
#main .cf-consejos-portal .cf-consejo-hero-lead {
    margin: 0;
    max-width: 36rem;
    color: var(--cf-ui-muted);
    font-size: clamp(.98rem, 1.3vw, 1.08rem);
    line-height: 1.65;
}
#main .cf-consejos-portal .cf-consejo-hero-art {
    display: flex;
    justify-content: center;
    align-items: center;
}
#main .cf-consejos-portal .cf-consejo-hero-svg {
    width: 100%;
    max-width: 260px;
    height: auto;
    display: block;
}

/* Tarjeta de búsqueda */
#main .cf-consejos-portal .cf-consejo-search-card {
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    border-radius: 12px;
    box-shadow: var(--cf-ui-shadow);
    padding: 1.25rem 1.4rem;
}
#main .cf-consejos-portal .cf-consejo-search-label {
    color: var(--cf-ui-text);
    font-size: .88rem;
    font-weight: 600;
    margin-bottom: .5rem;
}
#main .cf-consejos-portal .cf-consejo-search-input-wrap {
    position: relative;
}
#main .cf-consejos-portal .cf-consejo-search-icon {
    position: absolute;
    left: .85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--cf-ui-muted);
    pointer-events: none;
    display: inline-flex;
}
#main .cf-consejos-portal .cf-consejo-search-input-wrap .form-control {
    padding-left: 2.55rem;
}
#main .cf-consejos-portal .cf-consejo-search-card .form-control,
#main .cf-consejos-portal .cf-consejo-search-card .form-select {
    min-height: 44px;
    background-color: var(--cf-ui-surface);
    color: var(--cf-ui-text);
}
#main .cf-consejos-portal .cf-consejo-search-card .btn {
    min-height: 44px;
    padding-inline: 1.15rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .45rem;
}
#main .cf-consejos-portal .btn-outline-secondary {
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
[data-bs-theme="dark"] #main .cf-consejos-portal .btn-outline-secondary {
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

/* Cabecera de resultados */
#main .cf-consejos-portal .cf-consejo-results-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .75rem;
    margin-bottom: 1.25rem;
}
#main .cf-consejos-portal .cf-consejo-results-title {
    margin: 0;
    color: var(--cf-ui-text);
    font-size: 1.25rem;
    font-weight: 700;
    letter-spacing: -.02em;
}
#main .cf-consejos-portal .cf-consejo-results-count {
    display: inline-flex;
    align-items: center;
    padding: .3rem .75rem;
    border-radius: 999px;
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    color: var(--cf-ui-muted);
    font-size: .84rem;
    font-weight: 600;
}

/* Tarjetas de consejos */
#main .cf-consejos-portal .cf-consejo-card {
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    border-radius: 14px;
    box-shadow: var(--cf-ui-shadow);
    overflow: hidden;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}
#main .cf-consejos-portal .cf-consejo-card:hover {
    transform: translateY(-3px);
    border-color: var(--cf-ui-brand);
    box-shadow: 0 10px 26px rgba(23, 43, 37, .09);
}
[data-bs-theme="dark"] #main .cf-consejos-portal .cf-consejo-card:hover {
    border-color: #5ea98b;
    box-shadow: 0 10px 28px rgba(0, 0, 0, .32);
}
#main .cf-consejos-portal .cf-consejo-card-media {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 152px;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--cf-ui-border);
}
#main .cf-consejos-portal .cf-consejo-media-ahorro {
    background-color: var(--cf-consejo-media-ahorro);
}
#main .cf-consejos-portal .cf-consejo-media-presupuestos {
    background-color: var(--cf-consejo-media-presupuestos);
}
#main .cf-consejos-portal .cf-consejo-media-general {
    background-color: var(--cf-consejo-media-general);
}
#main .cf-consejos-portal .cf-consejo-card-svg {
    max-width: 220px;
    width: 100%;
    height: auto;
    display: block;
}
#main .cf-consejos-portal .cf-consejo-card-body {
    padding: 1.35rem 1.4rem 1.45rem;
}
#main .cf-consejos-portal .cf-consejo-badge {
    padding: .38em .72em;
    border-radius: 999px;
    font-size: .76rem;
    font-weight: 600;
}
#main .cf-consejos-portal .cf-consejo-card-title {
    font-size: 1.12rem;
    font-weight: 700;
    line-height: 1.35;
    color: var(--cf-ui-text);
    margin: 0 0 .65rem;
}
#main .cf-consejos-portal .cf-consejo-card-excerpt {
    color: var(--cf-ui-muted);
    font-size: .92rem;
    line-height: 1.6;
    margin: 0;
}
#main .cf-consejos-portal .cf-consejo-read-more {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    margin-top: 1.1rem;
    color: var(--cf-ui-income);
    font-size: .9rem;
    font-weight: 600;
}
#main .cf-consejos-portal .cf-consejo-card:hover .cf-consejo-read-more {
    text-decoration: underline;
}

/* Estado vacío */
#main .cf-consejos-portal .cf-consejo-empty {
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    border-radius: 14px;
    box-shadow: var(--cf-ui-shadow);
    padding: clamp(2rem, 4vw, 3rem) 1.5rem;
    text-align: center;
}
#main .cf-consejos-portal .cf-consejo-empty-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 1rem;
    border-radius: 16px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: var(--cf-ui-avatar-bg);
    color: var(--cf-ui-income);
}

/* Paginación */
#main .cf-consejos-portal .pagination {
    --bs-pagination-color: var(--cf-ui-income);
    --bs-pagination-bg: var(--cf-ui-surface);
    --bs-pagination-border-color: var(--cf-ui-border);
    --bs-pagination-hover-color: var(--cf-ui-text);
    --bs-pagination-hover-bg: var(--cf-ui-hover);
    --bs-pagination-hover-border-color: var(--cf-ui-border);
    --bs-pagination-active-color: #fff;
    --bs-pagination-active-bg: var(--cf-ui-brand);
    --bs-pagination-active-border-color: var(--cf-ui-brand);
    --bs-pagination-disabled-color: var(--cf-ui-muted);
    --bs-pagination-disabled-bg: var(--cf-ui-bg);
    --bs-pagination-disabled-border-color: var(--cf-ui-border);
}

/* Banner inferior CTA al simulador */
#main .cf-consejos-portal .cf-consejo-cta {
    background-color: var(--cf-ui-brand);
    color: #fff;
    border-radius: 16px;
    padding: clamp(1.5rem, 3vw, 2.25rem) clamp(1.5rem, 3.2vw, 2.5rem);
    box-shadow: var(--cf-ui-shadow);
}
[data-bs-theme="dark"] #main .cf-consejos-portal .cf-consejo-cta {
    background-color: #165243;
    border: 1px solid #2a6f5d;
}
#main .cf-consejos-portal .cf-consejo-cta-title {
    margin: 0 0 .35rem;
    color: #fff;
    font-size: clamp(1.2rem, 2vw, 1.45rem);
    font-weight: 700;
    letter-spacing: -.02em;
}
#main .cf-consejos-portal .cf-consejo-cta-text {
    margin: 0;
    color: #e4f3ec;
    font-size: .95rem;
    line-height: 1.55;
}
#main .cf-consejos-portal .cf-consejo-cta-btn {
    background-color: #ffffff;
    border-color: #ffffff;
    color: #064e3b;
    font-weight: 600;
    padding: .68rem 1.35rem;
    border-radius: 8px;
    white-space: nowrap;
}
#main .cf-consejos-portal .cf-consejo-cta-btn:hover,
#main .cf-consejos-portal .cf-consejo-cta-btn:focus {
    background-color: #ecf6f1;
    border-color: #ecf6f1;
    color: #064e3b;
}

@media (max-width: 767.98px) {
    #main .cf-consejos-portal .cf-consejo-search-card {
        padding: 1rem;
    }
    #main .cf-consejos-portal .cf-consejo-hero-svg {
        max-width: 210px;
    }
    #main .cf-consejos-portal .cf-consejo-cta-btn {
        width: 100%;
    }
}
@media (prefers-reduced-motion: reduce) {
    #main .cf-consejos-portal .cf-consejo-card {
        transition: none;
    }
    #main .cf-consejos-portal .cf-consejo-card:hover {
        transform: none;
    }
}
CSS, [], 'cf-consejos-portal');
?>
<div class="consejo-publicos cf-consejos-portal">

    <section class="cf-consejo-hero mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="cf-consejo-kicker">EDUCACIÓN FINANCIERA</span>
                <h1 class="cf-consejo-hero-title">Aprende a gestionar mejor tu dinero.</h1>
                <p class="cf-consejo-hero-lead">
                    Pequeños hábitos para mejorar tus finanzas y construir un futuro más tranquilo.
                </p>
            </div>
            <div class="col-lg-4 cf-consejo-hero-art">
                <svg class="cf-consejo-hero-svg" viewBox="0 0 280 200" width="260" height="186" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <circle cx="148" cy="106" r="76" fill="var(--cf-consejo-svg-halo)"/>
                    <ellipse cx="144" cy="180" rx="80" ry="7.5" fill="var(--cf-consejo-svg-shadow)"/>
                    <g transform="rotate(-8 130 88)">
                        <rect x="84" y="64" width="112" height="68" rx="11" fill="#46a388"/>
                        <rect x="96" y="76" width="32" height="6" rx="3" fill="#d7f2e7" fill-opacity="0.75"/>
                        <rect x="96" y="87" width="20" height="4.5" rx="2.25" fill="#d7f2e7" fill-opacity="0.5"/>
                    </g>
                    <g>
                        <circle cx="118" cy="54" r="18" fill="#d99b26"/>
                        <circle cx="118" cy="54" r="14.5" fill="#ffd57a"/>
                        <circle cx="118" cy="54" r="11.5" stroke="#d99b26" stroke-width="1.2" stroke-dasharray="2.5 2.5"/>
                        <text x="118" y="60" text-anchor="middle" font-size="16" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="#7a4e00">€</text>
                    </g>
                    <g>
                        <circle cx="188" cy="56" r="24" fill="#d99b26"/>
                        <circle cx="188" cy="56" r="19.5" fill="#f7c95c"/>
                        <circle cx="188" cy="56" r="15.5" stroke="#d99b26" stroke-width="1.4" stroke-dasharray="3 3"/>
                        <text x="188" y="64" text-anchor="middle" font-size="22" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="#7a4e00">€</text>
                    </g>
                    <g>
                        <circle cx="234" cy="96" r="14.5" fill="#d99b26"/>
                        <circle cx="234" cy="96" r="11.5" fill="#ffd57a"/>
                        <text x="234" y="101" text-anchor="middle" font-size="13.5" font-weight="700" font-family="system-ui, -apple-system, sans-serif" fill="#7a4e00">€</text>
                    </g>
                    <rect x="64" y="76" width="148" height="92" rx="16" fill="#064e3b"/>
                    <rect x="64" y="88" width="148" height="80" rx="15" fill="#1f6f5c"/>
                    <rect x="74" y="97" width="128" height="62" rx="10" stroke="#75d6a5" stroke-opacity="0.38" stroke-width="1.5" stroke-dasharray="4 4"/>
                    <rect x="168" y="113" width="52" height="32" rx="10" fill="#12473a"/>
                    <circle cx="184" cy="129" r="6" fill="#f7c95c"/>
                    <circle cx="184" cy="129" r="2.5" fill="#946200"/>
                    <circle cx="52" cy="70" r="4" fill="#75d6a5" fill-opacity="0.75"/>
                    <circle cx="234" cy="50" r="3.5" fill="#f7c95c"/>
                    <path d="M74 44v8M70 48h8" stroke="#1f6f5c" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
        </div>
    </section>

    <!-- Búsqueda pública (GET con nombres cortos: ?texto=&categoria=) -->
    <section class="cf-consejo-search-card mb-4" aria-label="Buscador de consejos">
        <?= Html::beginForm(['publicos'], 'get', ['role' => 'search']) ?>
            <label for="consejo-texto" class="form-label cf-consejo-search-label">Buscar consejos</label>
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-6">
                    <div class="cf-consejo-search-input-wrap">
                        <span class="cf-consejo-search-icon" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-4-4"/>
                            </svg>
                        </span>
                        <input type="search" id="consejo-texto" name="texto" class="form-control"
                               maxlength="100" placeholder="Buscar por palabra clave..."
                               value="<?= Html::encode($searchModel->texto) ?>">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <?= Html::dropDownList('categoria', $searchModel->categoria, $listaCategorias, [
                        'id' => 'consejo-categoria',
                        'class' => 'form-select',
                        'prompt' => 'Todas las temáticas',
                        'aria-label' => 'Filtrar por temática',
                    ]) ?>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-finanzas flex-fill">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="m20 20-4-4"/>
                        </svg>
                        Buscar
                    </button>
                    <?php if ($hayFiltros): ?>
                        <?= Html::a('Limpiar', ['publicos'], ['class' => 'btn btn-outline-secondary']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($searchModel->hasErrors()): ?>
                <p class="text-danger small mb-0 mt-2">
                    <?= Html::encode(implode(' ', $searchModel->getErrorSummary(true))) ?>
                </p>
            <?php endif; ?>
        <?= Html::endForm() ?>
    </section>

    <div class="cf-consejo-results-head">
        <h2 class="cf-consejo-results-title">Últimos consejos</h2>
        <span class="cf-consejo-results-count" aria-live="polite">
            <?= Html::encode(Yii::$app->formatter->asInteger($total)) ?>
            <?= $total === 1 ? 'consejo disponible' : 'consejos disponibles' ?>
        </span>
    </div>

    <?php if ($consejos): ?>
        <div class="row g-4 mb-4">
            <?php foreach ($consejos as $consejo): ?>
                <?php $ilustracion = $renderIlustracionTematica($consejo->categoria); ?>
                <div class="col-12 col-md-6">
                    <article class="card h-100 cf-consejo-card position-relative">
                        <div class="cf-consejo-card-media <?= $ilustracion['clase'] ?>">
                            <?= $ilustracion['svg'] ?>
                        </div>
                        <div class="card-body cf-consejo-card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <span class="badge cf-badge-primario cf-consejo-badge">
                                    <?= Html::encode($consejo->categoria) ?>
                                </span>
                                <?php if ($consejo->fecha_publicacion): ?>
                                    <time class="small text-body-secondary"
                                          datetime="<?= Html::encode(Yii::$app->formatter->asDate($consejo->fecha_publicacion, 'php:Y-m-d')) ?>">
                                        <?= Html::encode(Yii::$app->formatter->asDate($consejo->fecha_publicacion)) ?>
                                    </time>
                                <?php endif; ?>
                            </div>
                            <h3 class="cf-consejo-card-title">
                                <?= Html::a(Html::encode($consejo->titulo), ['ver', 'id' => $consejo->id], [
                                    'class' => 'text-reset text-decoration-none stretched-link',
                                ]) ?>
                            </h3>
                            <p class="cf-consejo-card-excerpt flex-grow-1">
                                <?= Html::encode($consejo->getExtracto(160)) ?>
                            </p>
                            <span class="cf-consejo-read-more" aria-hidden="true">Leer consejo &rarr;</span>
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
        <div class="cf-consejo-empty mb-4">
            <span class="cf-consejo-empty-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-4-4"/>
                    <path d="M8.5 11h5"/>
                </svg>
            </span>
            <h3 class="h5 fw-bold mb-2">
                <?= $hayFiltros ? 'No hay consejos que coincidan con tu búsqueda' : 'Todavía no hay consejos publicados' ?>
            </h3>
            <p class="text-body-secondary small mx-auto mb-3" style="max-width: 440px;">
                <?= $hayFiltros
                    ? 'Prueba con otras palabras clave o selecciona otra temática para explorar todos los artículos disponibles.'
                    : 'Vuelve pronto: estamos preparando nuevos artículos de educación financiera.' ?>
            </p>
            <?php if ($hayFiltros): ?>
                <?= Html::a('Ver todos los consejos', ['publicos'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="cf-consejo-cta mt-5 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2 class="cf-consejo-cta-title">Pon en práctica lo aprendido</h2>
            <p class="cf-consejo-cta-text">
                Organiza tus ingresos con nuestro simulador gratuito.
            </p>
        </div>
        <?= Html::a('Abrir simulador', $urlSimulador, ['class' => 'btn cf-consejo-cta-btn']) ?>
    </section>

</div>
