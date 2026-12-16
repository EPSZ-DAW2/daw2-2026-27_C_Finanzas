<?php

use app\controllers\RbacController;
use app\models\Usuario;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $texto */
/** @var string $rol */
/** @var bool $heredados */

$this->title = 'Roles de usuarios (RBAC)';
$this->params['breadcrumbs'][] = $this->title;

$etiquetaRol = function ($nombre, $heredado = false) {
    $colores = ['normal' => 'secondary', 'gestor' => 'success', 'admin' => 'primary', 'sysadmin' => 'danger'];
    $clase = $heredado ? 'border text-body' : 'bg-' . ($colores[$nombre] ?? 'secondary');
    return '<span class="badge ' . $clase . ' me-1">' . Html::encode($nombre) . '</span>';
};
?>
<div class="rbac-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p class="text-muted">
        Roles globales de la aplicación. Son independientes de los permisos L/C/G dentro de cada grupo:
        cambiar un rol no modifica las pertenencias ni los permisos en grupos.
    </p>

    <?= Html::beginForm(['index'], 'get', ['class' => 'row g-2 align-items-end mb-3']) ?>
        <div class="col-md-5">
            <?= Html::label('Buscar usuario', 'texto', ['class' => 'form-label']) ?>
            <?= Html::textInput('texto', $texto, ['id' => 'texto', 'class' => 'form-control', 'placeholder' => 'nick, correo o nombre']) ?>
        </div>
        <div class="col-md-3">
            <?= Html::label('Rol asignado', 'rol', ['class' => 'form-label']) ?>
            <?= Html::dropDownList('rol', $rol, array_combine(RbacController::ROLES, RbacController::ROLES), ['id' => 'rol', 'class' => 'form-select', 'prompt' => 'Todos']) ?>
            <div class="form-check mt-1">
                <?= Html::checkbox('heredados', $heredados, ['id' => 'heredados', 'class' => 'form-check-input', 'value' => 1]) ?>
                <?= Html::label('Incluir heredados', 'heredados', ['class' => 'form-check-label']) ?>
            </div>
        </div>
        <div class="col-md-4">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Quitar filtros', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    <?= Html::endForm() ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'emptyText' => 'No hay usuarios con esos filtros.',
        'columns' => [
            'nick',
            'email:email',
            [
                'label' => 'Nombre',
                'value' => function (Usuario $u) {
                    return $u->getNombreCompleto();
                },
            ],
            [
                'label' => 'Estado',
                'value' => function (Usuario $u) {
                    if ($u->getBajaAceptada()) {
                        return 'Dado de baja';
                    }
                    if ((int)$u->confirmado !== Usuario::CONFIRMADO_SI) {
                        return 'Pendiente de confirmar';
                    }
                    return $u->getEstadoBloqueoNombre();
                },
            ],
            [
                'label' => 'Roles asignados',
                'format' => 'raw',
                'value' => function (Usuario $u) use ($etiquetaRol) {
                    $directos = RbacController::rolesDirectos($u->id);
                    return $directos
                        ? implode('', array_map($etiquetaRol, $directos))
                        : '<span class="text-danger">Sin rol</span>';
                },
            ],
            [
                'label' => 'Heredados',
                'format' => 'raw',
                'value' => function (Usuario $u) use ($etiquetaRol) {
                    $heredados = RbacController::rolesHeredados($u->id);
                    return $heredados
                        ? implode('', array_map(function ($r) use ($etiquetaRol) {
                            return $etiquetaRol($r, true);
                        }, $heredados))
                        : '-';
                },
            ],
            [
                'label' => '',
                'format' => 'raw',
                'value' => function (Usuario $u) {
                    return Html::a('Gestionar roles', ['view', 'id' => $u->id], ['class' => 'btn btn-sm btn-outline-primary']);
                },
            ],
        ],
    ]) ?>

</div>
