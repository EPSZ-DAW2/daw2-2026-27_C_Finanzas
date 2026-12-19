<?php

namespace app\controllers;

use Yii;
use yii\helpers\Html;
use app\models\Grupo;
use app\models\GrupoMiembro;
use app\models\GrupoSearch;
use app\models\InvitacionForm;
use app\models\Registro;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * CRUD de grupos compartidos.
 *
 * Quién puede hacer qué:
 *  - Ver el listado y un grupo: miembros activos (L, C o G). El sysadmin ve todos (queda en el registro).
 *  - Crear un grupo: usuarios con rol "gestor" (el sysadmin también, porque hereda de gestor).
 *    Quien lo crea queda como responsable y miembro Gestor (G).
 *  - Editar: miembros con permiso G del grupo, o el sysadmin.
 *  - Borrar: solo el responsable del grupo, o el sysadmin.
 *  - Notas de administración: solo admin y sysadmin.
 *  - Invitar: miembros con permiso G del grupo, o el sysadmin.
 *  - Aceptar o rechazar: solo el propio usuario invitado.
 *  - Cambiar permiso / dar de baja / cancelar invitación: gestores G del grupo, o el sysadmin.
 *    El responsable del grupo no se puede cambiar ni dar de baja, y el grupo nunca se queda sin gestor activo.
 *  - Salir del grupo: cualquier miembro activo, salvo el responsable y el último gestor.
 *  - Transferir el responsable: el responsable actual o el sysadmin, a otro gestor G activo
 *    con la cuenta confirmada y sin bloqueo. No cambia roles RBAC ni la propiedad de los datos.
 */
class GrupoController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['create'],
                        'allow' => true,
                        'roles' => ['gestor'],
                    ],
                    [
                        'actions' => ['index', 'view', 'update', 'delete', 'invitar', 'invitaciones', 'aceptar', 'rechazar',
                            'cambiar-permiso', 'dar-baja', 'salir', 'transferir'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'aceptar' => ['POST'],
                    'rechazar' => ['POST'],
                    'cambiar-permiso' => ['POST'],
                    'dar-baja' => ['POST'],
                    'salir' => ['POST'],
                    'transferir' => ['POST'],
                ],
            ],
        ]);
    }

    /**
     * Listado de los grupos del usuario.
     */
    public function actionIndex()
    {
        $searchModel = new GrupoSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Detalle de un grupo y lista de sus integrantes.
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        $this->comprobarAcceso($model, 'ver');

        $miembros = new ActiveDataProvider([
            'query' => $model->getGruposMiembros()->with('usuario'),
            'pagination' => false,
            'sort' => false,
        ]);

        return $this->render('view', [
            'model' => $model,
            'miembros' => $miembros,
        ]);
    }

    /**
     * Crear un grupo. El usuario conectado queda como responsable y Gestor (G).
     */
    public function actionCreate()
    {
        $model = new Grupo();
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post())) {
            $model->gestor_usuario_id = Yii::$app->user->id;
            if (!Yii::$app->user->can('admin')) {
                $model->notas_admin = null;
            }

            $transaccion = Yii::$app->db->beginTransaction();
            try {
                if ($model->save()) {
                    $transaccion->commit();
                    Registro::registrar(Registro::CLASE_INFO, 'grupos', 'Grupo creado: "' . $model->nombre . '" (id ' . $model->id . ').');
                    Yii::$app->session->setFlash('success', 'Grupo creado. Ya eres su gestor.');
                    return $this->redirect(['view', 'id' => $model->id]);
                }
                $transaccion->rollBack();
            } catch (\Throwable $e) {
                $transaccion->rollBack();
                Registro::registrar(Registro::CLASE_ERROR, 'grupos', 'Error al crear grupo: ' . $e->getMessage());
                Yii::$app->session->setFlash('error', 'No se ha podido crear el grupo.');
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Editar un grupo (nombre, descripción, divisa). El responsable no se cambia aquí.
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $this->comprobarAcceso($model, 'gestionar');

        $responsable = $model->gestor_usuario_id;
        $notasAdmin = $model->notas_admin;

        if ($this->request->isPost && $model->load($this->request->post())) {
            // Campos protegidos aunque alguien manipule el formulario.
            $model->gestor_usuario_id = $responsable;
            if (!Yii::$app->user->can('admin')) {
                $model->notas_admin = $notasAdmin;
            }

            if ($model->save()) {
                Registro::registrar(Registro::CLASE_INFO, 'grupos', 'Grupo modificado: "' . $model->nombre . '" (id ' . $model->id . ').');
                Yii::$app->session->setFlash('success', 'Cambios guardados.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Borrar un grupo. Solo el responsable o el sysadmin.
     * Un grupo con datos (cuentas, movimientos, presupuestos, metas, vencimientos, avisos o informes)
     * NO se borra: las claves de la BD pondrían esos datos a grupo_id = NULL y parecerían personales.
     * Se bloquea la fila del grupo durante la comprobación, así nadie puede añadirle datos a la vez.
     */
    public function actionDelete($id)
    {
        return $this->ejecutarConBloqueo($id, function (Grupo $grupo) {
            $this->comprobarAcceso($grupo, 'borrar');

            $datos = $grupo->contarDatosAsociados();
            if ($datos !== []) {
                $lista = [];
                foreach ($datos as $nombre => $n) {
                    $lista[] = $nombre . ': ' . $n;
                }
                return ['error', 'No se puede borrar el grupo porque tiene datos: ' . implode(', ', $lista)
                    . '. Para conservar el historial, los datos de un grupo no se borran.', ['view', 'id' => $grupo->id], false];
            }

            GrupoMiembro::deleteAll(['grupo_id' => $grupo->id]);
            if ($grupo->delete() === false) {
                throw new \RuntimeException('No se pudo borrar el grupo.');
            }
            $this->auditar(Registro::CLASE_AVISO, 'Grupo borrado: "' . $grupo->nombre . '" (id ' . $grupo->id . ').');
            return ['success', 'Grupo borrado.', ['index']];
        });
    }

    /* ======================================================================
     * INVITACIONES
     * ====================================================================== */

    /**
     * Invitar a un usuario al grupo (solo gestores G del grupo, o el sysadmin).
     */
    public function actionInvitar($id)
    {
        $grupo = $this->findModel($id);
        $this->comprobarAcceso($grupo, 'gestionar');

        $form = new InvitacionForm(['grupoId' => $grupo->id]);

        if ($this->request->isPost && $form->load($this->request->post())) {
            $form->grupoId = $grupo->id; // no se puede cambiar desde el formulario
            if ($form->invitar()) {
                Yii::$app->session->setFlash('success', 'Invitación enviada a ' . Html::encode($form->getUsuarioInvitado()->nick) . '.');
                return $this->redirect(['view', 'id' => $grupo->id]);
            }
        }

        return $this->render('invitar', [
            'grupo' => $grupo,
            'model' => $form,
        ]);
    }

    /**
     * Invitaciones pendientes del usuario conectado.
     */
    public function actionInvitaciones()
    {
        $invitaciones = new ActiveDataProvider([
            'query' => GrupoMiembro::find()
                ->with(['grupo', 'grupo.gestorUsuario'])
                ->where([
                    'usuario_id' => Yii::$app->user->id,
                    'clase_estado_id' => GrupoMiembro::ESTADO_INVITADO,
                ])
                ->orderBy(['fecha_invitacion' => SORT_DESC]),
            'pagination' => false,
            'sort' => false,
        ]);

        return $this->render('invitaciones', [
            'invitaciones' => $invitaciones,
        ]);
    }

    /**
     * Aceptar una invitación propia: pasa a Activo (A) con fecha de alta.
     * @param int $id id de la fila de grupos_miembros
     */
    public function actionAceptar($id)
    {
        $db = Yii::$app->db;
        $tx = $db->beginTransaction();
        try {
            // Bloquear la cuenta y la invitación: si a la vez se bloquea la cuenta o se acepta su baja,
            // o se pulsa "Aceptar" dos veces, solo una operación gana y la otra ve el estado nuevo.
            $db->createCommand('SELECT id FROM {{%usuarios}} WHERE id = :id FOR UPDATE', [':id' => (int)Yii::$app->user->id])->queryScalar();
            $db->createCommand('SELECT id FROM {{%grupos_miembros}} WHERE id = :id FOR UPDATE', [':id' => (int)$id])->queryScalar();

            if (!GrupoMiembro::cuentaOperativa(Yii::$app->user->id)) {
                $tx->rollBack();
                throw new ForbiddenHttpException('Tu cuenta no está operativa.');
            }
            $invitacion = $this->findInvitacionPropia($id);
            $invitacion->clase_estado_id = GrupoMiembro::ESTADO_ACTIVO;
            $invitacion->fecha_alta = new Expression('NOW()');
            $invitacion->fecha_baja = null;

            if (!$invitacion->save()) {
                throw new \RuntimeException('No se pudo guardar la aceptación.');
            }
            if (!Registro::registrar(Registro::CLASE_INFO, 'grupos', 'Invitación aceptada al grupo id ' . $invitacion->grupo_id . '.')) {
                throw new \RuntimeException('No se pudo guardar la auditoría de la aceptación.');
            }
            $tx->commit();
        } catch (\yii\web\HttpException $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido aceptar la invitación.');
            return $this->redirect(['invitaciones']);
        }

        Yii::$app->session->setFlash('success', 'Ya formas parte del grupo "' . Html::encode($invitacion->grupo->nombre) . '".');
        return $this->redirect(['view', 'id' => $invitacion->grupo_id]);
    }

    /**
     * Rechazar una invitación propia: se borra la fila para que se pueda volver a invitar.
     * @param int $id id de la fila de grupos_miembros
     */
    public function actionRechazar($id)
    {
        $invitacion = $this->findInvitacionPropia($id);
        $grupoId = $invitacion->grupo_id;
        $invitacion->delete();

        Registro::registrar(Registro::CLASE_INFO, 'grupos', 'Invitación rechazada al grupo id ' . $grupoId . '.');
        Yii::$app->session->setFlash('success', 'Invitación rechazada.');
        return $this->redirect(['invitaciones']);
    }

    /**
     * Busca una invitación pendiente (estado I) del usuario conectado o lanza 404.
     * Así nadie puede aceptar o rechazar invitaciones de otra persona.
     */
    protected function findInvitacionPropia($id)
    {
        $invitacion = GrupoMiembro::findOne([
            'id' => $id,
            'usuario_id' => Yii::$app->user->id,
            'clase_estado_id' => GrupoMiembro::ESTADO_INVITADO,
        ]);
        if ($invitacion === null) {
            throw new NotFoundHttpException('La invitación no existe o ya no está pendiente.');
        }
        return $invitacion;
    }

    /* ======================================================================
     * INTEGRANTES
     * ====================================================================== */

    /**
     * Cambiar el permiso (L/C/G) de un integrante ACTIVO. Solo gestores G del grupo o el sysadmin.
     * @param int $id id de la fila de grupos_miembros
     */
    public function actionCambiarPermiso($id)
    {
        $nuevo = $this->request->post('permiso');
        $grupoId = $this->findMiembro($id)->grupo_id;

        return $this->ejecutarConBloqueo($grupoId, function (Grupo $grupo) use ($id, $nuevo) {
            $this->comprobarAcceso($grupo, 'gestionar');
            $miembro = $this->bloquearMiembro($id);

            if (!is_string($nuevo) || !array_key_exists($nuevo, GrupoMiembro::getClasesPermiso())) {
                return ['error', 'Permiso no válido.', ['view', 'id' => $grupo->id], false];
            }
            if ($miembro->clase_estado_id !== GrupoMiembro::ESTADO_ACTIVO) {
                return ['error', 'Solo se puede cambiar el permiso de un integrante activo.', ['view', 'id' => $grupo->id], false];
            }
            if ($miembro->clase_permiso_id === $nuevo) {
                return ['info', 'El integrante ya tiene ese permiso.', ['view', 'id' => $grupo->id], false];
            }
            if ($error = $this->motivoNoModificable($grupo, $miembro, $nuevo)) {
                return ['error', $error, ['view', 'id' => $grupo->id], false];
            }

            $anterior = $miembro->clase_permiso_id;
            $miembro->clase_permiso_id = $nuevo;
            if (!$miembro->save(false, ['clase_permiso_id'])) {
                throw new \RuntimeException('No se pudo guardar el permiso.');
            }
            $this->auditar(Registro::CLASE_INFO, 'Permiso cambiado en el grupo id ' . $grupo->id
                . ' para el usuario id ' . $miembro->usuario_id . ': ' . $anterior . ' -> ' . $nuevo . '.');
            return ['success', 'Permiso de ' . Html::encode($miembro->usuario->nick) . ' cambiado a "' . $miembro->getClasePermisoNombre() . '".', ['view', 'id' => $grupo->id]];
        });
    }

    /**
     * Dar de baja a un integrante activo (estado B) o cancelar una invitación pendiente (se borra la fila).
     * Solo gestores G del grupo o el sysadmin. Una fila que ya está de baja no se toca.
     * @param int $id id de la fila de grupos_miembros
     */
    public function actionDarBaja($id)
    {
        $grupoId = $this->findMiembro($id)->grupo_id;

        return $this->ejecutarConBloqueo($grupoId, function (Grupo $grupo) use ($id) {
            $this->comprobarAcceso($grupo, 'gestionar');
            $miembro = $this->bloquearMiembro($id);

            if ($miembro->clase_estado_id === GrupoMiembro::ESTADO_INVITADO) {
                if ($miembro->delete() === false) {
                    throw new \RuntimeException('No se pudo cancelar la invitación.');
                }
                $this->auditar(Registro::CLASE_INFO, 'Invitación cancelada en el grupo id ' . $grupo->id
                    . ' para el usuario id ' . $miembro->usuario_id . '.');
                return ['success', 'Invitación cancelada.', ['view', 'id' => $grupo->id]];
            }
            if ($miembro->clase_estado_id !== GrupoMiembro::ESTADO_ACTIVO) {
                return ['info', 'Ese integrante ya no forma parte del grupo.', ['view', 'id' => $grupo->id], false];
            }
            if ($error = $this->motivoNoModificable($grupo, $miembro, null)) {
                return ['error', $error, ['view', 'id' => $grupo->id], false];
            }

            $this->darDeBaja($miembro);
            $this->auditar(Registro::CLASE_AVISO, 'Baja en el grupo id ' . $grupo->id
                . ' del usuario id ' . $miembro->usuario_id . '.');
            return ['success', Html::encode($miembro->usuario->nick) . ' ya no forma parte del grupo.', ['view', 'id' => $grupo->id]];
        });
    }

    /**
     * El usuario conectado abandona el grupo (salvo el responsable y el último gestor).
     * @param int $id id del grupo
     */
    public function actionSalir($id)
    {
        return $this->ejecutarConBloqueo($id, function (Grupo $grupo) {
            $miembro = GrupoMiembro::findBySql(
                'SELECT * FROM ' . GrupoMiembro::tableName() . ' WHERE grupo_id = :g AND usuario_id = :u FOR UPDATE',
                [':g' => $grupo->id, ':u' => (int)Yii::$app->user->id]
            )->one();
            if ($miembro === null || $miembro->clase_estado_id !== GrupoMiembro::ESTADO_ACTIVO) {
                throw new NotFoundHttpException('No eres miembro de este grupo.');
            }
            if ($error = $this->motivoNoModificable($grupo, $miembro, null)) {
                return ['error', $error, ['view', 'id' => $grupo->id], false];
            }

            $this->darDeBaja($miembro);
            $this->auditar(Registro::CLASE_INFO, 'El usuario ha salido del grupo id ' . $grupo->id . '.');
            return ['success', 'Has salido del grupo "' . Html::encode($grupo->nombre) . '".', ['index']];
        });
    }

    /**
     * Transfiere la responsabilidad del grupo a otro integrante.
     * Solo el responsable actual o el sysadmin. El nuevo responsable debe ser miembro activo (A)
     * con permiso G y la cuenta confirmada y sin bloqueo.
     * No cambia el rol global RBAC, ni la propiedad de los datos financieros,
     * ni acepta la baja del antiguo responsable (que sigue siendo miembro G).
     * @param int $id id del grupo
     */
    public function actionTransferir($id)
    {
        $nuevoId = (int)$this->request->post('usuario_id');
        $db = Yii::$app->db;

        $tx = $db->beginTransaction();
        try {
            // Bloquear el grupo para que dos transferencias a la vez no se pisen.
            $db->createCommand('SELECT id FROM {{%grupos}} WHERE id = :id FOR UPDATE', [':id' => (int)$id])->queryScalar();
            $grupo = $this->findModel($id);
            $this->comprobarAcceso($grupo, 'transferir');

            $anterior = (int)$grupo->gestor_usuario_id;
            if ($nuevoId === $anterior) {
                $tx->rollBack();
                Yii::$app->session->setFlash('warning', 'Esa persona ya es la responsable del grupo.');
                return $this->redirect(['view', 'id' => $grupo->id]);
            }

            $miembro = GrupoMiembro::find()
                ->where(['grupo_id' => $grupo->id, 'usuario_id' => $nuevoId])
                ->one();
            if ($miembro === null || !$miembro->esGestor() || !GrupoMiembro::cuentaOperativa($nuevoId)) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'El nuevo responsable debe ser un integrante activo con permiso de gestor (G) y la cuenta confirmada y sin bloqueo.');
                return $this->redirect(['view', 'id' => $grupo->id]);
            }

            $grupo->gestor_usuario_id = $nuevoId;
            if (!$grupo->save(false)) {
                throw new \RuntimeException('No se pudo guardar el nuevo responsable.');
            }
            if (!Registro::registrar(Registro::CLASE_SEGURIDAD, 'grupos',
                'Responsable del grupo id ' . $grupo->id . ' transferido del usuario id ' . $anterior . ' al usuario id ' . $nuevoId . '.')) {
                throw new \RuntimeException('No se pudo guardar la auditoría de la transferencia.');
            }
            $tx->commit();

            Yii::$app->session->setFlash('success', 'Ahora ' . Html::encode($miembro->usuario->nick) . ' es responsable del grupo.');
        } catch (NotFoundHttpException $e) {
            $tx->rollBack();
            throw $e;
        } catch (ForbiddenHttpException $e) {
            $tx->rollBack();
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido transferir la responsabilidad. No se ha cambiado nada.');
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Ejecuta una operación sobre un grupo dentro de una transacción, con la fila del grupo bloqueada
     * (SELECT ... FOR UPDATE). Así dos cambios a la vez sobre el mismo grupo se hacen uno detrás de otro.
     *
     * La operación recibe el grupo y devuelve [tipoMensaje, mensaje, rutaRedirect, confirmar = true].
     * Con confirmar = false se deshace todo (no se ha cambiado nada).
     * Si lanza una excepción HTTP (403, 404...) se deshace y se propaga; cualquier otro error se deshace
     * y se muestra un mensaje genérico.
     */
    protected function ejecutarConBloqueo($grupoId, callable $operacion)
    {
        $db = Yii::$app->db;
        $tx = $db->beginTransaction();
        try {
            $fila = $db->createCommand('SELECT id FROM {{%grupos}} WHERE id = :id FOR UPDATE', [':id' => (int)$grupoId])->queryScalar();
            if ($fila === false) {
                throw new NotFoundHttpException('El grupo no existe.');
            }
            $grupo = Grupo::findOne((int)$grupoId);

            $resultado = $operacion($grupo);
            [$tipo, $mensaje, $ruta] = $resultado;
            $confirmar = $resultado[3] ?? true;

            if ($confirmar) {
                $tx->commit();
            } else {
                $tx->rollBack();
            }
            Yii::$app->session->setFlash($tipo, $mensaje);
            return $this->redirect($ruta);
        } catch (\yii\web\HttpException $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido completar la operación. No se ha cambiado nada.');
            return $this->redirect(['view', 'id' => (int)$grupoId]);
        }
    }

    /** Bloquea y devuelve una fila de grupos_miembros (dentro de la transacción) o lanza 404. */
    protected function bloquearMiembro($id)
    {
        $miembro = GrupoMiembro::findBySql(
            'SELECT * FROM ' . GrupoMiembro::tableName() . ' WHERE id = :id FOR UPDATE',
            [':id' => (int)$id]
        )->one();
        if ($miembro === null) {
            throw new NotFoundHttpException('El integrante no existe.');
        }
        return $miembro;
    }

    /** Guarda la auditoría; si no se puede, lanza excepción para deshacer la operación. */
    protected function auditar($clase, $texto)
    {
        if (!Registro::registrar($clase, 'grupos', $texto)) {
            throw new \RuntimeException('No se pudo guardar la auditoría.');
        }
    }

    /**
     * Devuelve un mensaje de error si el cambio no se puede hacer, o null si se puede.
     * Reglas: el responsable no se toca, y el grupo no puede quedarse sin gestor activo.
     *
     * @param Grupo $grupo
     * @param GrupoMiembro $miembro
     * @param string|null $nuevoPermiso null si es una baja
     * @return string|null
     */
    protected function motivoNoModificable(Grupo $grupo, GrupoMiembro $miembro, $nuevoPermiso)
    {
        if ($grupo->esResponsable($miembro->usuario_id)) {
            return 'El responsable del grupo no se puede cambiar ni dar de baja.';
        }

        $pierdeGestor = $miembro->esGestor()
            && ($nuevoPermiso === null || $nuevoPermiso !== GrupoMiembro::PERMISO_GESTOR);
        if ($pierdeGestor && GrupoMiembro::contarGestoresActivos($grupo->id) <= 1) {
            return 'El grupo no puede quedarse sin ningún gestor.';
        }

        return null;
    }

    /**
     * Pone al miembro en estado Baja (B) con la fecha de baja.
     */
    protected function darDeBaja(GrupoMiembro $miembro)
    {
        $miembro->clase_estado_id = GrupoMiembro::ESTADO_BAJA;
        $miembro->fecha_baja = new Expression('NOW()');
        if (!$miembro->save(false, ['clase_estado_id', 'fecha_baja'])) {
            throw new \RuntimeException('No se pudo dar de baja al integrante.');
        }
        return true;
    }

    /**
     * Busca una fila de grupos_miembros por id o lanza 404.
     */
    protected function findMiembro($id)
    {
        if (($miembro = GrupoMiembro::findOne(['id' => $id])) !== null) {
            return $miembro;
        }
        throw new NotFoundHttpException('El integrante no existe.');
    }

    /**
     * Comprueba si el usuario conectado puede hacer la acción sobre el grupo.
     * El sysadmin siempre puede, y si no es miembro se deja constancia en el registro.
     *
     * @param Grupo $model
     * @param string $accion 'ver', 'gestionar' o 'borrar'
     * @throws ForbiddenHttpException
     */
    protected function comprobarAcceso(Grupo $model, $accion)
    {
        switch ($accion) {
            case 'ver':
                $permitido = $model->puedeVerlo();
                break;
            case 'gestionar':
                $permitido = $model->puedeGestionarlo();
                break;
            case 'borrar':
            case 'transferir':
                $permitido = $model->esResponsable();
                break;
            default:
                $permitido = false;
        }

        if ($permitido) {
            return;
        }

        if (Yii::$app->user->can('sysadmin')) {
            Registro::registrar(Registro::CLASE_SEGURIDAD, 'grupos', 'Acceso de sysadmin (' . $accion . ') al grupo id ' . $model->id . ' sin ser miembro.');
            return;
        }

        throw new ForbiddenHttpException('No tienes permiso para esta acción en este grupo.');
    }

    /**
     * Busca el grupo por id o lanza un error 404.
     */
    protected function findModel($id)
    {
        if (($model = Grupo::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('El grupo no existe.');
    }
}
