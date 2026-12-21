<?php

use app\models\Usuario;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Usuario $usuario */
/** @var string[] $directos */
/** @var string[] $heredados */
/** @var string[] $asignables */

$this->title = 'Roles de ' . $usuario->nick;
$this->params['breadcrumbs'][] = ['label' => 'Roles de usuarios (RBAC)', 'url' => ['index']];
$this->params['breadcrumbs'][] = $usuario->nick;

$descripciones = [
    'normal' => 'Acceso a sus finanzas personales.',
    'gestor' => 'Hereda de normal y puede crear grupos.',
    'admin' => 'Hereda de normal y administra usuarios y contenidos globales.',
    'sysadmin' => 'Hereda de gestor y admin; administra el sistema.',
];
$baja = $usuario->getBajaAceptada();
$esYoMismo = (int)$usuario->id === (int)Yii::$app->user->id;
?>
<div class="rbac-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <strong><?= Html::encode($usuario->getNombreCompleto()) ?></strong>
        · <?= Html::encode($usuario->email) ?>
        <?php if ($baja): ?>
            · <span class="badge bg-dark">Dado de baja</span>
        <?php elseif ((int)$usuario->bloqueado !== Usuario::BLOQUEADO_NO): ?>
            · <span class="badge bg-warning text-dark"><?= Html::encode($usuario->getEstadoBloqueoNombre()) ?></span>
        <?php endif; ?>
        <?php if ($esYoMismo): ?>
            · <span class="badge bg-info text-dark">Eres tú</span>
        <?php endif; ?>
    </p>

    <h2 class="h5 mt-4">Roles asignados directamente</h2>
    <?php if (!$directos): ?>
        <p class="text-danger">Este usuario no tiene ningún rol asignado.</p>
    <?php else: ?>
        <table class="table table-sm align-middle" style="max-width:720px">
            <tbody>
            <?php foreach ($directos as $rol): ?>
                <tr>
                    <td style="width:120px"><strong><?= Html::encode($rol) ?></strong></td>
                    <td class="text-muted small"><?= Html::encode($descripciones[$rol] ?? '') ?></td>
                    <td class="text-end">
                        <?= Html::beginForm(['quitar', 'id' => $usuario->id], 'post', ['class' => 'd-inline']) ?>
                            <?= Html::hiddenInput('rol', $rol) ?>
                            <?= Html::submitButton('Quitar', [
                                'class' => 'btn btn-sm btn-outline-danger',
                                'data-confirm' => '¿Quitar el rol "' . $rol . '" a ' . $usuario->nick . '?',
                            ]) ?>
                        <?= Html::endForm() ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2 class="h5 mt-4">Roles heredados</h2>
    <p>
        <?php if ($heredados): ?>
            <?php foreach ($heredados as $rol): ?>
                <span class="badge border text-body me-1"><?= Html::encode($rol) ?></span>
            <?php endforeach; ?>
            <span class="text-muted small">(los tiene por la jerarquía; no hace falta asignarlos)</span>
        <?php else: ?>
            <span class="text-muted">Ninguno.</span>
        <?php endif; ?>
    </p>

    <h2 class="h5 mt-4">Asignar un rol</h2>
    <?php if ($baja): ?>
        <p class="text-muted">No se pueden asignar roles a una cuenta dada de baja.</p>
    <?php elseif (!$asignables): ?>
        <p class="text-muted">El usuario ya tiene asignados todos los roles.</p>
    <?php else: ?>
        <?= Html::beginForm(['asignar', 'id' => $usuario->id], 'post', ['class' => 'd-flex gap-2 align-items-center', 'style' => 'max-width:520px']) ?>
            <?= Html::dropDownList('rol', null, array_combine($asignables, $asignables), ['class' => 'form-select']) ?>
            <?= Html::submitButton('Asignar', ['class' => 'btn btn-success']) ?>
        <?= Html::endForm() ?>
        <p class="text-muted small mt-1">Asignar un rol no quita los que ya tiene. Si un rol ya lo tiene por herencia, no hace falta asignarlo.</p>
    <?php endif; ?>

    <p class="mt-4"><?= Html::a('Volver', ['index'], ['class' => 'btn btn-outline-secondary']) ?></p>

</div>
