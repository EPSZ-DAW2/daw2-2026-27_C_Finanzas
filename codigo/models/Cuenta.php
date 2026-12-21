<?php

namespace app\models;

use Yii;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * Modelo de la tabla "cuentas" (G3 · C3): cuentas y carteras personales o de grupo.
 *
 * Los campos de auditoría (crea_usuario_id, crea_fecha, modi_usuario_id, modi_fecha)
 * no son asignables desde formularios y se rellenan automáticamente mediante behaviors.
 *
 * @property int $id
 * @property int $usuario_id Usuario dueño de la cuenta.
 * @property int|null $grupo_id Grupo con el que se comparte o NULL si es una cuenta personal.
 * @property string $nombre Nombre de la cuenta (ej: "Banco Principal").
 * @property string $clase_cuenta_id Código de clase de cuenta: E=Efectivo, B=Banco, T=Tarjeta, A=Ahorro, O=Otra.
 * @property float $saldo_inicial Saldo al crear la cuenta. Saldo actual = saldo_inicial + ingresos - gastos.
 * @property int $activa Indicador de cuenta activa: 0=No (oculta, se conservan movimientos), 1=Si.
 * @property string|null $descripcion Descripción adicional o NULL.
 * @property int|null $crea_usuario_id Usuario que ha creado el registro o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 *
 * @property Usuario|null $creaUsuario
 * @property Grupo|null $grupo
 * @property Meta[] $metas
 * @property Usuario|null $modiUsuario
 * @property Transaccion[] $transacciones
 * @property Usuario $usuario
 * @property Vencimiento[] $vencimientos
 */
class Cuenta extends \yii\db\ActiveRecord
{
    const CLASE_EFECTIVO = 'E';
    const CLASE_BANCO = 'B';
    const CLASE_TARJETA = 'T';
    const CLASE_AHORRO = 'A';
    const CLASE_OTRA = 'O';

    const ACTIVA_NO = 0;
    const ACTIVA_SI = 1;

    /**
     * Lista fija de clases de cuenta (código => texto), para desplegables y vistas.
     *
     * @return array<string, string>
     */
    public static function clasesCuenta()
    {
        return [
            self::CLASE_EFECTIVO => 'Efectivo',
            self::CLASE_BANCO => 'Banco',
            self::CLASE_TARJETA => 'Tarjeta',
            self::CLASE_AHORRO => 'Ahorro',
            self::CLASE_OTRA => 'Otra',
        ];
    }

    /**
     * Lista fija de estados de la cuenta para filtros y vistas.
     *
     * @return array<int, string>
     */
    public static function getEstadosActiva(): array
    {
        return [
            self::ACTIVA_SI => 'Activa',
            self::ACTIVA_NO => 'Inactiva',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'cuentas';
    }

    /**
     * Auditoría automática: autor/fecha de creación y última modificación.
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'crea_fecha',
                'updatedAtAttribute' => 'modi_fecha',
                'value' => new Expression('NOW()'),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'crea_usuario_id',
                'updatedByAttribute' => 'modi_usuario_id',
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'descripcion'], 'trim'],
            [['grupo_id', 'descripcion'], 'default', 'value' => null],
            [['clase_cuenta_id'], 'default', 'value' => self::CLASE_BANCO],
            [['saldo_inicial'], 'default', 'value' => 0.00],
            [['activa'], 'default', 'value' => self::ACTIVA_SI],
            [['usuario_id', 'nombre', 'clase_cuenta_id'], 'required'],
            [['usuario_id', 'grupo_id'], 'integer'],
            [['activa'], 'boolean'],
            [['saldo_inicial'], 'number', 'min' => -9999999999.99, 'max' => 9999999999.99],
            [['descripcion'], 'string'],
            [['nombre'], 'string', 'max' => 100],
            [['clase_cuenta_id'], 'string', 'max' => 1],
            [['clase_cuenta_id'], 'in', 'range' => array_keys(self::clasesCuenta())],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'usuario_id' => 'Propietario',
            'grupo_id' => 'Grupo',
            'nombre' => 'Nombre',
            'clase_cuenta_id' => 'Tipo de cuenta',
            'saldo_inicial' => 'Saldo inicial',
            'activa' => 'Activa',
            'descripcion' => 'Descripción',
            'crea_usuario_id' => 'Creado por',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeHints()
    {
        return [
            'saldo_inicial' => 'Importe con el que parte la cuenta. El saldo actual se calcula sumando ingresos y restando gastos.',
            'activa' => 'Las cuentas inactivas no aparecen al crear nuevos movimientos, pero conservan todo su historial.',
        ];
    }

    /* ======================================================================
     * CONTRATO DE SELECCIÓN Y CONSULTA AUTORIZADA (C2 / C3 / C4)
     * ====================================================================== */

    /**
     * Consulta base con todas las cuentas (activas e inactivas) autorizadas para un usuario:
     * sus cuentas personales más las de los grupos donde tiene al menos $permisoMinimo activo.
     *
     * @param int $usuarioId ID del usuario.
     * @param string $permisoMinimo Permiso mínimo en grupos ('L', 'C' o 'G').
     * @return ActiveQuery
     */
    public static function consultaAutorizadas(int $usuarioId, string $permisoMinimo = GrupoMiembro::PERMISO_LECTURA): ActiveQuery
    {
        $query = static::find();
        if (!GrupoMiembro::cuentaOperativa($usuarioId)) {
            return $query->where('0=1');
        }

        $gruposIds = GrupoMiembro::idsGruposDelUsuario($usuarioId, $permisoMinimo);
        $personal = ['cuentas.usuario_id' => $usuarioId, 'cuentas.grupo_id' => null];

        if ($gruposIds === []) {
            return $query->where($personal);
        }

        return $query->where(['or', $personal, ['cuentas.grupo_id' => $gruposIds]]);
    }

    /**
     * Contrato común para desplegables (dropDownList) de C2, C3 y C4.
     * Devuelve un array [id => etiqueta] con las cuentas activas autorizadas para el usuario,
     * opcionalmente filtrado a un grupo concreto o solo al ámbito personal.
     *
     * Uso habitual:
     *  - Todas las cuentas activas visibles (personal + grupos): Cuenta::listaActivas($usuarioId)
     *  - Solo cuentas activas de un grupo concreto:              Cuenta::listaActivas($usuarioId, $grupoId)
     *  - Solo cuentas activas personales:                        Cuenta::listaActivas($usuarioId, null, true)
     *  - Cuentas de grupo donde puede colaborar (C/G):           Cuenta::listaActivas($usuarioId, $grupoId, false, GrupoMiembro::PERMISO_COLABORADOR)
     *
     * @param int|null $usuarioId ID del usuario (null = usuario conectado en sesión).
     * @param int|null $grupoId ID del grupo concreto o null para no limitar a un único grupo.
     * @param bool $soloPersonales Si es true y $grupoId es null, devuelve únicamente cuentas personales.
     * @param string $permisoMinimo Permiso mínimo exigido en cuentas de grupo ('L', 'C' o 'G').
     * @return array<int, string> Mapa [cuenta_id => etiqueta legible] listo para dropDownList().
     */
    public static function listaActivas(
        ?int $usuarioId = null,
        ?int $grupoId = null,
        bool $soloPersonales = false,
        string $permisoMinimo = GrupoMiembro::PERMISO_LECTURA
    ): array {
        $uid = self::resolverUsuarioId($usuarioId);
        if ($uid === null || !GrupoMiembro::cuentaOperativa($uid)) {
            return [];
        }

        $query = static::find()
            ->with('grupo')
            ->where(['cuentas.activa' => self::ACTIVA_SI]);

        $mostrarAmbito = false;

        if ($grupoId !== null) {
            if (!GrupoMiembro::tienePermiso($grupoId, $permisoMinimo, $uid)) {
                return [];
            }
            $query->andWhere(['cuentas.grupo_id' => $grupoId]);
        } elseif ($soloPersonales) {
            $query->andWhere(['cuentas.usuario_id' => $uid, 'cuentas.grupo_id' => null]);
        } else {
            $gruposIds = GrupoMiembro::idsGruposDelUsuario($uid, $permisoMinimo);
            $personal = ['cuentas.usuario_id' => $uid, 'cuentas.grupo_id' => null];
            if ($gruposIds === []) {
                $query->andWhere($personal);
            } else {
                $query->andWhere(['or', $personal, ['cuentas.grupo_id' => $gruposIds]]);
                $mostrarAmbito = true;
            }
        }

        $cuentas = $query
            ->orderBy([
                new Expression('CASE WHEN cuentas.grupo_id IS NULL THEN 0 ELSE 1 END ASC'),
                'cuentas.grupo_id' => SORT_ASC,
                'cuentas.nombre' => SORT_ASC,
                'cuentas.id' => SORT_ASC,
            ])
            ->all();

        $resultado = [];
        foreach ($cuentas as $cuenta) {
            $detalle = $cuenta->getClaseCuentaNombre();
            if ($mostrarAmbito) {
                $detalle .= ' · ' . $cuenta->getAmbitoNombre();
            }
            $resultado[(int) $cuenta->id] = $cuenta->nombre . ' (' . $detalle . ')';
        }

        return $resultado;
    }

    /* ======================================================================
     * PERMISOS Y UTILIDADES DE DOMINIO
     * ====================================================================== */

    /** Indica si la cuenta es personal (sin grupo asociado). */
    public function esPersonal(): bool
    {
        return $this->grupo_id === null;
    }

    /** Indica si la cuenta está activa. */
    public function esActiva(): bool
    {
        return (int) $this->activa === self::ACTIVA_SI;
    }

    /** Etiqueta legible del tipo de cuenta. */
    public function getClaseCuentaNombre(): string
    {
        return self::clasesCuenta()[$this->clase_cuenta_id] ?? (string) $this->clase_cuenta_id;
    }

    /** Etiqueta legible del ámbito (Personal o Grupo: nombre). */
    public function getAmbitoNombre(): string
    {
        if ($this->esPersonal()) {
            return 'Personal';
        }
        return $this->grupo ? 'Grupo: ' . $this->grupo->nombre : 'Grupo #' . $this->grupo_id;
    }

    /** Código ISO de divisa de la cuenta (divisa del grupo o EUR en cuentas personales). */
    public function getDivisa(): string
    {
        if (!$this->esPersonal() && $this->grupo && !empty($this->grupo->divisa)) {
            return (string) $this->grupo->divisa;
        }
        return 'EUR';
    }

    /**
     * Comprueba si el usuario puede consultar esta cuenta:
     *  - Personal: solo su usuario_id propietario con cuenta operativa.
     *  - Grupo: cualquier miembro activo (L, C o G) validado por GrupoMiembro.
     */
    public function puedeVer(?int $usuarioId = null): bool
    {
        $uid = self::resolverUsuarioId($usuarioId);
        if ($uid === null) {
            return false;
        }
        if ($this->esPersonal()) {
            return (int) $this->usuario_id === $uid && GrupoMiembro::cuentaOperativa($uid);
        }
        return GrupoMiembro::puedeVer($this->grupo_id, $uid);
    }

    /**
     * Comprueba si el usuario puede editar o activar/desactivar esta cuenta:
     *  - Personal: solo su usuario_id propietario con cuenta operativa.
     *  - Grupo: solo miembros activos con permiso de gestor (G).
     */
    public function puedeGestionar(?int $usuarioId = null): bool
    {
        $uid = self::resolverUsuarioId($usuarioId);
        if ($uid === null) {
            return false;
        }
        if ($this->esPersonal()) {
            return (int) $this->usuario_id === $uid && GrupoMiembro::cuentaOperativa($uid);
        }
        return GrupoMiembro::puedeGestionar($this->grupo_id, $uid);
    }

    /**
     * Calcula el saldo actual de la cuenta mediante el motor común ResumenFinanciero::saldoCuenta().
     *
     * @param int|null $usuarioId Usuario autenticado que consulta (null = sesión actual).
     * @param string|null $hasta Fecha límite Y-m-d (null = hoy).
     * @return float
     */
    public function calcularSaldoActual(?int $usuarioId = null, ?string $hasta = null): float
    {
        $uid = self::resolverUsuarioId($usuarioId);
        return ResumenFinanciero::saldoCuenta($uid, (int) $this->id, $hasta);
    }

    /** Resuelve el ID de usuario recibido o el de la sesión activa. */
    protected static function resolverUsuarioId(?int $usuarioId = null): ?int
    {
        if ($usuarioId !== null) {
            return $usuarioId;
        }
        if (Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            return (int) Yii::$app->user->id;
        }
        return null;
    }

    /* ======================================================================
     * RELACIONES
     * ====================================================================== */

    /**
     * Gets query for [[CreaUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Gets query for [[Grupo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Gets query for [[Metas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMetas()
    {
        return $this->hasMany(Meta::class, ['cuenta_id' => 'id']);
    }

    /**
     * Gets query for [[ModiUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Gets query for [[Transacciones]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['cuenta_id' => 'id']);
    }

    /**
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Gets query for [[Vencimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['cuenta_id' => 'id']);
    }
}
