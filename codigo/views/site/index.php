<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var app\models\Consejo[] $consejosDestacados */

use yii\helpers\Html;
use yii\helpers\StringHelper;

$consejosDestacados = $consejosDestacados ?? [];

$usuario = Yii::$app->user;
$esInvitado = $usuario->isGuest;
$identidad = $usuario->identity;
$nombreUsuario = !$esInvitado
    ? (trim((string) ($identidad?->nombre ?? '')) ?: ($identidad?->username ?? 'usuario'))
    : '';

$this->title = Yii::$app->name . ' — Gestión de finanzas personales y compartidas';
$this->params['meta_description'] = 'Organiza tus ingresos, gastos, presupuestos, metas de ahorro y grupos compartidos desde Control de Finanzas.';
$this->params['meta_keywords'] = 'control de finanzas, finanzas personales, presupuestos, ahorro, simulador 50/30/20, gastos compartidos';

// Iconos SVG en línea para mantener coherencia con el resto del portal sin dependencias externas.
$iconoPanel = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/></svg>';
$iconoMovimientos = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3v18"/><path d="m21 7-4-4-4 4"/><path d="M7 21V3"/><path d="m3 17 4 4 4-4"/></svg>';
$iconoPresupuesto = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-9-9"/><path d="M21 12h-9V3a9 9 0 0 1 9 9Z"/></svg>';
$iconoGrupos = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
$iconoMetas = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/></svg>';
$iconoCalendario = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>';
$iconoCalculadora = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8"/><path d="M8 10h.01"/><path d="M12 10h.01"/><path d="M16 10h.01"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h8"/></svg>';

$funcionalidades = [
    [
        'icono' => $iconoPanel,
        'titulo' => 'Panel de flujo de caja',
        'texto' => 'Consulta de un vistazo tu saldo disponible, ingresos y gastos del mes, balance neto y gráficas interactivas por categoría.',
    ],
    [
        'icono' => $iconoMovimientos,
        'titulo' => 'Movimientos y recibos digitales',
        'texto' => 'Registra ingresos y gastos por cuenta, categoría y etiquetas temáticas, adjuntando tickets o facturas en imagen o PDF.',
    ],
    [
        'icono' => $iconoPresupuesto,
        'titulo' => 'Presupuestos con alertas',
        'texto' => 'Fija límites semanales, mensuales o anuales por categoría y recibe avisos automáticos al acercarte a tu tope de gasto.',
    ],
    [
        'icono' => $iconoGrupos,
        'titulo' => 'Finanzas compartidas en grupo',
        'texto' => 'Organiza gastos de familia o piso compartido con permisos por integrante: lectura, colaborador o gestor de grupo.',
    ],
    [
        'icono' => $iconoMetas,
        'titulo' => 'Metas de ahorro',
        'texto' => 'Define objetivos con fecha límite e importe meta, registra aportaciones y sigue el porcentaje de avance en tiempo real.',
    ],
    [
        'icono' => $iconoCalendario,
        'titulo' => 'Vencimientos e informes',
        'texto' => 'Recibe recordatorios preventivos de pagos próximos y genera resúmenes periódicos de rendimiento exportables.',
    ],
];

$accesosRapidos = [
    ['titulo' => 'Panel de flujo de caja', 'descripcion' => 'Resumen de saldos y gráficas', 'url' => ['/panel/index']],
    ['titulo' => 'Movimientos', 'descripcion' => 'Ingresos, gastos y recibos', 'url' => ['/transaccion/index']],
    ['titulo' => 'Cuentas', 'descripcion' => 'Efectivo, banco y tarjetas', 'url' => ['/cuenta/index']],
    ['titulo' => 'Presupuestos', 'descripcion' => 'Límites y consumo actual', 'url' => ['/presupuesto/index']],
    ['titulo' => 'Metas de ahorro', 'descripcion' => 'Objetivos y aportaciones', 'url' => ['/meta/index']],
    ['titulo' => 'Vencimientos', 'descripcion' => 'Pagos programados', 'url' => ['/vencimiento/index']],
    ['titulo' => 'Informes', 'descripcion' => 'Resúmenes y exportación', 'url' => ['/informe/index']],
    ['titulo' => 'Mis grupos', 'descripcion' => 'Espacios compartidos', 'url' => ['/grupo/index']],
];
?>
<div class="site-index">

    <!-- Banner principal -->
    <section class="hero-banner text-white rounded-4 p-4 p-lg-5 mb-5 position-relative overflow-hidden shadow-sm">
        <div class="row align-items-center g-4 position-relative">
            <div class="col-lg-7">
                <?php if ($esInvitado): ?>
                    <span class="cf-hero-eyebrow mb-3">Finanzas personales y compartidas</span>
                    <h1 class="display-5 fw-bold mb-3">
                        Controla tu economía diaria con claridad
                    </h1>
                    <p class="lead opacity-75 mb-4 hero-lead">
                        Planifica presupuestos por categoría, registra ingresos y gastos,
                        comparte cuentas en grupo y alcanza tus metas de ahorro desde un único portal.
                    </p>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <?= Html::a(
                            'Probar el simulador',
                            ['/presupuesto/simulador'],
                            ['class' => 'btn btn-light btn-lg fw-semibold px-4'],
                        ) ?>
                        <?= Html::a(
                            'Crear cuenta',
                            ['/usuario/registro'],
                            ['class' => 'btn btn-outline-light btn-lg px-4'],
                        ) ?>
                        <?= Html::a(
                            'Iniciar sesión',
                            ['/site/login'],
                            ['class' => 'btn btn-link text-white text-decoration-none fw-semibold px-2'],
                        ) ?>
                    </div>
                <?php else: ?>
                    <span class="cf-hero-eyebrow mb-3">Tu espacio financiero</span>
                    <h1 class="display-6 fw-bold mb-3">
                        Hola, <?= Html::encode($nombreUsuario) ?>
                    </h1>
                    <p class="lead opacity-75 mb-4 hero-lead">
                        Accede a tu panel de flujo de caja o entra directamente en tus presupuestos,
                        grupos compartidos, vencimientos e informes.
                    </p>
                    <div class="d-flex gap-2 flex-wrap">
                        <?= Html::a(
                            'Ir al panel de flujo de caja',
                            ['/panel/index'],
                            ['class' => 'btn btn-light btn-lg fw-semibold px-4'],
                        ) ?>
                        <?= Html::a(
                            'Mis presupuestos',
                            ['/presupuesto/index'],
                            ['class' => 'btn btn-outline-light btn-lg px-4'],
                        ) ?>
                        <?= Html::a(
                            'Mis grupos',
                            ['/grupo/index'],
                            ['class' => 'btn btn-outline-light btn-lg px-4'],
                        ) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5 d-none d-lg-block">
                <div class="cf-hero-preview rounded-4 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small text-uppercase fw-semibold opacity-75">Resumen orientativo</span>
                        <span class="badge text-bg-light text-dark">Regla 50 / 30 / 20</span>
                    </div>
                    <svg viewBox="0 0 320 120" width="100%" aria-hidden="true" class="mb-3">
                        <g stroke="#FFFFFF" opacity=".16">
                            <path d="M0 24H320"/>
                            <path d="M0 56H320"/>
                            <path d="M0 88H320"/>
                        </g>
                        <path d="M0 98 L50 82 L100 88 L155 56 L210 64 L265 32 L320 18 V120 H0 Z" fill="#FFFFFF" opacity=".10"/>
                        <path d="M0 98 L50 82 L100 88 L155 56 L210 64 L265 32 L320 18" fill="none" stroke="#A7E4CE" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        <g fill="#E5F5EF">
                            <circle cx="50" cy="82" r="4"/>
                            <circle cx="100" cy="88" r="4"/>
                            <circle cx="155" cy="56" r="4"/>
                            <circle cx="210" cy="64" r="4"/>
                            <circle cx="265" cy="32" r="4"/>
                        </g>
                    </svg>
                    <div class="row g-2 text-center small">
                        <div class="col-4">
                            <div class="rounded-3 p-2 bg-white bg-opacity-10">
                                <div class="fw-bold">50 %</div>
                                <div class="opacity-75">Necesidades</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rounded-3 p-2 bg-white bg-opacity-10">
                                <div class="fw-bold">30 %</div>
                                <div class="opacity-75">Personal</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rounded-3 p-2 bg-white bg-opacity-10">
                                <div class="fw-bold">20 %</div>
                                <div class="opacity-75">Ahorro</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if (!$esInvitado): ?>
        <!-- Accesos rápidos para usuarios con sesión iniciada -->
        <section class="mb-5" aria-labelledby="titulo-accesos">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                <div>
                    <h2 id="titulo-accesos" class="h4 fw-bold mb-1">Accesos rápidos</h2>
                    <p class="text-body-secondary small mb-0">
                        Navega directamente a las principales secciones de tu área privada.
                    </p>
                </div>
                <?= Html::a('Mi perfil', ['/usuario/perfil'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
            </div>

            <div class="row g-3">
                <?php foreach ($accesosRapidos as $acceso): ?>
                    <div class="col-sm-6 col-lg-3">
                        <?= Html::a(
                            '<div class="fw-semibold mb-1">' . Html::encode($acceso['titulo']) . '</div>'
                            . '<div class="small text-body-secondary">' . Html::encode($acceso['descripcion']) . '</div>',
                            $acceso['url'],
                            ['class' => 'card h-100 p-3 text-decoration-none text-reset border rounded-3 cf-quick-link'],
                        ) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($esInvitado): ?>
        <!-- Funcionalidades principales del portal -->
        <section class="mb-5" aria-labelledby="titulo-funcionalidades">
            <div class="mb-4">
                <h2 id="titulo-funcionalidades" class="h3 fw-bold mb-2">
                    Todo lo que necesitas para organizar tus finanzas
                </h2>
                <p class="text-body-secondary mb-0">
                    Herramientas claras pensadas tanto para tu economía personal como para gastos compartidos.
                </p>
            </div>

            <div class="row g-3">
                <?php foreach ($funcionalidades as $funcionalidad): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border-0 shadow-sm rounded-3 extension-card">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <span class="cf-feature-icon"><?= $funcionalidad['icono'] ?></span>
                                    <h3 class="h6 fw-bold mb-0"><?= Html::encode($funcionalidad['titulo']) ?></h3>
                                </div>
                                <p class="text-body-secondary small mb-0">
                                    <?= Html::encode($funcionalidad['texto']) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Acceso destacado al Simulador Público de Presupuestos -->
    <section class="cf-simulator-banner rounded-4 p-4 p-lg-5 mb-5" aria-labelledby="titulo-simulador">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-inline-flex align-items-center gap-2 mb-2">
                    <span class="cf-feature-icon"><?= $iconoCalculadora ?></span>
                    <span class="badge cf-badge-primario">Acceso libre sin registro</span>
                </div>
                <h2 id="titulo-simulador" class="h4 fw-bold mb-2">
                    Simulador público de presupuestos
                </h2>
                <p class="text-body-secondary mb-0">
                    Introduce tus ingresos mensuales estimados y comprueba cómo repartirlos entre
                    necesidades, ocio y ahorro siguiendo la regla 50/30/20 antes de crear tu cuenta.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <?= Html::a(
                    'Abrir simulador',
                    ['/presupuesto/simulador'],
                    ['class' => 'btn btn-finanzas btn-lg px-4'],
                ) ?>
            </div>
        </div>
    </section>

    <!-- Consejos de educación financiera -->
    <section class="mb-5" aria-labelledby="titulo-consejos">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
            <div>
                <h2 id="titulo-consejos" class="h3 fw-bold mb-1">
                    Consejos de educación financiera
                </h2>
                <p class="text-body-secondary mb-0">
                    Ideas prácticas sobre ahorro, presupuestos y economía doméstica.
                </p>
            </div>
            <?= Html::a(
                'Ver todos los consejos',
                ['/consejo/publicos'],
                ['class' => 'btn btn-outline-secondary'],
            ) ?>
        </div>

        <?php if (!empty($consejosDestacados)): ?>
            <div class="row g-3">
                <?php foreach ($consejosDestacados as $consejo): ?>
                    <?php
                    $extracto = trim((string) ($consejo->resumen ?: $consejo->contenido));
                    $extracto = StringHelper::truncate($extracto, 150);
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="card h-100 border-0 shadow-sm rounded-3 extension-card">
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <span class="badge cf-badge-primario">
                                        <?= Html::encode($consejo->categoria ?: 'Finanzas') ?>
                                    </span>
                                    <?php if (!empty($consejo->fecha_publicacion)): ?>
                                        <span class="small text-body-secondary">
                                            <?= Html::encode(Yii::$app->formatter->asDate($consejo->fecha_publicacion, 'php:d/m/Y')) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="h6 fw-bold mb-2">
                                    <?= Html::encode($consejo->titulo) ?>
                                </h3>
                                <p class="text-body-secondary small mb-0 flex-grow-1">
                                    <?= Html::encode($extracto) ?>
                                </p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h3 class="h6 fw-bold mb-1">Aprende a mejorar tu salud financiera</h3>
                        <p class="text-body-secondary small mb-0">
                            Consulta los artículos y guías publicadas en la sección de educación financiera.
                        </p>
                    </div>
                    <?= Html::a(
                        'Explorar consejos',
                        ['/consejo/publicos'],
                        ['class' => 'btn btn-sm btn-finanzas'],
                    ) ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($esInvitado): ?>
        <!-- Llamada final a la acción para visitantes -->
        <section class="card border-0 shadow-sm rounded-4 bg-body-tertiary">
            <div class="card-body p-4 p-lg-5 text-center">
                <h2 class="h4 fw-bold mb-2">Empieza hoy a organizar tu economía</h2>
                <p class="text-body-secondary mb-4 mx-auto" style="max-width: 540px;">
                    Crea tu cuenta gratuita para registrar movimientos, configurar presupuestos con alertas
                    y gestionar finanzas compartidas.
                </p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <?= Html::a(
                        'Registrarse ahora',
                        ['/usuario/registro'],
                        ['class' => 'btn btn-finanzas btn-lg px-4'],
                    ) ?>
                    <?= Html::a(
                        'Ya tengo cuenta',
                        ['/site/login'],
                        ['class' => 'btn btn-outline-secondary btn-lg px-4'],
                    ) ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</div>
