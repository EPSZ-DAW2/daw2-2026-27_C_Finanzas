<?php

namespace app\models;

use Yii;
use yii\db\Expression;

/**
 * Modelo ActiveRecord para la tabla "grupos_miembros" (integrantes y permisos de espacios compartidos).
 *
 * Métodos comunes de permisos L/C/G para todo el equipo (C2, C3, C4):
 *   GrupoMiembro::puedeVer($grupoId)         -> L, C o G activo (ver datos del grupo).
 *   GrupoMiembro::puedeColaborar($grupoId)   -> C o G activo (añadir/editar movimientos).
 *   GrupoMiembro::puedeGestionar($grupoId)   -> G activo (invitar, cambiar permisos, dar de baja).
 *   GrupoMiembro::permisoEnGrupo($grupoId)   -> 'L', 'C', 'G' o null si no es miembro activo.
 *   GrupoMiembro::idsGruposDelUsuario()      -> [ids de grupos] donde el usuario está activo.
 *   GrupoMiembro::idsGruposDelUsuario(null, GrupoMiembro::PERMISO_COLABORADOR) -> solo donde puede colaborar.
 * Si no se pasa $usuarioId se usa el usuario conectado. Un invitado (sin sesión) no tiene permisos.
 * Solo cuentan los miembros con estado A (Activo): I (invitado pendiente) y B (baja) no tienen permisos.
 * Además la cuenta del usuario debe estar operativa (confirmada y sin bloqueo): una cuenta bloqueada
 * o dada de baja no ejerce permisos de grupo. Al desbloquearla, recupera sus permisos.
 *   GrupoMiembro::idsUsuariosActivosDelGrupo($grupoId) -> destinatarios válidos de avisos del grupo.
 *
 * @property int $id Identificador único de la pertenencia al grupo.
 * @property int $grupo_id Identificador del grupo compartido relacionado.
 * @property int $usuario_id Identificador del usuario miembro del grupo.
 * @property string $clase_permiso_id Código de permiso dentro del grupo: L=Lectura, C=Colaborador (añadir movimientos), G=Gestor de grupo.
 * @property string $clase_estado_id Código de estado del miembro: I=Invitado (pendiente), A=Activo, B=Baja.
 * @property string|null $fecha_invitacion Fecha y hora en la que se envió la invitación al grupo.
 * @property string|null $fecha_alta Fecha y hora en la que el usuario aceptó la invitación, o NULL si aún está pendiente.
 * @property string|null $fecha_baja Fecha y hora de baja del grupo, o NULL si sigue perteneciendo a él.
 *
 * @property Grupo $grupo Relación con el grupo compartido al que pertenece el registro.
 * @property Usuario $usuario Relación con el usuario integrante del grupo.
 */
class GrupoMiembro extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de permisos dentro de un grupo compartido.
     */
    const PERMISO_LECTURA = 'L';
    const PERMISO_COLABORADOR = 'C';
    const PERMISO_GESTOR = 'G';

    /**
     * Constantes de la lista fija de estados de un miembro dentro del grupo.
     */
    const ESTADO_INVITADO = 'I';
    const ESTADO_ACTIVO = 'A';
    const ESTADO_BAJA = 'B';

    /**
     * Nivel de cada permiso para poder compararlos (G incluye C, y C incluye L).
     */
    const NIVELES_PERMISO = [
        self::PERMISO_LECTURA => 1,
        self::PERMISO_COLABORADOR => 2,
        self::PERMISO_GESTOR => 3,
    ];

    /**
     * Caché por petición de los permisos ya consultados: [usuario_id][grupo_id] => 'L'|'C'|'G'|null.
     * Evita repetir la misma consulta muchas veces al pintar un listado.
     */
    private static $cachePermisos = [];

    /**
     * Devuelve el listado fijo de niveles de permiso dentro de un grupo
     * para desplegables, filtros y vistas de administración.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesPermiso()
    {
        return [
            self::PERMISO_LECTURA => 'Solo Lectura',
            self::PERMISO_COLABORADOR => 'Colaborador',
            self::PERMISO_GESTOR => 'Gestor de grupo',
        ];
    }

    /**
     * Devuelve el listado fijo de estados posibles de un integrante en el grupo
     * para desplegables, filtros y listados.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesEstado()
    {
        return [
            self::ESTADO_INVITADO => 'Invitado (pendiente)',
            self::ESTADO_ACTIVO => 'Activo',
            self::ESTADO_BAJA => 'Baja',
        ];
    }

    /**
     * Devuelve el nombre legible del permiso asignado al miembro actual.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo del permiso en el grupo.
     */
    public function getClasePermisoNombre()
    {
        $permisos = self::getClasesPermiso();
        return $permisos[$this->clase_permiso_id] ?? $this->clase_permiso_id;
    }

    /**
     * Devuelve el nombre legible del estado actual del miembro en el grupo.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo del estado del miembro.
     */
    public function getClaseEstadoNombre()
    {
        $estados = self::getClasesEstado();
        return $estados[$this->clase_estado_id] ?? $this->clase_estado_id;
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'grupos_miembros';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['fecha_alta', 'fecha_baja'], 'default', 'value' => null],
            [['clase_permiso_id'], 'default', 'value' => self::PERMISO_COLABORADOR],
            [['clase_estado_id'], 'default', 'value' => self::ESTADO_INVITADO],
            [['grupo_id', 'usuario_id'], 'required'],
            [['grupo_id', 'usuario_id'], 'integer'],
            [['fecha_invitacion', 'fecha_alta', 'fecha_baja'], 'safe'],
            [['clase_permiso_id', 'clase_estado_id'], 'string', 'max' => 1],
            [['clase_permiso_id'], 'in', 'range' => [
                self::PERMISO_LECTURA,
                self::PERMISO_COLABORADOR,
                self::PERMISO_GESTOR,
            ]],
            [['clase_estado_id'], 'in', 'range' => [
                self::ESTADO_INVITADO,
                self::ESTADO_ACTIVO,
                self::ESTADO_BAJA,
            ]],
            [['grupo_id', 'usuario_id'], 'unique', 'targetAttribute' => ['grupo_id', 'usuario_id'], 'message' => 'Este usuario ya forma parte o tiene una invitación en este grupo.'],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
        ];
    }

    /**
     * Etiquetas legibles en español para formularios, vistas de detalle y tablas GridView.
     *
     * @return array<string, string>
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'grupo_id' => 'Grupo',
            'usuario_id' => 'Usuario',
            'clase_permiso_id' => 'Permiso en el grupo',
            'clase_estado_id' => 'Estado',
            'fecha_invitacion' => 'Fecha de invitación',
            'fecha_alta' => 'Fecha de alta',
            'fecha_baja' => 'Fecha de baja',
        ];
    }

    /**
     * Al guardar o borrar un miembro se vacía la caché de permisos,
     * para que los cambios (nuevo permiso, baja...) se vean en la misma petición.
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        self::$cachePermisos = [];
    }

    public function afterDelete()
    {
        parent::afterDelete();
        self::$cachePermisos = [];
    }

    /**
     * Consulta relacional hacia el modelo [[Grupo]] al que pertenece el miembro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] que es miembro del grupo.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /* ======================================================================
     * MÉTODOS COMUNES DE PERMISOS L/C/G
     * ====================================================================== */

    /**
     * Devuelve el id del usuario a comprobar: el que se pasa o, si es null, el conectado.
     * Devuelve null si no hay usuario (invitado sin sesión).
     *
     * @param int|null $usuarioId
     * @return int|null
     */
    protected static function resolverUsuarioId($usuarioId = null)
    {
        if ($usuarioId !== null) {
            return (int)$usuarioId;
        }
        if (Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            return (int)Yii::$app->user->id;
        }
        return null;
    }

    /**
     * Devuelve el permiso ('L', 'C' o 'G') del usuario en el grupo,
     * o null si no es miembro activo (no existe, está invitado pendiente o de baja)
     * o si su cuenta no está operativa (bloqueada, sin confirmar o dada de baja).
     *
     * @param int $grupoId
     * @param int|null $usuarioId Si es null, el usuario conectado.
     * @return string|null
     */
    public static function permisoEnGrupo($grupoId, $usuarioId = null)
    {
        $usuarioId = self::resolverUsuarioId($usuarioId);
        if ($usuarioId === null || $grupoId === null) {
            return null;
        }
        $grupoId = (int)$grupoId;

        if (!isset(self::$cachePermisos[$usuarioId]) || !array_key_exists($grupoId, self::$cachePermisos[$usuarioId])) {
            $permiso = self::consultaPertenenciasValidas()
                ->select('gm.clase_permiso_id')
                ->andWhere([
                    'gm.grupo_id' => $grupoId,
                    'gm.usuario_id' => $usuarioId,
                ])
                ->scalar();
            self::$cachePermisos[$usuarioId][$grupoId] = ($permiso === false) ? null : $permiso;
        }
        return self::$cachePermisos[$usuarioId][$grupoId];
    }

    /**
     * Indica si el usuario tiene en el grupo, como mínimo, el permiso indicado.
     * Ejemplo: tienePermiso($grupoId, 'C') es true para C y para G.
     *
     * @param int $grupoId
     * @param string $permisoMinimo 'L', 'C' o 'G'.
     * @param int|null $usuarioId Si es null, el usuario conectado.
     * @return bool
     */
    public static function tienePermiso($grupoId, $permisoMinimo, $usuarioId = null)
    {
        $permiso = self::permisoEnGrupo($grupoId, $usuarioId);
        if ($permiso === null || !isset(self::NIVELES_PERMISO[$permisoMinimo])) {
            return false;
        }
        return (self::NIVELES_PERMISO[$permiso] ?? 0) >= self::NIVELES_PERMISO[$permisoMinimo];
    }

    /**
     * L, C o G activo: puede ver los datos del grupo (cuentas, movimientos, metas...).
     */
    public static function puedeVer($grupoId, $usuarioId = null)
    {
        return self::tienePermiso($grupoId, self::PERMISO_LECTURA, $usuarioId);
    }

    /**
     * C o G activo: puede añadir y editar movimientos del grupo.
     */
    public static function puedeColaborar($grupoId, $usuarioId = null)
    {
        return self::tienePermiso($grupoId, self::PERMISO_COLABORADOR, $usuarioId);
    }

    /**
     * G activo: puede gestionar el grupo (invitar, cambiar permisos, dar de baja miembros).
     */
    public static function puedeGestionar($grupoId, $usuarioId = null)
    {
        return self::tienePermiso($grupoId, self::PERMISO_GESTOR, $usuarioId);
    }

    /**
     * Ids de los grupos donde el usuario es miembro activo con, como mínimo, el permiso indicado.
     * Sirve para filtrar listados: ->andWhere(['grupo_id' => GrupoMiembro::idsGruposDelUsuario()])
     *
     * @param int|null $usuarioId Si es null, el usuario conectado.
     * @param string $permisoMinimo 'L' (por defecto), 'C' o 'G'.
     * @return int[] Lista de ids (vacía si no pertenece a ningún grupo o no hay sesión).
     */
    public static function idsGruposDelUsuario($usuarioId = null, $permisoMinimo = self::PERMISO_LECTURA)
    {
        $usuarioId = self::resolverUsuarioId($usuarioId);
        if ($usuarioId === null || !isset(self::NIVELES_PERMISO[$permisoMinimo])) {
            return [];
        }

        $permisosValidos = [];
        foreach (self::NIVELES_PERMISO as $codigo => $nivel) {
            if ($nivel >= self::NIVELES_PERMISO[$permisoMinimo]) {
                $permisosValidos[] = $codigo;
            }
        }

        $ids = self::consultaPertenenciasValidas()
            ->select('gm.grupo_id')
            ->andWhere([
                'gm.usuario_id' => $usuarioId,
                'gm.clase_permiso_id' => $permisosValidos,
            ])
            ->column();

        return array_map('intval', $ids);
    }

    /**
     * Número de gestores (G) activos y con la cuenta operativa que tiene un grupo.
     * Sirve para no dejar un grupo sin gestor operativo al cambiar permisos o dar de baja.
     *
     * @param int $grupoId
     * @return int
     */
    public static function contarGestoresActivos($grupoId)
    {
        return (int)self::consultaPertenenciasValidas()
            ->andWhere([
                'gm.grupo_id' => (int)$grupoId,
                'gm.clase_permiso_id' => self::PERMISO_GESTOR,
            ])
            ->count();
    }

    /**
     * Ids de los usuarios que pueden recibir avisos de un grupo: pertenencia activa (A)
     * y cuenta operativa. Para alertas compartidas de C2 y C4.
     *
     * @param int $grupoId
     * @param string $permisoMinimo 'L' (por defecto), 'C' o 'G'.
     * @return int[]
     */
    public static function idsUsuariosActivosDelGrupo($grupoId, $permisoMinimo = self::PERMISO_LECTURA)
    {
        if (!isset(self::NIVELES_PERMISO[$permisoMinimo])) {
            return [];
        }
        $permisosValidos = array_keys(array_filter(self::NIVELES_PERMISO, function ($nivel) use ($permisoMinimo) {
            return $nivel >= self::NIVELES_PERMISO[$permisoMinimo];
        }));

        $ids = self::consultaPertenenciasValidas()
            ->select('gm.usuario_id')
            ->andWhere([
                'gm.grupo_id' => (int)$grupoId,
                'gm.clase_permiso_id' => $permisosValidos,
            ])
            ->column();

        return array_map('intval', $ids);
    }

    /**
     * Indica si la cuenta de un usuario está operativa: confirmada y sin ningún bloqueo
     * (ni por intentos, ni administrativo, ni baja aceptada).
     * Una cuenta bloqueada conserva sus pertenencias y recupera sus permisos al desbloquearse.
     *
     * @param int $usuarioId
     * @return bool
     */
    public static function cuentaOperativa($usuarioId)
    {
        return Usuario::find()->where([
            'id' => (int)$usuarioId,
            'bloqueado' => Usuario::BLOQUEADO_NO,
            'confirmado' => Usuario::CONFIRMADO_SI,
        ])->exists();
    }

    /**
     * Cierra las pertenencias de un usuario cuando se acepta definitivamente la baja de su cuenta.
     *  - Cancela sus invitaciones pendientes (I): se borra la fila, igual que "Cancelar invitación".
     *  - Pasa sus pertenencias activas L o C a Baja (B), con la fecha de baja.
     * No toca movimientos, cuentas, presupuestos, metas ni otros datos financieros.
     * Debe llamarse DENTRO de la transacción que acepta la baja: si algo falla, se deshace todo.
     * Si el usuario aún tiene alguna pertenencia activa con permiso G, lanza una excepción
     * (las responsabilidades de gestión se resuelven antes de aceptar la baja).
     *
     * @param int $usuarioId
     * @return array{invitaciones: int, pertenencias: int} Filas canceladas y filas pasadas a B.
     * @throws \RuntimeException
     */
    public static function cerrarPertenenciasPorBaja($usuarioId)
    {
        $usuarioId = (int)$usuarioId;
        $db = static::getDb();
        if ($db->getTransaction() === null) {
            throw new \RuntimeException('cerrarPertenenciasPorBaja() debe ejecutarse dentro de una transacción.');
        }

        // Bloquear las filas del usuario para que una invitación o un cambio de permiso simultáneo no se cuele.
        $db->createCommand('SELECT id FROM ' . static::tableName() . ' WHERE usuario_id = :u FOR UPDATE', [':u' => $usuarioId])->queryColumn();

        $gestorActivo = static::find()->where([
            'usuario_id' => $usuarioId,
            'clase_estado_id' => self::ESTADO_ACTIVO,
            'clase_permiso_id' => self::PERMISO_GESTOR,
        ])->exists();
        if ($gestorActivo) {
            throw new \RuntimeException('El usuario todavía es gestor (G) activo en algún grupo.');
        }

        $invitaciones = static::deleteAll([
            'usuario_id' => $usuarioId,
            'clase_estado_id' => self::ESTADO_INVITADO,
        ]);

        $pertenencias = static::updateAll(
            ['clase_estado_id' => self::ESTADO_BAJA, 'fecha_baja' => new Expression('NOW()')],
            [
                'usuario_id' => $usuarioId,
                'clase_estado_id' => self::ESTADO_ACTIVO,
                'clase_permiso_id' => [self::PERMISO_LECTURA, self::PERMISO_COLABORADOR],
            ]
        );

        self::$cachePermisos = [];

        return ['invitaciones' => (int)$invitaciones, 'pertenencias' => (int)$pertenencias];
    }

    /**
     * Consulta común: pertenencias activas (A) de usuarios con la cuenta operativa.
     * Alias: gm = grupos_miembros, u = usuarios.
     *
     * @return \yii\db\ActiveQuery
     */
    protected static function consultaPertenenciasValidas()
    {
        return static::find()
            ->alias('gm')
            ->innerJoin(['u' => Usuario::tableName()], 'u.id = gm.usuario_id')
            ->where([
                'gm.clase_estado_id' => self::ESTADO_ACTIVO,
                'u.bloqueado' => Usuario::BLOQUEADO_NO,
                'u.confirmado' => Usuario::CONFIRMADO_SI,
            ]);
    }

    /* --- Atajos sobre una fila concreta (para vistas y listados) --- */

    /** @return bool true si el miembro está activo (estado A). */
    public function esActivo()
    {
        return $this->clase_estado_id === self::ESTADO_ACTIVO;
    }

    /** @return bool true si es gestor (G) y está activo. */
    public function esGestor()
    {
        return $this->esActivo() && $this->clase_permiso_id === self::PERMISO_GESTOR;
    }

    /** @return bool true si puede añadir movimientos (C o G) y está activo. */
    public function esColaborador()
    {
        return $this->esActivo() && in_array($this->clase_permiso_id, [self::PERMISO_COLABORADOR, self::PERMISO_GESTOR], true);
    }
}
