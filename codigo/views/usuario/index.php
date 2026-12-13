
<?php

/** @var yii\web\View $this */
/** @var app\models\UsuarioSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use app\models\Usuario;
use app\models\UsuarioSearch;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Gestión de usuarios';
$this->params['breadcrumbs'][] = $this->title;

// Solicitudes de baja pendientes de resolución.
$bajasPendientes = Usuario::find()
    ->where(['not', ['fecha_baja_solicitada' => null]])
    ->andWhere([
        'or',
        ['<>', 'bloqueado', Usuario::BLOQUEADO_ADMIN],
        ['notas_bloqueo' => null],
        ['<>', 'notas_bloqueo', Usuario::MOTIVO_BAJA_ACEPTADA],
    ])
    ->count();

// Indicadores globales, independientes de los filtros del listado.
$indicadores = [
    [
        'Usuarios registrados',
        Usuario::find()->count(),
        'text-body',
    ],
    [
        'Cuentas confirmadas',
        Usuario::find()
            ->where(['confirmado' => Usuario::CONFIRMADO_SI])
            ->count(),
        'text-success',
    ],
    [
        'Pendientes de validar',
        Usuario::find()
            ->where(['confirmado' => Usuario::CONFIRMADO_NO])
            ->count(),
        'text-warning',
    ],
    [
        'Cuentas bloqueadas',
        Usuario::find()
            ->where(['<>', 'bloqueado', Usuario::BLOQUEADO_NO])
            ->count(),
        'text-danger',
    ],
    [
        'Bajas pendientes',
        $bajasPendientes,
        'text-warning',
    ],
];

$roles = [
    'normal' => 'Normal',
    'gestor' => 'Gestor',
    'admin' => 'Administrador',
    'sysadmin' => 'Sysadmin',
];

?>

<div class="usuario-index py-4">

    <!-- CABECERA -->

    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>

            <p class="small fw-semibold text-body-secondary text-uppercase mb-2">
                Administración
            </p>

            <h1 class="h2 fw-bold mb-2">
                <?= Html::encode($this->title) ?>
            </h1>

            <p class="text-body-secondary mb-0">
                Consulta y administra las cuentas, sus roles y su estado de acceso.
            </p>

        </div>

        <?php if (Yii::$app->user->can('admin')): ?>

            <?= Html::a('+ Nuevo usuario', ['create'], [
                'class' => 'btn login-btn text-white fw-semibold px-4 py-2',
            ]) ?>

        <?php endif; ?>

    </header>

    <!-- INDICADORES GLOBALES -->

    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">

        <?php foreach ($indicadores as [$etiqueta, $total, $color]): ?>

            <div class="col">

                <div class="card h-100 rounded-3 shadow-sm">

                    <div class="card-body">

                        <div class="small text-body-secondary mb-2">
                            <?= Html::encode($etiqueta) ?>
                        </div>

                        <div class="h2 fw-bold mb-0 <?= Html::encode($color) ?>">
                            <?= Html::encode((string) $total) ?>
                        </div>

                        <?php if ($etiqueta === 'Bajas pendientes'): ?>

                            <?= Html::a('Ver solicitudes', [
                                'index',
                                'UsuarioSearch' => [
                                    'estadoBaja' => 'pendiente',
                                ],
                            ], [
                                'class' => 'small text-body-secondary d-inline-block mt-2',
                            ]) ?>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <!-- AVISO DE SOLICITUDES PENDIENTES -->

    <?php if ((int) $bajasPendientes > 0): ?>

        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

            <div>

                <strong>Solicitudes de baja pendientes</strong>

                <p class="mb-0 mt-1 small">
                    Hay <?= Html::encode((string) $bajasPendientes) ?>
                    solicitudes de baja pendientes de revisión administrativa.
                </p>

            </div>

            <?= Html::a('Revisar solicitudes', [
                'index',
                'UsuarioSearch' => [
                    'estadoBaja' => 'pendiente',
                ],
            ], [
                'class' => 'btn btn-outline-warning',
            ]) ?>

        </div>

    <?php endif; ?>

    <!-- FILTROS DE BÚSQUEDA -->

    <section class="card rounded-3 shadow-sm mb-4">

        <div class="card-body p-3 p-lg-4">

            <h2 class="h5 fw-semibold mb-3">
                Filtros de búsqueda
            </h2>

            <?php $form = ActiveForm::begin([
                'action' => ['index'],
                'method' => 'get',
                'id' => 'usuario-search-form',
                'enableClientValidation' => false,
            ]); ?>

            <div class="row g-3">

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'email')
                        ->textInput([
                            'placeholder' => 'Buscar correo electrónico',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'nick')
                        ->textInput([
                            'placeholder' => 'Buscar nick',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'nombre')
                        ->textInput([
                            'placeholder' => 'Buscar nombre',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'apellidos')
                        ->textInput([
                            'placeholder' => 'Buscar apellidos',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'id')
                        ->input('number', [
                            'min' => 1,
                            'placeholder' => 'ID',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'rol')
                        ->dropDownList($roles, [
                            'prompt' => 'Todos los roles',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'confirmado')
                        ->dropDownList([
                            0 => 'Pendiente',
                            1 => 'Confirmado',
                        ], [
                            'prompt' => 'Todos los estados',
                        ]) ?>
                </div>

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'bloqueado')
                        ->dropDownList(
                            Usuario::getEstadosBloqueo(),
                            ['prompt' => 'Todos']
                        ) ?>
                </div>

                <!-- NUEVO FILTRO DE BAJAS -->

                <div class="col-md-4">
                    <?= $form->field($searchModel, 'estadoBaja')
                        ->dropDownList(
                            UsuarioSearch::getEstadosBaja(),
                            [
                                'prompt' => 'Todos los estados de baja',
                            ]
                        ) ?>
                </div>

            </div>

            <div class="d-flex flex-wrap gap-2 mt-2">

                <?= Html::submitButton('Buscar usuarios', [
                    'class' => 'btn login-btn text-white px-4',
                ]) ?>

                <?= Html::a('Limpiar filtros', ['index'], [
                    'class' => 'btn btn-outline-secondary',
                ]) ?>

            </div>

            <?php ActiveForm::end(); ?>

        </div>

    </section>

    <!-- DIRECTORIO DE USUARIOS -->

    <section class="card rounded-3 shadow-sm">

        <div class="card-body p-3 p-lg-4">

            <h2 class="h5 fw-semibold mb-1">
                Directorio de usuarios
            </h2>

            <p class="small text-body-secondary mb-3">
                Selecciona una cuenta para consultar sus datos.
            </p>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,

                'layout' => "{summary}\n<div class=\"table-responsive\">{items}</div>\n{pager}",

                'summary' => 'Mostrando {begin}–{end} de {totalCount} usuarios.',

                'summaryOptions' => [
                    'class' => 'small text-body-secondary mb-3',
                ],

                'emptyText' => 'No se encontraron usuarios con los filtros seleccionados.',

                'tableOptions' => [
                    'class' => 'table table-hover align-middle mb-3',
                ],

                'pager' => [
                    'class' => yii\bootstrap5\LinkPager::class,
                ],

                'columns' => [

                    'id',

                    [
                        'attribute' => 'nick',
                        'label' => 'Usuario',
                        'format' => 'raw',

                        'value' => static function (Usuario $usuario) {

                            return Html::tag(
                                'div',
                                Html::encode($usuario->nick),
                                ['class' => 'fw-semibold']
                            ) . Html::tag(
                                'div',
                                Html::encode($usuario->nombreCompleto),
                                ['class' => 'small text-body-secondary']
                            );
                        },
                    ],

                    'email:email',

                    [
                        'label' => 'Rol asignado',

                        'value' => static function (Usuario $usuario) {

                            $roles = Yii::$app->authManager
                                ->getRolesByUser((string) $usuario->id);

                            return $roles
                                ? implode(', ', array_keys($roles))
                                : 'Sin rol';
                        },
                    ],

                    [
                        'attribute' => 'confirmado',
                        'format' => 'raw',

                        'value' => static function (Usuario $usuario) {

                            $confirmado = (int) $usuario->confirmado
                                === Usuario::CONFIRMADO_SI;

                            return Html::tag(
                                'span',
                                $confirmado ? 'Confirmado' : 'Pendiente',
                                [
                                    'class' => $confirmado
                                        ? 'badge text-bg-success'
                                        : 'badge text-bg-warning',
                                ]
                            );
                        },
                    ],

                    [
                        'attribute' => 'bloqueado',
                        'format' => 'raw',

                        'value' => static function (Usuario $usuario) {

                            if ($usuario->bajaAceptada) {

                                return Html::tag('span', 'Cuenta dada de baja', [
                                    'class' => 'badge text-bg-dark',
                                ]);
                            }

                            $activo = (int) $usuario->bloqueado
                                === Usuario::BLOQUEADO_NO;

                            return Html::tag(
                                'span',
                                Html::encode($usuario->estadoBloqueoNombre),
                                [
                                    'class' => $activo
                                        ? 'small text-body-secondary'
                                        : 'badge text-bg-danger',
                                ]
                            );
                        },
                    ],

                    // NUEVA COLUMNA: ESTADO DE BAJA.

                    [
                        'attribute' => 'fecha_baja_solicitada',
                        'label' => 'Solicitud de baja',
                        'format' => 'raw',

                        'value' => static function (Usuario $usuario) {

                            if ($usuario->bajaAceptada) {

                                return Html::tag('span', 'Aceptada', [
                                    'class' => 'badge text-bg-secondary',
                                ]);
                            }

                            if ($usuario->bajaPendiente) {

                                return Html::tag('span', 'Pendiente', [
                                    'class' => 'badge text-bg-warning',
                                ]) . Html::tag(
                                    'div',
                                    Html::encode($usuario->fecha_baja_solicitada),
                                    [
                                        'class' => 'small text-body-secondary mt-1',
                                    ]
                                );
                            }

                            return Html::tag('span', 'Sin solicitud', [
                                'class' => 'small text-body-secondary',
                            ]);
                        },
                    ],

                    'fecha_registro',

                    [
                        'label' => 'Acciones',
                        'format' => 'raw',

                        'value' => static function (Usuario $usuario) {

                            return Html::a(
                                $usuario->bajaPendiente
                                    ? 'Revisar baja'
                                    : 'Consultar',
                                [
                                    'view',
                                    'id' => $usuario->id,
                                ],
                                [
                                    'class' => $usuario->bajaPendiente
                                        ? 'btn btn-sm btn-outline-warning'
                                        : 'btn btn-sm btn-outline-secondary',
                                ]
                            );
                        },
                    ],

                ],
            ]) ?>

        </div>

    </section>

</div>
