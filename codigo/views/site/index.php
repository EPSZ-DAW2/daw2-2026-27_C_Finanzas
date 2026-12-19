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
<div class="site-index cf-home">

    <section class="cf-home-hero mb-5">
        <div class="row align-items-center g-4 g-xl-5">
            <div class="col-lg-6">
                <?php if ($esInvitado): ?>
                    <p class="cf-home-kicker">Finanzas personales y compartidas</p>
                    <h1 class="cf-home-title">Tus finanzas.<br><span>Tus decisiones.</span></h1>
                    <p class="cf-home-lead">Gestiona tus ingresos, controla tus gastos y alcanza tus objetivos de ahorro desde un único espacio.</p>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <?= Html::a('Crear cuenta gratuita', ['/usuario/registro'], ['class' => 'btn btn-finanzas btn-lg']) ?>
                        <?= Html::a('Probar simulador', ['/presupuesto/simulador'], ['class' => 'btn btn-outline-primary btn-lg']) ?>
                        <?= Html::a('Iniciar sesión', ['/site/login'], ['class' => 'btn btn-link']) ?>
                    </div>
                <?php else: ?>
                    <p class="cf-home-kicker">Tu espacio financiero</p>
                    <h1 class="cf-home-title">Hola, <?= Html::encode($nombreUsuario) ?></h1>
                    <p class="cf-home-lead">Accede a tu panel de flujo de caja, presupuestos y espacios compartidos.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <?= Html::a('Ir al panel de flujo de caja', ['/panel/index'], ['class' => 'btn btn-finanzas btn-lg']) ?>
                        <?= Html::a('Mis presupuestos', ['/presupuesto/index'], ['class' => 'btn btn-outline-primary']) ?>
                        <?= Html::a('Mis grupos', ['/grupo/index'], ['class' => 'btn btn-outline-primary']) ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-lg-6">
                <div class="cf-home-preview">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <strong><?= $iconoPanel ?> Resumen financiero</strong><small class="text-body-secondary">Datos de ejemplo</small>
                    </div>
                    <div class="cf-home-balance"><small>Saldo disponible</small><strong>4.850,00 €</strong></div>
                    <div class="row g-2 my-2">
                        <div class="col-6"><div class="cf-home-stat"><small>Ingresos</small><strong class="importe-ingreso">2.100,00 €</strong></div></div>
                        <div class="col-6"><div class="cf-home-stat"><small>Gastos</small><strong class="importe-gasto">1.350,00 €</strong></div></div>
                    </div>
                    <div class="cf-home-stat"><strong class="small">Evolución mensual</strong>
                        <svg viewBox="0 0 300 110" width="100%" aria-hidden="true">
                            <g stroke="currentColor" opacity=".12"><path d="M0 25H300 M0 50H300 M0 75H300 M0 90H300"/></g>
                            <?php foreach ([45, 58, 50, 70, 63, 80] as $i => $altura): ?>
                                <rect x="<?= 12 + $i * 49 ?>" y="<?= 90 - $altura ?>" width="15" height="<?= $altura ?>" rx="2" fill="#1f6f5c"/>
                                <rect x="<?= 29 + $i * 49 ?>" y="<?= 90 - (int) ($altura * .64) ?>" width="15" height="<?= (int) ($altura * .64) ?>" rx="2" fill="#c98d8d"/>
                                <text x="<?= 28 + $i * 49 ?>" y="105" font-size="9" text-anchor="middle" fill="currentColor"><?= ['Jul','Ago','Sep','Oct','Nov','Dic'][$i] ?></text>
                            <?php endforeach; ?>
                        </svg>
                        <small class="text-body-secondary">Ingresos y gastos · Vista ilustrativa</small>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php if ($esInvitado): ?>
        <div class="cf-home-strip mb-5">
            <span><?= $iconoPanel ?> Gestión personal</span><span><?= $iconoGrupos ?> Espacios compartidos</span><span><?= $iconoMetas ?> Objetivos de ahorro</span>
        </div>
    <?php endif; ?>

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
                    Herramientas para cada decisión financiera
                </h2>
                <p class="text-body-secondary mb-0">
                    Herramientas claras pensadas tanto para tu economía personal como para gastos compartidos.
                </p>
            </div>

            <div class="row g-3">
                <?php foreach ($funcionalidades as $funcionalidad): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 cf-home-card">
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
    <section class="cf-home-simulator rounded-4 p-4 p-lg-5 mb-5" aria-labelledby="titulo-simulador">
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
                <div class="cf-home-rule mb-3" aria-label="50% necesidades, 30% ocio, 20% ahorro"><span>50%</span><span>30%</span><span>20%</span></div>
                <p class="small text-body-secondary">Necesidades · Ocio · Ahorro</p>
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
                    <div class="<?= count($consejosDestacados) === 1 ? 'col-md-12' : (count($consejosDestacados) === 2 ? 'col-lg-6' : 'col-lg-4') ?>">
                        <article class="card h-100 cf-home-card">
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
        <section class="cf-home-cta rounded-4">
            <div class="card-body p-4 p-lg-5 text-center">
                <h2 class="h4 fw-bold mb-2">Empieza hoy a organizar tu economía</h2>
                <p class="mb-4 mx-auto" style="max-width: 540px;">
                    Crea tu cuenta gratuita para registrar movimientos, configurar presupuestos con alertas
                    y gestionar finanzas compartidas.
                </p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <?= Html::a(
                        'Registrarse ahora',
                        ['/usuario/registro'],
                        ['class' => 'btn btn-light btn-lg px-4'],
                    ) ?>
                    <?= Html::a(
                        'Ya tengo cuenta',
                        ['/site/login'],
                        ['class' => 'btn btn-outline-light btn-lg px-4'],
                    ) ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</div>
