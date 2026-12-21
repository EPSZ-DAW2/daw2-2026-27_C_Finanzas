<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\Cuenta;
use app\models\CuentaSearch;
use app\models\Grupo;
use app\models\GrupoMiembro;
use app\models\Registro;
use app\models\ResumenFinanciero;
use app\models\Transaccion;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Mantenimiento de Cuentas y Carteras (G3 · C3 · T05).
 *
 * Política de acceso estricta:
 *  - Solo usuarios autenticados (@) con cuenta operativa.
 *  - Cuentas personales: solo visibles y editables por su propietario (usuario_id).
 *  - Cuentas de grupo: lectura para miembros activos (L/C/G) y gestión (crear, editar,
 *    activar/desactivar) únicamente para gestores activos (G) validados por GrupoMiembro.
 *  - Todos los saldos se calculan con ResumenFinanciero::saldoCuenta() / saldoTotal().
 */
class CuentaController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'cambiar-estado' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Comprueba que la cuenta de usuario esté operativa antes de ejecutar cualquier acción.
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (!Yii::$app->user->isGuest && !GrupoMiembro::cuentaOperativa((int) Yii::$app->user->id)) {
            throw new ForbiddenHttpException('Tu cuenta de usuario no está operativa para acceder a tus cuentas financieras.');
        }

        return true;
    }

    /**
     * Listado de cuentas personales y de grupos autorizados, con filtros y saldos reales.
     *
     * @return string
     */
    public function actionIndex()
    {
        $uid = (int) Yii::$app->user->id;
        $tamanoPagina = Configuracion::getEntero(Configuracion::PAGINACION, 10);

        $searchModel = new CuentaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams, $uid, $tamanoPagina);

        $saldosPorCuenta = [];
        foreach ($dataProvider->getModels() as $cuenta) {
            $saldosPorCuenta[$cuenta->id] = ResumenFinanciero::saldoCuenta($uid, (int) $cuenta->id);
        }

        $saldoPersonalActivo = ResumenFinanciero::saldoTotal($uid, null);

        $grupoFiltrado = null;
        $saldoGrupoActivo = null;
        if ($searchModel->ambito !== null
            && $searchModel->ambito !== ''
            && $searchModel->ambito !== CuentaSearch::AMBITO_PERSONAL
            && !$searchModel->hasErrors('ambito')
        ) {
            $gid = (int) $searchModel->ambito;
            if (GrupoMiembro::puedeVer($gid, $uid)) {
                $grupoFiltrado = Grupo::findOne($gid);
                if ($grupoFiltrado !== null) {
                    $saldoGrupoActivo = ResumenFinanciero::saldoTotal($uid, $gid);
                }
            }
        }

        $totalActivas = (int) Cuenta::consultaAutorizadas($uid)
            ->andWhere(['cuentas.activa' => Cuenta::ACTIVA_SI])
            ->count();
        $totalInactivas = (int) Cuenta::consultaAutorizadas($uid)
            ->andWhere(['cuentas.activa' => Cuenta::ACTIVA_NO])
            ->count();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'saldosPorCuenta' => $saldosPorCuenta,
            'saldoPersonalActivo' => $saldoPersonalActivo,
            'grupoFiltrado' => $grupoFiltrado,
            'saldoGrupoActivo' => $saldoGrupoActivo,
            'totalActivas' => $totalActivas,
            'totalInactivas' => $totalInactivas,
            'listaAmbitos' => $this->listaAmbitosVisibles($uid),
            'usuarioId' => $uid,
        ]);
    }

    /**
     * Detalle de una cuenta con su saldo real y el historial de movimientos asociados.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionView($id)
    {
        $uid = (int) Yii::$app->user->id;
        $model = $this->findModelAutorizado((int) $id, 'ver');

        $saldoActual = ResumenFinanciero::saldoCuenta($uid, (int) $model->id);
        $tamanoPagina = Configuracion::getEntero(Configuracion::PAGINACION, 10);

        $queryMovimientos = Transaccion::find()
            ->with(['categoria', 'usuario', 'etiquetas'])
            ->where(['cuenta_id' => $model->id]);

        if ($model->esPersonal()) {
            $queryMovimientos->andWhere(['grupo_id' => null, 'usuario_id' => $model->usuario_id]);
        } else {
            $queryMovimientos->andWhere(['grupo_id' => $model->grupo_id]);
        }

        $movimientosProvider = new ActiveDataProvider([
            'query' => $queryMovimientos,
            'pagination' => [
                'pageSize' => max(1, $tamanoPagina),
                'pageSizeLimit' => false,
            ],
            'sort' => [
                'defaultOrder' => ['fecha' => SORT_DESC, 'id' => SORT_DESC],
                'attributes' => ['id', 'fecha', 'descripcion', 'clase_movimiento_id', 'importe'],
            ],
        ]);

        return $this->render('view', [
            'model' => $model,
            'saldoActual' => $saldoActual,
            'movimientosProvider' => $movimientosProvider,
            'puedeGestionar' => $model->puedeGestionar($uid),
            'permisoGrupo' => $model->esPersonal() ? null : GrupoMiembro::permisoEnGrupo($model->grupo_id, $uid),
        ]);
    }

    /**
     * Alta de una cuenta personal o de un grupo donde el usuario sea gestor activo (G).
     *
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $uid = (int) Yii::$app->user->id;
        $model = new Cuenta();
        $model->loadDefaultValues();
        $model->usuario_id = $uid;
        $model->activa = Cuenta::ACTIVA_SI;

        // Permite preseleccionar un grupo desde ?grupo_id=X solo si el usuario lo gestiona (G).
        $grupoPreseleccionado = $this->request->get('grupo_id');
        if ($grupoPreseleccionado !== null && $grupoPreseleccionado !== '') {
            $gid = (int) $grupoPreseleccionado;
            if ($gid > 0 && GrupoMiembro::puedeGestionar($gid, $uid)) {
                $model->grupo_id = $gid;
            }
        }

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->usuario_id = $uid;
            $model->grupo_id = ($model->grupo_id === '' || $model->grupo_id === null)
                ? null
                : (int) $model->grupo_id;

            if ($this->validarPermisoGrupo($model, $uid) && $model->save()) {
                $this->registrar('Cuenta creada: #' . $model->id . ' "' . $model->nombre . '" ('
                    . $model->getAmbitoNombre() . ').');
                Yii::$app->session->setFlash('success', 'Cuenta creada correctamente.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'listaGruposGestionables' => $this->listaGruposGestionables($uid),
        ]);
    }

    /**
     * Modificación de una cuenta.
     * El propietario (usuario_id) y el ámbito (grupo_id) no se pueden cambiar al editar.
     *
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionUpdate($id)
    {
        $uid = (int) Yii::$app->user->id;
        $model = $this->findModelAutorizado((int) $id, 'gestionar');

        $usuarioOriginal = $model->usuario_id;
        $grupoOriginal = $model->grupo_id;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->usuario_id = $usuarioOriginal;
            $model->grupo_id = $grupoOriginal;

            if ($model->save()) {
                $this->registrar('Cuenta modificada: #' . $model->id . ' "' . $model->nombre . '".');
                Yii::$app->session->setFlash('success', 'Cuenta actualizada correctamente.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'listaGruposGestionables' => $this->listaGruposGestionables($uid),
        ]);
    }

    /**
     * Activa o desactiva una cuenta por POST sin borrar su historial de movimientos.
     *
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionCambiarEstado($id)
    {
        $model = $this->findModelAutorizado((int) $id, 'gestionar');
        $model->activa = $model->esActiva() ? Cuenta::ACTIVA_NO : Cuenta::ACTIVA_SI;

        if ($model->save(true, ['activa', 'modi_usuario_id', 'modi_fecha'])) {
            $nombreSeguro = Html::encode($model->nombre);
            if ($model->esActiva()) {
                $this->registrar('Cuenta reactivada: #' . $model->id . ' "' . $model->nombre . '".');
                Yii::$app->session->setFlash('success', 'Cuenta "' . $nombreSeguro . '" reactivada correctamente.');
            } else {
                $this->registrar('Cuenta desactivada: #' . $model->id . ' "' . $model->nombre . '".');
                Yii::$app->session->setFlash('success', 'Cuenta "' . $nombreSeguro . '" desactivada. Sus movimientos históricos se conservan.');
            }
        } else {
            Yii::$app->session->setFlash('error', 'No se ha podido cambiar el estado de la cuenta.');
        }

        if ($this->request->post('volver') === 'view') {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->redirect(['index']);
    }

    /* ======================================================================
     * AUTORIZACIÓN Y LISTAS AUXILIARES
     * ====================================================================== */

    /**
     * Busca la cuenta y comprueba estrictamente el acceso del usuario conectado.
     *
     * @param int $id
     * @param string $operacion 'ver' o 'gestionar'
     * @return Cuenta
     * @throws NotFoundHttpException Si la cuenta no existe.
     * @throws ForbiddenHttpException Si el usuario no tiene permiso para la operación.
     */
    protected function findModelAutorizado(int $id, string $operacion): Cuenta
    {
        $model = Cuenta::find()->with(['grupo', 'usuario', 'creaUsuario', 'modiUsuario'])->where(['id' => $id])->one();
        if ($model === null) {
            throw new NotFoundHttpException('La cuenta solicitada no existe.');
        }

        $uid = (int) Yii::$app->user->id;
        $autorizado = $operacion === 'gestionar'
            ? $model->puedeGestionar($uid)
            : $model->puedeVer($uid);

        if (!$autorizado) {
            $mensaje = $operacion === 'gestionar'
                ? 'No tienes permisos para modificar o cambiar el estado de esta cuenta.'
                : 'No tienes permisos para consultar esta cuenta.';
            throw new ForbiddenHttpException($mensaje);
        }

        return $model;
    }

    /**
     * Verifica que el usuario sea gestor activo (G) del grupo elegido al crear una cuenta compartida.
     */
    protected function validarPermisoGrupo(Cuenta $model, int $usuarioId): bool
    {
        if ($model->grupo_id === null) {
            return true;
        }
        if (!GrupoMiembro::puedeGestionar($model->grupo_id, $usuarioId)) {
            $model->addError('grupo_id', 'Solo puedes crear cuentas compartidas en grupos donde tengas permiso de gestor.');
            return false;
        }
        return true;
    }

    /**
     * Opciones para el filtro de ámbito en el listado: Personal + grupos donde el usuario es miembro activo.
     *
     * @return array<string, string>
     */
    protected function listaAmbitosVisibles(int $usuarioId): array
    {
        $opciones = [CuentaSearch::AMBITO_PERSONAL => 'Personal'];
        $gruposIds = GrupoMiembro::idsGruposDelUsuario($usuarioId, GrupoMiembro::PERMISO_LECTURA);
        if ($gruposIds !== []) {
            $grupos = Grupo::find()
                ->where(['id' => $gruposIds])
                ->orderBy(['nombre' => SORT_ASC])
                ->all();
            foreach ($grupos as $grupo) {
                $opciones[(string) $grupo->id] = 'Grupo: ' . $grupo->nombre;
            }
        }
        return $opciones;
    }

    /**
     * Grupos en los que el usuario es gestor activo (G), para el formulario de creación.
     *
     * @return array<int, string>
     */
    protected function listaGruposGestionables(int $usuarioId): array
    {
        $gruposIds = GrupoMiembro::idsGruposDelUsuario($usuarioId, GrupoMiembro::PERMISO_GESTOR);
        if ($gruposIds === []) {
            return [];
        }
        return ArrayHelper::map(
            Grupo::find()->where(['id' => $gruposIds])->orderBy(['nombre' => SORT_ASC])->all(),
            'id',
            'nombre'
        );
    }

    /** Registra la operación en el log del sistema sin interrumpir el flujo si falla. */
    private function registrar(string $texto): void
    {
        try {
            if (Registro::registrar(Registro::CLASE_INFO, 'cuentas', $texto)) {
                return;
            }
        } catch (\Throwable $e) {
            // Un fallo de auditoría no debe revertir una operación ya confirmada.
        }
        Yii::error('No se pudo registrar en el log: ' . $texto, __METHOD__);
    }
}
