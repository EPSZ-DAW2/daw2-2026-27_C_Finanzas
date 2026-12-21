<?php

declare(strict_types=1);

use yii\helpers\Html;

$usuario = Yii::$app->user;
$secciones = [
    'General' => [['Panel de flujo de caja', '/panel/index', 'dashboard']],
    'Mis finanzas' => [
        ['Movimientos', '/transaccion/index', 'arrows'], ['Cuentas', '/cuenta/index', 'wallet'],
        ['Presupuestos', '/presupuesto/index', 'chart'], ['Metas de ahorro', '/meta/index', 'target'],
        ['Vencimientos', '/vencimiento/index', 'calendar'], ['Informes', '/informe/index', 'report'],
    ],
    'Espacios compartidos' => [['Mis grupos', '/grupo/index', 'users']],
    'Comunicación' => [['Avisos', '/usuario-aviso/index', 'bell'], ['Mi perfil', '/usuario/perfil', 'user']],
    'Recursos' => [['Inicio', '/site/index', 'home'], ['Consejos', '/consejo/publicos', 'report'], ['Simulador', '/presupuesto/simulador', 'chart']],
];
if ($usuario->can('admin')) {
    $secciones['Administración'] = [
        ['Usuarios', '/usuario/index', 'users'], ['Categorías', '/categoria/index', 'chart'], ['Etiquetas', '/etiqueta/index', 'tag'],
        ['Consejos', '/consejo/index', 'report'], ['Consultas e incidencias', '/usuario-aviso/admin', 'bell'],
    ];
}
if ($usuario->can('sysadmin')) {
    $secciones['Sistema'] = [
        ['Roles y permisos', '/rbac/index', 'users'], ['Configuración', '/configuracion/index', 'settings'],
        ['Registros (log)', '/registro/index', 'report'], ['Copias de seguridad', '/copia-seguridad/index', 'wallet'],
    ];
}
$iconos = [
    'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'arrows'=>'<path d="M4 7h16l-4-4m4 14H4l4 4M20 7l-4 4M4 17l4-4"/>',
    'wallet'=>'<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M3 9h18m-5 5h5"/>',
    'chart'=>'<path d="M12 3v9h9A9 9 0 1 1 12 3Z M15 3a7 7 0 0 1 6 6h-6Z"/>',
    'target'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
    'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>',
    'report'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8m-8 4h8m-8 4h5"/>',
    'users'=>'<circle cx="9" cy="7" r="3"/><path d="M2 21v-3a7 7 0 0 1 14 0v3M16 4a3 3 0 0 1 0 6m2 4a5 5 0 0 1 4 5v2"/>',
    'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
    'user'=>'<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    'home'=>'<path d="m3 10 9-7 9 7v11h-7v-7h-4v7H3Z"/>',
    'tag'=>'<path d="M3 3h8l10 10-8 8L3 11Z"/><circle cx="7" cy="7" r="1"/>',
    'settings'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4M5 5l3 3m8 8 3 3M5 19l3-3m8-8 3-3"/>',
];
$ruta = '/' . Yii::$app->controller->route;
?>
<aside id="cf-sidebar" class="offcanvas-lg offcanvas-start cf-sidebar" tabindex="-1" aria-labelledby="cf-sidebar-title">
    <div class="offcanvas-header d-lg-none">
        <h2 class="offcanvas-title fs-5" id="cf-sidebar-title">Navegación</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#cf-sidebar" aria-label="Cerrar"></button>
    </div>
    <nav class="offcanvas-body cf-sidebar-nav" aria-label="Navegación principal">
        <?php foreach ($secciones as $titulo => $items): ?>
            <div class="cf-nav-section">
                <div class="cf-nav-title"><?= Html::encode($titulo) ?></div>
                <?php foreach ($items as [$label, $url, $icono]): ?>
                    <?php $activo = $ruta === $url || ($url === '/usuario/perfil' && in_array($ruta, ['/usuario/editar-perfil', '/usuario/cambiar-password'], true)); ?>
                    <?= Html::a('<svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $iconos[$icono] . '</svg><span>' . Html::encode($label) . '</span>', [$url], ['class' => 'cf-nav-link' . ($activo ? ' active' : ''), 'aria-current' => $activo ? 'page' : null]) ?>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
    </nav>
</aside>
