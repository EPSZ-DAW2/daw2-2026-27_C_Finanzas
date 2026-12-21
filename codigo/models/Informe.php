<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "informes" (resúmenes periódicos de rendimiento financiero).
 *
 * @property int $id Identificador único del informe.
 * @property int $usuario_id Usuario dueño del informe.
 * @property int|null $grupo_id Grupo del informe compartido, o NULL si es personal.
 * @property string $clase_periodo_id Código de periodo: M=Mensual, T=Trimestral, A=Anual, P=Personalizado.
 * @property string $fecha_desde Primer día del periodo analizado.
 * @property string $fecha_hasta Último día del periodo analizado.
 * @property float $total_ingresos Suma de ingresos del periodo en el momento de generar el informe.
 * @property float $total_gastos Suma de gastos del periodo en el momento de generar el informe.
 * @property float $balance_neto Diferencia entre ingresos y gastos en el momento del cierre.
 * @property string|null $fichero Nombre del fichero exportado (PDF o CSV) en carpeta custodiada, o NULL.
 * @property string $fecha_generacion Fecha y hora de generación del informe.
 *
 * @property-read string $clasePeriodoNombre Descripción legible del periodo del informe.
 *
 * @property Usuario $usuario Relación con el usuario dueño del informe.
 * @property Grupo $grupo Relación con el grupo compartido asociado.
 */
class Informe extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de periodos disponibles para generar informes.
     */
    const PERIODO_MENSUAL = 'M';
    const PERIODO_TRIMESTRAL = 'T';
    const PERIODO_ANUAL = 'A';
    const PERIODO_PERSONALIZADO = 'P';

    /**
     * Devuelve el listado fijo de tipos de periodo con su etiqueta legible
     * para desplegables, filtros y vistas.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesPeriodo()
    {
        return [
            self::PERIODO_MENSUAL => 'Mensual',
            self::PERIODO_TRIMESTRAL => 'Trimestral',
            self::PERIODO_ANUAL => 'Anual',
            self::PERIODO_PERSONALIZADO => 'Personalizado',
        ];
    }

    /**
     * Devuelve el nombre legible del tipo de periodo asignado al informe actual.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo del periodo del informe.
     */
    public function getClasePeriodoNombre()
    {
        $periodos = self::getClasesPeriodo();
        return $periodos[$this->clase_periodo_id] ?? $this->clase_periodo_id;
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'informes';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['grupo_id', 'fichero'], 'default', 'value' => null],
            [['clase_periodo_id'], 'default', 'value' => self::PERIODO_MENSUAL],
            [['total_ingresos', 'total_gastos', 'balance_neto'], 'default', 'value' => 0.00],
            [['usuario_id', 'fecha_desde', 'fecha_hasta'], 'required'],
            [['usuario_id', 'grupo_id'], 'integer'],
            [['fecha_desde', 'fecha_hasta'], 'date', 'format' => 'php:Y-m-d'],
            [['fecha_hasta'], 'compare', 'compareAttribute' => 'fecha_desde', 'operator' => '>=', 'message' => 'La fecha final debe ser igual o posterior a la fecha inicial.'],
            [['fecha_generacion'], 'safe'],
            [['total_ingresos', 'total_gastos', 'balance_neto'], 'number'],
            [['clase_periodo_id'], 'string', 'max' => 1],
            [['fichero'], 'string', 'max' => 255],
            [['clase_periodo_id'], 'in', 'range' => [
                self::PERIODO_MENSUAL,
                self::PERIODO_TRIMESTRAL,
                self::PERIODO_ANUAL,
                self::PERIODO_PERSONALIZADO,
            ]],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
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
            'clase_periodo_id' => 'Periodo',
            'fecha_desde' => 'Fecha desde',
            'fecha_hasta' => 'Fecha hasta',
            'total_ingresos' => 'Total ingresos',
            'total_gastos' => 'Total gastos',
            'balance_neto' => 'Balance neto',
            'fichero' => 'Fichero exportado',
            'fecha_generacion' => 'Fecha de generación',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] dueño del informe.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Grupo]] al que pertenece el informe compartido.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }
}
