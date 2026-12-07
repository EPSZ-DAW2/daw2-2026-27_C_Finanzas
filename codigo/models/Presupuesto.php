<?php

namespace app\models;

use Yii;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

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
            [['importe_limite'], 'number', 'min' => 0.01],
            [['clase_periodo_id'], 'in', 'range' => array_keys(self::getClasesPeriodo())],
            [['porcentaje_aviso'], 'integer', 'min' => 1, 'max' => 100],
            [['fecha_inicio', 'fecha_fin'], 'date', 'format' => 'php:Y-m-d'],
            [['fecha_fin'], 'compare', 'compareAttribute' => 'fecha_inicio', 'operator' => '>=', 'type' => 'date',
                'message' => 'La fecha de fin no puede ser anterior a la fecha de inicio.'],
            [['activo'], 'boolean'],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categoria::class, 'targetAttribute' => ['categoria_id' => 'id']],
        ];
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
}
