<?php

use app\models\GrupoMiembro;
use app\models\ResumenFinanciero;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

/** @var yii\web\View $this */
/** @var app\models\Grupo $model */
/** @var yii\data\ActiveDataProvider $miembros */

$this->title = $model->nombre;
$this->params['breadcrumbs'][] = ['label' => 'Grupos', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$esSysadmin = Yii::$app->user->can('sysadmin');
$esAdmin = Yii::$app->user->can('admin');
$puedeGestionar = $esSysadmin || $model->puedeGestionarlo();
$soyMiembroActivo = GrupoMiembro::permisoEnGrupo($model->id) !== null;
?>
<div class="grupo-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?php if ($puedeGestionar): ?>
            <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Invitar', ['invitar', 'id' => $model->id], ['class' => 'btn btn-success']) ?>
        <?php endif; ?>
        <?php if ($esSysadmin || $model->esResponsable()): ?>
            <?= Html::a('Borrar', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => '¿Seguro que quieres borrar este grupo?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif; ?>
        <?php if ($soyMiembroActivo && !$model->esResponsable()): ?>
            <?= Html::a('Salir del grupo', ['salir', 'id' => $model->id], [
                'class' => 'btn btn-outline-danger',
                'data' => [
                    'confirm' => '¿Seguro que quieres salir de este grupo?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif; ?>
        <?= Html::a('Volver', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'nombre',
            'descripcion:ntext',
            'divisa',
            [
                'attribute' => 'gestor_usuario_id',
                'value' => $model->gestorUsuario ? $model->gestorUsuario->nick : '-',
            ],
            'crea_fecha:datetime',
            'modi_fecha:datetime',
            [
                'attribute' => 'notas_admin',
                'format' => 'ntext',
                'visible' => $esAdmin,
            ],
        ],
    ]) ?>

    <h2 class="h4 mt-4">Resumen de este mes</h2>

    <?php
    // Usa el motor común de cálculo de C1 (ResumenFinanciero, de Daniela).
    // Solo para miembros activos: el motor rechaza a quien no es miembro (por ejemplo, el sysadmin).
    $resumen = null;
    $saldo = null;
    if ($soyMiembroActivo) {
        try {
            [$desdeMes, $hastaMes] = ResumenFinanciero::rangoMes();
            $resumen = ResumenFinanciero::totales(Yii::$app->user->id, $model->id, $desdeMes, $hastaMes);
            $saldo = ResumenFinanciero::saldoTotal(Yii::$app->user->id, $model->id);
        } catch (\Throwable $e) {
            Yii::warning('Resumen del grupo ' . $model->id . ' no disponible: ' . $e->getMessage(), __METHOD__);
            $resumen = null;
        }
    }
    $fmt = Yii::$app->formatter;
    ?>
    <?php if (!$soyMiembroActivo): ?>
        <p class="text-muted">Solo los miembros del grupo ven su resumen financiero.</p>
    <?php elseif ($resumen === null): ?>
        <p class="text-muted">El resumen no está disponible en este momento.</p>
    <?php else: ?>
        <div class="row g-2 mb-2">
            <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
                <div class="text-muted small">Ingresos del mes</div>
                <div class="fs-5 importe-ingreso"><?= $fmt->asCurrency($resumen['ingresos'], $model->divisa) ?></div>
            </div></div></div>
            <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
                <div class="text-muted small">Gastos del mes</div>
                <div class="fs-5 importe-gasto"><?= $fmt->asCurrency($resumen['gastos'], $model->divisa) ?></div>
            </div></div></div>
            <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
                <div class="text-muted small">Balance del mes</div>
                <div class="fs-5 <?= $resumen['balance'] < 0 ? 'importe-gasto' : 'importe-ingreso' ?>"><?= $fmt->asCurrency($resumen['balance'], $model->divisa) ?></div>
            </div></div></div>
            <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body">
                <div class="text-muted small">Saldo de las cuentas</div>
                <div class="fs-5"><?= $fmt->asCurrency($saldo, $model->divisa) ?></div>
            </div></div></div>
        </div>
        <p class="text-muted small"><?= (int)$resumen['movimientos'] ?> movimientos entre el <?= $fmt->asDate($desdeMes) ?> y el <?= $fmt->asDate($hastaMes) ?>.</p>
    <?php endif; ?>

    <h2 class="h4 mt-4">Integrantes</h2>

    <?= GridView::widget([
        'dataProvider' => $miembros,
        'summary' => '',
        'emptyText' => 'El grupo no tiene integrantes.',
        'rowOptions' => function (GrupoMiembro $m) {
            return $m->clase_estado_id === GrupoMiembro::ESTADO_BAJA ? ['class' => 'text-muted'] : [];
        },
        'columns' => [
            [
                'label' => 'Usuario',
                'format' => 'raw',
                'value' => function (GrupoMiembro $m) use ($model) {
                    $nick = $m->usuario ? Html::encode($m->usuario->nick) : '-';
                    return $model->esResponsable($m->usuario_id)
                        ? $nick . ' <span class="badge bg-secondary">Responsable</span>'
                        : $nick;
                },
            ],
            [
                'label' => 'Permiso',
                'value' => function (GrupoMiembro $m) {
                    return $m->getClasePermisoNombre();
                },
            ],
            [
                'label' => 'Estado',
                'value' => function (GrupoMiembro $m) {
                    return $m->getClaseEstadoNombre();
                },
            ],
            'fecha_alta:datetime',
            [
                'label' => 'Acciones',
                'format' => 'raw',
                'visible' => $puedeGestionar,
                'value' => function (GrupoMiembro $m) use ($model) {
                    // El responsable y los que están de baja no tienen acciones.
                    if ($model->esResponsable($m->usuario_id) || $m->clase_estado_id === GrupoMiembro::ESTADO_BAJA) {
                        return '';
                    }

                    if ($m->clase_estado_id === GrupoMiembro::ESTADO_INVITADO) {
                        return Html::a('Cancelar invitación', ['dar-baja', 'id' => $m->id], [
                            'class' => 'btn btn-sm btn-outline-secondary',
                            'data' => ['method' => 'post', 'confirm' => '¿Cancelar esta invitación?'],
                        ]);
                    }

                    // Miembro activo: cambiar permiso y dar de baja.
                    $html = Html::beginForm(['cambiar-permiso', 'id' => $m->id], 'post', ['class' => 'd-inline-flex gap-1 align-items-center'])
                        . Html::dropDownList('permiso', $m->clase_permiso_id, GrupoMiembro::getClasesPermiso(), ['class' => 'form-select form-select-sm', 'style' => 'width:auto'])
                        . Html::submitButton('Cambiar', ['class' => 'btn btn-sm btn-outline-primary'])
                        . Html::endForm();
                    $html .= ' ' . Html::a('Dar de baja', ['dar-baja', 'id' => $m->id], [
                        'class' => 'btn btn-sm btn-outline-danger',
                        'data' => ['method' => 'post', 'confirm' => '¿Dar de baja a este integrante?'],
                    ]);
                    return $html;
                },
            ],
        ],
    ]) ?>

    <?php if ($esSysadmin || $model->esResponsable()): ?>
        <?php
        $candidatos = [];
        foreach ($model->getGruposMiembros()->with('usuario')->all() as $m) {
            if ($m->esGestor() && !$model->esResponsable($m->usuario_id) && GrupoMiembro::cuentaOperativa($m->usuario_id)) {
                $candidatos[$m->usuario_id] = $m->usuario->nick;
            }
        }
        ?>
        <h2 class="h5 mt-4">Transferir el responsable</h2>
        <?php if (!$candidatos): ?>
            <p class="text-muted small">Para transferir el grupo, primero da permiso de gestor (G) a otro integrante activo.</p>
        <?php else: ?>
            <?= Html::beginForm(['transferir', 'id' => $model->id], 'post', ['class' => 'd-flex gap-2 align-items-center', 'style' => 'max-width:520px']) ?>
                <?= Html::dropDownList('usuario_id', null, $candidatos, ['class' => 'form-select']) ?>
                <?= Html::submitButton('Transferir', [
                    'class' => 'btn btn-outline-warning',
                    'data-confirm' => '¿Transferir la responsabilidad del grupo? Seguirás en el grupo como gestor.',
                ]) ?>
            <?= Html::endForm() ?>
            <p class="text-muted small mt-1">El responsable actual sigue en el grupo como gestor. No cambia ningún rol global ni los datos del grupo.</p>
        <?php endif; ?>
    <?php endif; ?>

</div>
