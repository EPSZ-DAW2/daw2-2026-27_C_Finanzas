<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "metas" (metas u objetivos de ahorro personales y compartidos).
 *
 * @property int $id Identificador único de la meta de ahorro.
 * @property int $usuario_id Usuario dueño de la meta.
 * @property int|null $grupo_id Grupo de la meta compartida, o NULL si es personal.
 * @property int|null $cuenta_id Cuenta de ahorro asociada donde se guarda el dinero, o NULL.
 * @property string $nombre Nombre de la meta (ej: "Viaje a Europa").
 * @property string|null $descripcion Descripción detallada de la meta, o NULL.
 * @property float $importe_objetivo Cantidad objetivo a ahorrar.
 * @property string|null $fecha_limite Fecha límite para conseguir la meta, o NULL.
 * @property string $clase_estado_id Código de estado: P=En progreso, C=Completada, X=Cancelada, V=Vencida.
 * @property int|null $crea_usuario_id Usuario que creó el registro, o NULL.
 * @property string|null $crea_fecha Fecha y hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que modificó el registro por última vez, o NULL.
 * @property string|null $modi_fecha Fecha y hora de la última modificación, o NULL.
 *
 * @property-read string $claseEstadoNombre Descripción legible del estado actual de la meta.
 * @property-read float $importeAhorrado Suma total de las aportaciones registradas en la meta.
 * @property-read float $porcentajeProgreso Porcentaje de avance respecto al importe objetivo.
 *
 * @property Usuario $usuario Relación con el usuario dueño de la meta.
 * @property Grupo $grupo Relación con el grupo compartido asociado.
 * @property Cuenta $cuenta Relación con la cuenta de ahorro vinculada.
 * @property Usuario $creaUsuario Relación con el usuario creador del registro.
 * @property Usuario $modiUsuario Relación con el usuario que realizó la última modificación.
 * @property MetaAportacion[] $metasAportaciones Aportaciones y retiradas asociadas a la meta.
 * @property UsuarioAviso[] $usuariosAvisos Avisos generados relacionados con esta meta.
 */
class Meta extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de estados posibles de una meta de ahorro.
     */
    const ESTADO_EN_PROGRESO = 'P';
    const ESTADO_COMPLETADA = 'C';
    const ESTADO_CANCELADA = 'X';
    const ESTADO_VENCIDA = 'V';

    /**
     * Devuelve el listado fijo de estados de una meta con su etiqueta legible
     * para desplegables, filtros y vistas de detalle.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesEstado()
    {
        return [
            self::ESTADO_EN_PROGRESO => 'En progreso',
            self::ESTADO_COMPLETADA => 'Completada',
            self::ESTADO_CANCELADA => 'Cancelada',
            self::ESTADO_VENCIDA => 'Vencida',
        ];
    }

    /**
     * Devuelve el nombre legible del estado actual de la meta.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo del estado de la meta.
     */
    public function getClaseEstadoNombre()
    {
        $estados = self::getClasesEstado();
        return $estados[$this->clase_estado_id] ?? $this->clase_estado_id;
    }

    /**
     * Calcula el importe total ahorrado sumando todas las aportaciones y retiradas
     * registradas en la tabla relacionada "metas_aportaciones".
     *
     * @return float Importe acumulado en la meta.
     */
    public function getImporteAhorrado()
    {
        return (float) ($this->getMetasAportaciones()->sum('importe') ?? 0);
    }

    /**
     * Calcula el porcentaje de progreso alcanzado respecto al importe objetivo.
     *
     * @return float Porcentaje redondeado a dos decimales (0.0 si el objetivo no es positivo).
     */
    public function getPorcentajeProgreso()
    {
        $objetivo = (float) $this->importe_objetivo;
        if ($objetivo <= 0) {
            return 0.0;
        }

        return round(($this->getImporteAhorrado() / $objetivo) * 100, 2);
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'metas';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['grupo_id', 'cuenta_id', 'descripcion', 'fecha_limite', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha'], 'default', 'value' => null],
            [['clase_estado_id'], 'default', 'value' => self::ESTADO_EN_PROGRESO],
            [['usuario_id', 'nombre', 'importe_objetivo'], 'required'],
            [['usuario_id', 'grupo_id', 'cuenta_id', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],
            [['descripcion'], 'string'],
            [['importe_objetivo'], 'number', 'min' => 0.01, 'max' => 9999999999.99],
            [['fecha_limite'], 'date', 'format' => 'php:Y-m-d'],
            [['crea_fecha', 'modi_fecha'], 'safe'],
            [['nombre'], 'string', 'max' => 100],
            [['clase_estado_id'], 'string', 'max' => 1],
            [['clase_estado_id'], 'in', 'range' => [
                self::ESTADO_EN_PROGRESO,
                self::ESTADO_COMPLETADA,
                self::ESTADO_CANCELADA,
                self::ESTADO_VENCIDA,
            ]],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['cuenta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Cuenta::class, 'targetAttribute' => ['cuenta_id' => 'id']],
            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],
            [['modi_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['modi_usuario_id' => 'id']],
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
            'usuario_id' => 'Usuario',
            'grupo_id' => 'Grupo',
            'cuenta_id' => 'Cuenta de ahorro',
            'nombre' => 'Nombre de la meta',
            'descripcion' => 'Descripción',
            'importe_objetivo' => 'Importe objetivo',
            'fecha_limite' => 'Fecha límite',
            'clase_estado_id' => 'Estado',
            'crea_usuario_id' => 'Creado por',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] dueño de la meta.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Grupo]] al que pertenece la meta compartida.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Cuenta]] vinculada a la meta de ahorro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuenta()
    {
        return $this->hasOne(Cuenta::class, ['id' => 'cuenta_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] que creó el registro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] que modificó por última vez el registro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Consulta relacional hacia las [[MetaAportacion]] asociadas a esta meta.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMetasAportaciones()
    {
        return $this->hasMany(MetaAportacion::class, ['meta_id' => 'id']);
    }

    /**
     * Consulta relacional hacia los [[UsuarioAviso]] vinculados a esta meta.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuariosAvisos()
    {
        return $this->hasMany(UsuarioAviso::class, ['meta_id' => 'id']);
    }

    /**
     * Devuelve el importe que falta por ahorrar para alcanzar el objetivo (nunca negativo).
     *
     * @return float
     */
    public function getImporteRestante()
    {
        return max(0.0, round((float) $this->importe_objetivo - $this->getImporteAhorrado(), 2));
    }

    /**
     * Devuelve el porcentaje acotado entre 0 y 100 para pintar barras de progreso.
     *
     * @return float
     */
    public function getPorcentajeBarra()
    {
        return min(100.0, max(0.0, $this->getPorcentajeProgreso()));
    }

    /**
     * Devuelve el texto descriptivo del ámbito de la meta (Personal o Grupo).
     *
     * @return string
     */
    public function getAmbitoNombre()
    {
        if ($this->grupo_id === null) {
            return 'Personal';
        }
        return $this->grupo ? 'Grupo: ' . $this->grupo->nombre : 'Grupo #' . (int) $this->grupo_id;
    }

    /**
     * Código ISO de divisa asociado a la meta (divisa del grupo o EUR en metas personales).
     *
     * @return string
     */
    public function getDivisa()
    {
        if ($this->grupo_id !== null && $this->grupo && !empty($this->grupo->divisa)) {
            return (string) $this->grupo->divisa;
        }
        return 'EUR';
    }

    /**
     * Devuelve la clase CSS de Bootstrap 5 acorde al estado actual de la meta.
     *
     * @return string
     */
    public function getClaseEstadoBadge()
    {
        $mapa = [
            self::ESTADO_EN_PROGRESO => 'bg-primary',
            self::ESTADO_COMPLETADA => 'bg-success',
            self::ESTADO_CANCELADA => 'bg-secondary',
            self::ESTADO_VENCIDA => 'bg-danger',
        ];
        return $mapa[$this->clase_estado_id] ?? 'bg-secondary';
    }

    /**
     * Indica si el usuario autenticado puede consultar la meta y su historial.
     *
     * @param int $usuarioId Identificador del usuario.
     * @return bool
     */
    public function puedeVer($usuarioId)
    {
        $uid = (int) $usuarioId;
        if ($this->grupo_id === null) {
            return C4Acceso::permite($this, $uid) && GrupoMiembro::cuentaOperativa($uid);
        }
        return C4Acceso::permite($this, $uid, [
            GrupoMiembro::PERMISO_LECTURA,
            GrupoMiembro::PERMISO_COLABORADOR,
            GrupoMiembro::PERMISO_GESTOR,
        ]);
    }

    /**
     * Indica si el usuario autenticado puede registrar aportaciones o retiradas en la meta.
     *
     * @param int $usuarioId Identificador del usuario.
     * @return bool
     */
    public function puedeAportar($usuarioId)
    {
        $uid = (int) $usuarioId;
        if ($this->grupo_id === null) {
            return C4Acceso::permite($this, $uid) && GrupoMiembro::cuentaOperativa($uid);
        }
        return C4Acceso::permite($this, $uid, [
            GrupoMiembro::PERMISO_COLABORADOR,
            GrupoMiembro::PERMISO_GESTOR,
        ]);
    }

    /**
     * Indica si el usuario autenticado puede editar o eliminar la meta.
     *
     * @param int $usuarioId Identificador del usuario.
     * @return bool
     */
    public function puedeGestionar($usuarioId)
    {
        $uid = (int) $usuarioId;
        if ($this->grupo_id === null) {
            return C4Acceso::permite($this, $uid) && GrupoMiembro::cuentaOperativa($uid);
        }
        return C4Acceso::permite($this, $uid, [GrupoMiembro::PERMISO_GESTOR]);
    }

    /**
     * Revisa las metas en progreso del ámbito del usuario cuya fecha límite ya ha pasado
     * y las actualiza a Vencida (V), o a Completada (C) si ya alcanzaron su objetivo.
     *
     * @param int $usuarioId Identificador del usuario conectado.
     * @return int Número de metas actualizadas.
     */
    public static function sincronizarVencidas($usuarioId)
    {
        $uid = (int) $usuarioId;
        $hoy = date('Y-m-d');
        $metas = static::find()
            ->where(C4Acceso::ambito($uid))
            ->andWhere(['clase_estado_id' => self::ESTADO_EN_PROGRESO])
            ->andWhere(['not', ['fecha_limite' => null]])
            ->andWhere(['<', 'fecha_limite', $hoy])
            ->all();

        $actualizadas = 0;
        foreach ($metas as $meta) {
            $saldo = $meta->getImporteAhorrado();
            $nuevoEstado = ((float) $meta->importe_objetivo > 0 && $saldo >= (float) $meta->importe_objetivo)
                ? self::ESTADO_COMPLETADA
                : self::ESTADO_VENCIDA;

            $filas = static::updateAll(
                ['clase_estado_id' => $nuevoEstado],
                ['id' => (int) $meta->id, 'clase_estado_id' => self::ESTADO_EN_PROGRESO]
            );
            $actualizadas += (int) $filas;
        }

        return $actualizadas;
    }
}
