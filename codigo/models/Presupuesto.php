<?php

namespace app\models;

use Yii;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use yii\db\Query;

/**
 * Modelo de la tabla "presupuestos".
 * Límite de gasto por categoría y periodo. Lo gastado NO se guarda:
 * se calcula con SUM() de las transacciones de la categoría (y sus hijas).
 *
 * @property int $id
 * @property int $usuario_id Usuario dueño del presupuesto.
 * @property int|null $grupo_id Grupo del presupuesto compartido o NULL si es personal.
 * @property int $categoria_id Categoría a la que se aplica el límite (incluye sus subcategorías).
 * @property float $importe_limite Límite de gasto para cada periodo.
 * @property string $clase_periodo_id Código de periodo: S=Semanal, M=Mensual, A=Anual.
 * @property int $porcentaje_aviso Porcentaje del límite a partir del cual se genera un aviso (1 a 100).
 * @property string $fecha_inicio Fecha desde la que se aplica el presupuesto.
 * @property string|null $fecha_fin Fecha hasta la que se aplica o NULL si no tiene fin.
 * @property int $activo Indicador de presupuesto activo: 0=No, 1=Si.
 * @property int|null $crea_usuario_id Usuario que ha creado el registro o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 *
 * @property Categoria $categoria
 * @property Usuario $creaUsuario
 * @property Grupo $grupo
 * @property Usuario $modiUsuario
 * @property Usuario $usuario
 * @property UsuarioAviso[] $usuariosAvisos
 */
class Presupuesto extends \yii\db\ActiveRecord
{
    /** @var float[] caché de lo gastado por fecha de referencia (evita repetir el SUM) */
    private $_gastado = [];

    /** Códigos de periodo. */
    const PERIODO_SEMANAL = 'S';
    const PERIODO_MENSUAL = 'M';
    const PERIODO_ANUAL = 'A';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'presupuestos';
    }

    /**
     * Lista de periodos para desplegables y filtros.
     * @return array
     */
    public static function getClasesPeriodo()
    {
        return [
            self::PERIODO_SEMANAL => 'Semanal',
            self::PERIODO_MENSUAL => 'Mensual',
            self::PERIODO_ANUAL => 'Anual',
        ];
    }

    /**
     * Rellena automáticamente los campos de auditoría al crear y modificar.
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
            [['grupo_id', 'fecha_fin'], 'default', 'value' => null],
            [['clase_periodo_id'], 'default', 'value' => self::PERIODO_MENSUAL],
            [['porcentaje_aviso'], 'default', 'value' => 80],
            [['activo'], 'default', 'value' => 1],
            [['usuario_id', 'categoria_id', 'importe_limite', 'clase_periodo_id', 'fecha_inicio'], 'required'],
            [['usuario_id', 'grupo_id', 'categoria_id'], 'integer'],
            [['importe_limite'], 'number', 'min' => 0.01, 'max' => 9999999999.99],
            [['clase_periodo_id'], 'in', 'range' => array_keys(self::getClasesPeriodo())],
            [['porcentaje_aviso'], 'integer', 'min' => 1, 'max' => 100],
            [['fecha_inicio', 'fecha_fin'], 'date', 'format' => 'php:Y-m-d'],
            [['fecha_fin'], 'compare', 'compareAttribute' => 'fecha_inicio', 'operator' => '>=', 'type' => 'date',
                'message' => 'La fecha de fin no puede ser anterior a la fecha de inicio.'],
            [['activo'], 'boolean'],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categoria::class, 'targetAttribute' => ['categoria_id' => 'id']],
            [['categoria_id'], 'validarCategoriaGasto', 'skipOnError' => true],
        ];
    }

    /**
     * Al guardar se vacía la caché de lo gastado (pueden haber cambiado categoría o fechas).
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        $this->_gastado = [];
    }

    /**
     * La categoría de un presupuesto tiene que ser de GASTO y estar ACTIVA.
     * Excepción: si el admin desactiva la categoría de un presupuesto que ya existe,
     * se puede seguir editando (o borrando) siempre que el presupuesto quede desactivado.
     * @param string $attribute
     */
    public function validarCategoriaGasto($attribute)
    {
        $categoria = Categoria::findOne($this->$attribute);
        if ($categoria === null) {
            return;
        }
        if ($categoria->clase_movimiento_id !== Categoria::CLASE_GASTO) {
            $this->addError($attribute, 'La categoría de un presupuesto tiene que ser de gasto.');
        } elseif (!$categoria->activa) {
            $mismaCategoria = !$this->isNewRecord && !$this->isAttributeChanged($attribute, false);
            if (!$mismaCategoria) {
                $this->addError($attribute, 'La categoría está desactivada.');
            } elseif ($this->activo) {
                $this->addError('activo', 'No se puede activar el presupuesto porque su categoría está desactivada. Elige otra categoría.');
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'usuario_id' => 'Usuario',
            'grupo_id' => 'Grupo',
            'categoria_id' => 'Categoría',
            'importe_limite' => 'Límite de gasto',
            'clase_periodo_id' => 'Periodo',
            'porcentaje_aviso' => 'Aviso al (%)',
            'fecha_inicio' => 'Fecha de inicio',
            'fecha_fin' => 'Fecha de fin',
            'activo' => 'Activo',
            'crea_usuario_id' => 'Creado por',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
        ];
    }

    /**
     * Categoría a la que se aplica el presupuesto.
     * @return \yii\db\ActiveQuery
     */
    public function getCategoria()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Usuario dueño del presupuesto.
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Grupo del presupuesto compartido (NULL si es personal).
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Usuario que creó el registro.
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Usuario que modificó el registro por última vez.
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Avisos generados por este presupuesto (al acercarse al límite).
     * @return \yii\db\ActiveQuery
     */
    public function getUsuariosAvisos()
    {
        return $this->hasMany(UsuarioAviso::class, ['presupuesto_id' => 'id']);
    }

    // =====================================================================
    // Consumo del presupuesto (lo gastado NO se guarda: se calcula).
    // =====================================================================

    /**
     * Fechas [desde, hasta] del periodo (semana, mes o año) que contiene la fecha indicada,
     * recortado por fecha_inicio y fecha_fin del presupuesto.
     * Si la fecha está fuera de la vigencia, se usa el periodo más cercano:
     * el último si ya terminó y el primero si todavía no ha empezado
     * (así nunca sale un rango al revés, con "desde" mayor que "hasta").
     * @param string|null $fecha 'Y-m-d' (por defecto, hoy)
     * @return string[] ['Y-m-d', 'Y-m-d']
     */
    public function getRangoPeriodo($fecha = null)
    {
        $fecha = $fecha ?: date('Y-m-d');
        if ($this->fecha_fin && $fecha > $this->fecha_fin) {
            $fecha = $this->fecha_fin;
        } elseif ($this->fecha_inicio && $fecha < $this->fecha_inicio) {
            $fecha = $this->fecha_inicio;
        }
        $f = new \DateTimeImmutable($fecha);
        switch ($this->clase_periodo_id) {
            case self::PERIODO_SEMANAL:
                $desde = $f->modify('monday this week');
                $hasta = $desde->modify('+6 days');
                break;
            case self::PERIODO_ANUAL:
                $desde = $f->setDate((int)$f->format('Y'), 1, 1);
                $hasta = $f->setDate((int)$f->format('Y'), 12, 31);
                break;
            default: // mensual
                $desde = $f->modify('first day of this month');
                $hasta = $f->modify('last day of this month');
        }
        $desde = $desde->format('Y-m-d');
        $hasta = $hasta->format('Y-m-d');
        if ($this->fecha_inicio && $this->fecha_inicio > $desde) {
            $desde = $this->fecha_inicio;
        }
        if ($this->fecha_fin && $this->fecha_fin < $hasta) {
            $hasta = $this->fecha_fin;
        }
        return [$desde, $hasta];
    }

    /**
     * Ids de la categoría del presupuesto y de sus subcategorías.
     * @return int[]
     */
    public function getIdsCategorias()
    {
        $hijas = Categoria::find()->select('id')->where(['categoria_id' => $this->categoria_id])->column();
        return array_merge([(int)$this->categoria_id], array_map('intval', $hijas));
    }

    /**
     * Total gastado en el periodo actual: gastos (G) de la categoría y sus hijas.
     * Presupuesto personal: gastos personales del dueño. Presupuesto de grupo: gastos del grupo.
     * @param string|null $fecha fecha de referencia 'Y-m-d' (por defecto, hoy)
     * @return float
     */
    public function getGastado($fecha = null)
    {
        $clave = $fecha ?: date('Y-m-d');
        if (isset($this->_gastado[$clave])) {
            return $this->_gastado[$clave];
        }
        list($desde, $hasta) = $this->getRangoPeriodo($fecha);
        $query = (new Query())->from('transacciones')
            ->where(['clase_movimiento_id' => 'G', 'categoria_id' => $this->getIdsCategorias()])
            ->andWhere(['between', 'fecha', $desde, $hasta]);
        if ($this->grupo_id) {
            $query->andWhere(['grupo_id' => $this->grupo_id]);
        } else {
            $query->andWhere(['usuario_id' => $this->usuario_id, 'grupo_id' => null]);
        }
        return $this->_gastado[$clave] = (float)$query->sum('importe');
    }

    /**
     * Porcentaje consumido SIN redondear (para comparar con los umbrales).
     * @param string|null $fecha
     * @return float
     */
    public function getPorcentajeExacto($fecha = null)
    {
        if ((float)$this->importe_limite <= 0) {
            return 0.0;
        }
        return $this->getGastado($fecha) / (float)$this->importe_limite * 100;
    }

    /**
     * Porcentaje consumido redondeado, solo para MOSTRARLO (puede pasar de 100).
     * @param string|null $fecha
     * @return int
     */
    public function getPorcentajeConsumido($fecha = null)
    {
        return (int)floor($this->getPorcentajeExacto($fecha));
    }

    /**
     * Estado del consumo: 'ok', 'aviso' (llega al % de aviso) o 'superado' (100 % o más).
     * Compara con el porcentaje exacto: un 99,5 % es 'aviso', no 'superado'.
     * @param string|null $fecha
     * @return string
     */
    public function getEstadoConsumo($fecha = null)
    {
        $pct = $this->getPorcentajeExacto($fecha);
        if ($pct >= 100) {
            return 'superado';
        }
        return $pct >= (int)$this->porcentaje_aviso ? 'aviso' : 'ok';
    }

    /**
     * Si el presupuesto está activo y vigente en la fecha (por defecto, hoy).
     * Útil para las alertas: solo se avisa de presupuestos activos y vigentes.
     * @param string|null $fecha
     * @return bool
     */
    public function estaVigente($fecha = null)
    {
        $f = $fecha ?: date('Y-m-d');
        return (bool)$this->activo && $this->fecha_inicio <= $f && ($this->fecha_fin === null || $this->fecha_fin >= $f);
    }

    /**
     * Ids de los grupos en los que el usuario tiene una pertenencia válida.
     * Usa el método común de C1 (GrupoMiembro): miembro activo (A) y cuenta operativa.
     * Se mantiene este método para no cambiar las llamadas que ya existen.
     * @param int $usuarioId
     * @param bool $soloGestor true = solo los grupos donde tiene permiso de gestor (G)
     * @return int[]
     */
    public static function idsGruposDelUsuario($usuarioId, $soloGestor = false)
    {
        return GrupoMiembro::idsGruposDelUsuario(
            $usuarioId,
            $soloGestor ? GrupoMiembro::PERMISO_GESTOR : GrupoMiembro::PERMISO_LECTURA
        );
    }

    /**
     * Ver: el dueño de un presupuesto personal o un miembro del grupo (L, C o G).
     * Acceso global solo para sysadmin ($esSysadmin = true).
     * @param int $usuarioId
     * @param bool $esSysadmin
     * @return bool
     */
    public function puedeVer($usuarioId, $esSysadmin = false)
    {
        if ($esSysadmin) {
            return true;
        }
        if ($this->grupo_id === null) {
            return (int)$this->usuario_id === (int)$usuarioId;
        }
        return GrupoMiembro::puedeVer($this->grupo_id, $usuarioId);
    }

    /**
     * Editar o borrar: el dueño de un presupuesto personal o un gestor (G) del grupo.
     * Acceso global solo para sysadmin ($esSysadmin = true).
     * @param int $usuarioId
     * @param bool $esSysadmin
     * @return bool
     */
    public function puedeEditar($usuarioId, $esSysadmin = false)
    {
        if ($esSysadmin) {
            return true;
        }
        if ($this->grupo_id === null) {
            return (int)$this->usuario_id === (int)$usuarioId;
        }
        return GrupoMiembro::puedeGestionar($this->grupo_id, $usuarioId);
    }
}
