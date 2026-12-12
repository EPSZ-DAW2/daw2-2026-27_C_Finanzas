<?php

/** @var yii\web\View $this */
/** @var app\models\Usuario $model */
/** @var yii\rbac\Role[] $roles */
/** @var bool $puedeGestionar */

use app\models\Usuario;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Detalle del usuario';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de usuarios', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->nick;

$confirmado = (int) $model->confirmado === Usuario::CONFIRMADO_SI;
$bloqueado = (int) $model->bloqueado !== Usuario::BLOQUEADO_NO;
$estado = $bloqueado ? 'Cuenta bloqueada' : ($confirmado ? 'Cuenta activa y confirmada' : 'Pendiente de validación');
$colorEstado = $bloqueado ? 'danger' : ($confirmado ? 'success' : 'warning');
$nombre = $model->nombreCompleto ?: $model->nick;
$iniciales = mb_strtoupper(mb_substr(trim($model->nombre ?? ''), 0, 1) . mb_substr(trim($model->apellidos ?? ''), 0, 1));
if ($iniciales === '') {
    $iniciales = mb_strtoupper(mb_substr($model->nick, 0, 2));
}
$etiquetasRoles = ['normal' => 'Normal', 'gestor' => 'Gestor', 'admin' => 'Administrador', 'sysadmin' => 'Administrador del sistema'];
$nombresRoles = [];
foreach ($roles as $rol) {
    $nombresRoles[] = $etiquetasRoles[$rol->name] ?? $rol->name;
}
$textoRoles = $nombresRoles ? implode(', ', $nombresRoles) : 'Sin rol asignado';
$opcionesDetalle = ['class' => 'table table-borderless align-middle mb-0'];
?>

<div class="usuario-view py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-body-secondary small fw-semibold mb-2">ADMINISTRACIÓN</p>
            <h1 class="h2 fw-bold mb-2"><?= Html::encode($this->title) ?></h1>
            <p class="text-body-secondary mb-0">Información y estado de la cuenta.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($puedeGestionar): ?>
                <?= Html::a('Editar usuario', ['update', 'id' => $model->id], [
                    'class' => 'btn login-btn text-white fw-semibold',
                ]) ?>
            <?php endif; ?>
            <?= Html::a('← Volver al listado', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </div>

    <section class="card shadow-sm mb-4">
        <div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">
            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fs-4 fw-bold flex-shrink-0" style="width:64px;height:64px;background-color:var(--cf-primario-oscuro,#17564A)" aria-hidden="true">
                <?= Html::encode($iniciales) ?>
            </div>
            <div class="flex-grow-1">
                <h2 class="h4 fw-bold mb-1 text-break"><?= Html::encode($nombre) ?></h2>
                <p class="text-body-secondary mb-2"><?= Html::encode('@' . $model->nick . ' · ID ' . $model->id) ?></p>
                <span class="badge text-bg-<?= $colorEstado ?>"><?= Html::encode($estado) ?></span>
            </div>
            <span class="fw-semibold text-break"><?= Html::encode($textoRoles) ?></span>
        </div>
    </section>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <section class="card h-100 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Datos personales</h2>
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => $opcionesDetalle,
                        'attributes' => [
                            'id',
                            'nombre',
                            'apellidos',
                            'email:text:Correo electrónico',
                            'nick:text:Nombre de usuario',
                        ],
                    ]) ?>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Seguridad y acceso</h2>
                    <?= DetailView::widget([
                        'model' => $model,
                        'options' => $opcionesDetalle,
                        'attributes' => [
                            ['label' => 'Roles asignados', 'value' => $textoRoles],
                            ['label' => 'Confirmación', 'value' => $confirmado ? 'Confirmada' : 'Pendiente'],
                            ['label' => 'Estado de bloqueo', 'value' => $model->estadoBloqueoNombre],
                            'num_accesos:integer:Intentos fallidos',
                            ['attribute' => 'fecha_bloqueo', 'value' => $model->fecha_bloqueo ?: 'Sin fecha de bloqueo'],
                            ['attribute' => 'notas_bloqueo', 'value' => $model->notas_bloqueo ?: 'Sin motivo registrado', 'format' => 'ntext'],
                        ],
                    ]) ?>
                </div>
            </section>
        </div>
    </div>

    <section class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Información de registro y actividad</h2>
            <?= DetailView::widget([
                'model' => $model,
                'options' => $opcionesDetalle,
                'attributes' => [
                    ['attribute' => 'fecha_registro', 'value' => $model->fecha_registro ?: 'Sin fecha registrada'],
                    ['attribute' => 'fecha_acceso', 'value' => $model->fecha_acceso ?: 'Sin accesos registrados'],
                    ['attribute' => 'fecha_baja_solicitada', 'value' => $model->fecha_baja_solicitada ?: 'Sin solicitud de baja'],
                ],
            ]) ?>
        </div>
    </section>

    <section class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-2">Acciones administrativas</h2>
            <?php if (!$puedeGestionar): ?>
                <p class="text-body-secondary mb-0">Esta cuenta está protegida frente a modificaciones administrativas desde tu sesión.</p>
            <?php else: ?>
                <p class="text-body-secondary small">Las operaciones quedan registradas en la auditoría. Confirmar una cuenta no elimina un bloqueo existente.</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php if (!$confirmado): ?>
                        <?= Html::beginForm(['confirmar', 'id' => $model->id], 'post') ?>
                        <?= Html::submitButton('Confirmar cuenta', ['class' => 'btn login-btn text-white', 'data-confirm' => '¿Confirmar esta cuenta?']) ?>
                        <?= Html::endForm() ?>
                    <?php endif; ?>
                    <?php if ($bloqueado): ?>
                        <?= Html::beginForm(['desbloquear', 'id' => $model->id], 'post') ?>
                        <?= Html::submitButton('Desbloquear cuenta', ['class' => 'btn btn-outline-success', 'data-confirm' => '¿Desbloquear esta cuenta?']) ?>
                        <?= Html::endForm() ?>
                    <?php endif; ?>
                </div>
                <?php if ((int) $model->bloqueado !== Usuario::BLOQUEADO_ADMIN): ?>
                    <div class="border rounded-3 p-3">
                        <h3 class="h6 fw-semibold">Bloqueo administrativo</h3>
                        <?= Html::beginForm(['bloquear', 'id' => $model->id], 'post') ?>
                        <?= Html::label('Motivo del bloqueo', 'motivo-bloqueo', ['class' => 'form-label']) ?>
                        <?= Html::textarea('motivo', '', [
                            'id' => 'motivo-bloqueo', 'class' => 'form-control mb-3',
                            'rows' => 3, 'maxlength' => 500, 'required' => true,
                            'placeholder' => 'Indica el motivo del bloqueo (visible para el usuario).',
                        ]) ?>
                        <?= Html::submitButton('Bloquear cuenta', ['class' => 'btn btn-outline-danger', 'data-confirm' => '¿Bloquear esta cuenta?']) ?>
                        <?= Html::endForm() ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?= Html::a('Volver a gestión de usuarios', ['index'], ['class' => 'btn login-btn text-white']) ?>
</div>
