<?php

namespace app\controllers;

use Yii;
use yii\helpers\Html;
use app\models\Configuracion;
use app\models\Registro;
use app\models\Usuario;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Administración de roles globales (RBAC) de los usuarios. Solo sysadmin.
 *
 * Jerarquía (no se modifica aquí): normal; gestor y admin heredan de normal; sysadmin hereda de gestor y admin.
 * Los roles globales son independientes de los permisos L/C/G de los grupos:
 * cambiar un rol NO toca las pertenencias ni los permisos en grupos.
 *
 * Protecciones:
 *  - Solo sysadmin (AccessControl). Las operaciones que cambian roles solo por POST (VerbFilter) y con CSRF.
 *  - Se valida en el servidor que el usuario y el rol existen.
 *  - No se dan roles nuevos a cuentas con la baja aceptada.
 *  - No se puede quitar el rol sysadmin al último sysadmin operativo (activo y confirmado).
 *  - Un sysadmin no puede quitarse a sí mismo el rol sysadmin.
 *  - Un usuario no se queda nunca sin ningún rol asignado.
 *  - Asignar un rol no borra los demás roles del usuario (se mantiene la política actual de roles múltiples).
 *  - El cambio y su auditoría se hacen en la misma transacción, con bloqueo de filas.
 */
class RbacController extends Controller
{
    /** Roles globales que se gestionan desde esta pantalla, en orden de menor a mayor. */
    const ROLES = ['normal', 'gestor', 'admin', 'sysadmin'];

    const ROL_SYSADMIN = 'sysadmin';

    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => [self::ROL_SYSADMIN],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'asignar' => ['POST'],
                    'quitar' => ['POST'],
                ],
            ],
        ]);
    }

    /**
     * Listado de usuarios con sus roles directos y heredados. Filtros: texto y rol directo.
     */
    public function actionIndex()
    {
        $texto = trim((string)$this->request->get('texto', ''));
        $rol = (string)$this->request->get('rol', '');
        if ($rol !== '' && !in_array($rol, self::ROLES, true)) {
            $rol = '';
        }
        $heredados = (bool)$this->request->get('heredados', false);

        $query = Usuario::find();
        if ($texto !== '') {
            $query->andWhere(['or',
                ['like', 'nick', $texto],
                ['like', 'email', $texto],
                ['like', 'nombre', $texto],
                ['like', 'apellidos', $texto],
            ]);
        }
        if ($rol !== '') {
            $query->andWhere(['id' => $heredados ? self::idsConRolEfectivo($rol) : Yii::$app->authManager->getUserIdsByRole($rol)]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => max(1, Configuracion::getEntero(Configuracion::PAGINACION, 10))],
            'sort' => [
                'defaultOrder' => ['nick' => SORT_ASC],
                'attributes' => ['id', 'nick', 'email', 'nombre'],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'texto' => $texto,
            'rol' => $rol,
            'heredados' => $heredados,
        ]);
    }

    /**
     * Detalle de los roles de un usuario, con el formulario para asignar y los botones para quitar.
     */
    public function actionView($id)
    {
        $usuario = $this->findUsuario($id);

        return $this->render('view', [
            'usuario' => $usuario,
            'directos' => self::rolesDirectos($usuario->id),
            'heredados' => self::rolesHeredados($usuario->id),
            'asignables' => array_values(array_diff(self::ROLES, self::rolesDirectos($usuario->id))),
        ]);
    }

    /**
     * Asigna un rol a un usuario (sin quitarle los que ya tiene).
     */
    public function actionAsignar($id)
    {
        $rolNombre = (string)$this->request->post('rol', '');
        $auth = Yii::$app->authManager;
        $db = Yii::$app->db;

        $tx = $db->beginTransaction();
        try {
            $usuario = $this->bloquearUsuario($id);
            $rol = $this->rolValido($rolNombre);

            if ($rol === null) {
                return $this->volver($tx, $id, 'error', 'El rol indicado no existe.');
            }
            if ($usuario->getBajaAceptada()) {
                return $this->volver($tx, $id, 'error', 'No se pueden asignar roles a una cuenta dada de baja.');
            }
            if ($auth->getAssignment($rol->name, (string)$usuario->id) !== null) {
                return $this->volver($tx, $id, 'warning', 'El usuario ya tiene asignado el rol "' . $rol->name . '".');
            }

            $auth->assign($rol, (string)$usuario->id);
            $this->auditar('Rol "' . $rol->name . '" asignado al usuario ' . $usuario->nick . ' (id ' . $usuario->id . ').');
            $tx->commit();

            Yii::$app->session->setFlash('success', 'Rol "' . Html::encode($rol->name) . '" asignado a ' . Html::encode($usuario->nick) . '.');
        } catch (NotFoundHttpException $e) {
            $tx->rollBack();
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido asignar el rol. No se ha cambiado nada.');
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /**
     * Quita un rol asignado directamente a un usuario.
     */
    public function actionQuitar($id)
    {
        $rolNombre = (string)$this->request->post('rol', '');
        $auth = Yii::$app->authManager;
        $db = Yii::$app->db;

        $tx = $db->beginTransaction();
        try {
            $usuario = $this->bloquearUsuario($id);
            $rol = $this->rolValido($rolNombre);

            if ($rol === null) {
                return $this->volver($tx, $id, 'error', 'El rol indicado no existe.');
            }
            if ($auth->getAssignment($rol->name, (string)$usuario->id) === null) {
                return $this->volver($tx, $id, 'warning', 'El usuario no tiene asignado directamente el rol "' . $rol->name . '".');
            }
            if (count(self::rolesDirectos($usuario->id)) <= 1) {
                return $this->volver($tx, $id, 'error', 'El usuario no puede quedarse sin ningún rol. Asígnale otro antes de quitar este.');
            }

            if ($rol->name === self::ROL_SYSADMIN) {
                if ((int)$usuario->id === (int)Yii::$app->user->id) {
                    return $this->volver($tx, $id, 'error', 'No puedes quitarte a ti mismo el rol sysadmin.');
                }
                if ($this->esSysadminOperativo($usuario) && $this->contarSysadminsOperativos(true) <= 1) {
                    return $this->volver($tx, $id, 'error', 'No se puede quitar el rol sysadmin al último sysadmin operativo.');
                }
            }

            $auth->revoke($rol, (string)$usuario->id);
            $this->auditar('Rol "' . $rol->name . '" quitado al usuario ' . $usuario->nick . ' (id ' . $usuario->id . ').');
            $tx->commit();

            Yii::$app->session->setFlash('success', 'Rol "' . Html::encode($rol->name) . '" quitado a ' . Html::encode($usuario->nick) . '.');
        } catch (NotFoundHttpException $e) {
            $tx->rollBack();
            throw $e;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error($e->getMessage(), __METHOD__);
            Yii::$app->session->setFlash('error', 'No se ha podido quitar el rol. No se ha cambiado nada.');
        }

        return $this->redirect(['view', 'id' => $id]);
    }

    /* ---------------------------------------------------------------------
     * Métodos de apoyo (públicos y estáticos los que pueden reutilizar las vistas)
     * --------------------------------------------------------------------- */

    /**
     * Roles asignados directamente al usuario (solo los de la jerarquía del proyecto).
     * @return string[]
     */
    public static function rolesDirectos($usuarioId)
    {
        $asignados = array_keys(Yii::$app->authManager->getAssignments((string)$usuarioId));
        return array_values(array_intersect(self::ROLES, $asignados));
    }

    /**
     * Usuarios que tienen el rol directamente o lo heredan de otro rol.
     * Ejemplo: con 'admin' también salen los usuarios con 'sysadmin'.
     * @return string[]
     */
    public static function idsConRolEfectivo($rol)
    {
        $auth = Yii::$app->authManager;
        $ids = [];
        foreach (self::ROLES as $nombre) {
            if ($nombre === $rol || isset($auth->getChildRoles($nombre)[$rol])) {
                $ids = array_merge($ids, $auth->getUserIdsByRole($nombre));
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Roles que el usuario tiene por herencia y no le han sido asignados directamente.
     * Ejemplo: sysadmin directo → hereda gestor, admin y normal.
     * @return string[]
     */
    public static function rolesHeredados($usuarioId)
    {
        $auth = Yii::$app->authManager;
        $directos = self::rolesDirectos($usuarioId);
        $efectivos = [];
        foreach ($directos as $nombre) {
            foreach ($auth->getChildRoles($nombre) as $hijo) {
                $efectivos[$hijo->name] = true;
            }
        }
        return array_values(array_intersect(self::ROLES, array_diff(array_keys($efectivos), $directos)));
    }

    /**
     * Busca el usuario y bloquea su fila hasta el final de la transacción.
     */
    protected function bloquearUsuario($id)
    {
        $fila = Yii::$app->db->createCommand('SELECT id FROM {{%usuarios}} WHERE id = :id FOR UPDATE', [':id' => (int)$id])->queryScalar();
        if ($fila === false) {
            throw new NotFoundHttpException('El usuario no existe.');
        }
        return Usuario::findOne((int)$id);
    }

    /**
     * Devuelve el rol si es uno de los roles gestionados y existe en authManager; si no, null.
     */
    protected function rolValido($nombre)
    {
        if (!in_array($nombre, self::ROLES, true)) {
            return null;
        }
        return Yii::$app->authManager->getRole($nombre);
    }

    /** Sysadmin operativo = cuenta activa, confirmada y sin baja aceptada. */
    protected function esSysadminOperativo(Usuario $usuario)
    {
        return (int)$usuario->bloqueado === Usuario::BLOQUEADO_NO
            && (int)$usuario->confirmado === Usuario::CONFIRMADO_SI
            && !$usuario->getBajaAceptada();
    }

    /**
     * Cuenta los sysadmin operativos con el rol asignado directamente.
     * Con $bloquear = true bloquea las asignaciones de sysadmin para evitar que dos cambios a la vez dejen el sistema sin sysadmin.
     */
    protected function contarSysadminsOperativos($bloquear = false)
    {
        $tabla = Yii::$app->authManager->assignmentTable;
        $sql = 'SELECT user_id FROM ' . $tabla . ' WHERE item_name = :rol' . ($bloquear ? ' FOR UPDATE' : '');
        $ids = Yii::$app->db->createCommand($sql, [':rol' => self::ROL_SYSADMIN])->queryColumn();
        if (!$ids) {
            return 0;
        }
        return (int)Usuario::find()->where([
            'id' => $ids,
            'bloqueado' => Usuario::BLOQUEADO_NO,
            'confirmado' => Usuario::CONFIRMADO_SI,
        ])->count();
    }

    /**
     * Guarda el cambio en el registro de actividad. Si no se puede guardar, lanza excepción para deshacer el cambio.
     */
    protected function auditar($texto)
    {
        if (!Registro::registrar(Registro::CLASE_SEGURIDAD, 'rbac', $texto)) {
            throw new \RuntimeException('No se pudo guardar la auditoría del cambio de rol.');
        }
    }

    /**
     * Deshace la transacción, deja un mensaje y vuelve a la ficha del usuario.
     */
    protected function volver($tx, $id, $tipo, $mensaje)
    {
        if ($tx->isActive) {
            $tx->rollBack();
        }
        Yii::$app->session->setFlash($tipo, $mensaje);
        return $this->redirect(['view', 'id' => $id]);
    }

    protected function findUsuario($id)
    {
        if (($usuario = Usuario::findOne((int)$id)) !== null) {
            return $usuario;
        }
        throw new NotFoundHttpException('El usuario no existe.');
    }
}
