<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "vencimientos" (pagos próximos y recurrentes con fecha límite).
 *
 * @property int $id Identificador único del vencimiento.
 * @property int $usuario_id Usuario dueño del vencimiento.
 * @property int|null $grupo_id Grupo del pago compartido, o NULL si es personal.
 * @property int|null $categoria_id Categoría prevista del gasto al pagarlo, o NULL.
 * @property int|null $cuenta_id Cuenta prevista desde la que se pagará, o NULL.
 * @property string $concepto Concepto corto del pago (ej: "Factura de la luz").
 * @property float|null $importe Importe previsto del pago, o NULL si es variable.
 * @property string $fecha_vencimiento Fecha límite de pago.
 * @property string $clase_periodicidad_id Código de periodicidad: U=Único, M=Mensual, T=Trimestral, A=Anual.
 * @property int $dias_aviso Días de antelación con los que se genera el aviso.
 * @property int $pagado Indicador de pago realizado: 0=No (pendiente), 1=Sí.
 * @property string|null $fecha_pago Fecha en que se realizó el pago, o NULL si sigue pendiente.
 * @property int|null $transaccion_id Transacción de gasto generada al pagarlo, o NULL si aún no se registró.
 * @property int|null $crea_usuario_id Usuario que creó el registro, o NULL.
 * @property string|null $crea_fecha Fecha y hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que modificó el registro por última vez, o NULL.
 * @property string|null $modi_fecha Fecha y hora de la última modificación, o NULL.
 *
 * @property-read string $clasePeriodicidadNombre Descripción legible de la periodicidad configurada.
 *
 * @property Usuario $usuario Relación con el usuario dueño del vencimiento.
 * @property Grupo $grupo Relación con el grupo compartido asociado.
 * @property Categoria $categoria Relación con la categoría prevista para el gasto.
 * @property Cuenta $cuenta Relación con la cuenta prevista de pago.
 * @property Transaccion $transaccion Relación con la transacción asociada tras el pago.
 * @property Usuario $creaUsuario Relación con el usuario creador del registro.
 * @property Usuario $modiUsuario Relación con el usuario que realizó la última modificación.
 * @property UsuarioAviso[] $usuariosAvisos Avisos generados asociados a este vencimiento.
 */
class Vencimiento extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de periodicidades posibles de un vencimiento.
     */
    const PERIODICIDAD_UNICO = 'U';
    const PERIODICIDAD_MENSUAL = 'M';
    const PERIODICIDAD_TRIMESTRAL = 'T';
    const PERIODICIDAD_ANUAL = 'A';

    /**
     * Devuelve el listado fijo de periodicidades de vencimiento con su etiqueta legible
     * para desplegables, filtros y vistas.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesPeriodicidad()
    {
        return [
            self::PERIODICIDAD_UNICO => 'Único',
            self::PERIODICIDAD_MENSUAL => 'Mensual',
            self::PERIODICIDAD_TRIMESTRAL => 'Trimestral',
            self::PERIODICIDAD_ANUAL => 'Anual',
        ];
    }

    /**
     * Devuelve el nombre legible de la periodicidad actual del vencimiento.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo de la periodicidad.
     */
    public function getClasePeriodicidadNombre()
    {
        $periodicidades = self::getClasesPeriodicidad();
        return $periodicidades[$this->clase_periodicidad_id] ?? $this->clase_periodicidad_id;
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'vencimientos';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['grupo_id', 'categoria_id', 'cuenta_id', 'importe', 'fecha_pago', 'transaccion_id', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha'], 'default', 'value' => null],
            [['clase_periodicidad_id'], 'default', 'value' => self::PERIODICIDAD_UNICO],
            [['dias_aviso'], 'default', 'value' => 3],
            [['pagado'], 'default', 'value' => 0],
            [['usuario_id', 'concepto', 'fecha_vencimiento'], 'required'],
            [['usuario_id', 'grupo_id', 'categoria_id', 'cuenta_id', 'transaccion_id', 'crea_usuario_id', 'modi_usuario_id', 'pagado'], 'integer'],
            [['dias_aviso'], 'integer', 'min' => 0, 'max' => 255],
            [['pagado'], 'in', 'range' => [0, 1]],
            [['importe'], 'number', 'min' => 0.01],
            [['fecha_vencimiento', 'fecha_pago'], 'date', 'format' => 'php:Y-m-d'],
            [['crea_fecha', 'modi_fecha'], 'safe'],
            [['concepto'], 'string', 'max' => 100],
            [['clase_periodicidad_id'], 'string', 'max' => 1],
            [['clase_periodicidad_id'], 'in', 'range' => [
                self::PERIODICIDAD_UNICO,
                self::PERIODICIDAD_MENSUAL,
                self::PERIODICIDAD_TRIMESTRAL,
                self::PERIODICIDAD_ANUAL,
            ]],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categoria::class, 'targetAttribute' => ['categoria_id' => 'id']],
            [['cuenta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Cuenta::class, 'targetAttribute' => ['cuenta_id' => 'id']],
            [['transaccion_id'], 'exist', 'skipOnError' => true, 'targetClass' => Transaccion::class, 'targetAttribute' => ['transaccion_id' => 'id']],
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
            'categoria_id' => 'Categoría',
            'cuenta_id' => 'Cuenta',
            'concepto' => 'Concepto',
            'importe' => 'Importe previsto',
            'fecha_vencimiento' => 'Fecha de vencimiento',
            'clase_periodicidad_id' => 'Periodicidad',
            'dias_aviso' => 'Días de aviso previo',
            'pagado' => 'Pagado',
            'fecha_pago' => 'Fecha de pago',
            'transaccion_id' => 'Transacción asociada',
            'crea_usuario_id' => 'Creado por',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] dueño del vencimiento.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Grupo]] al que pertenece el vencimiento compartido.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Categoria]] asociada al gasto del vencimiento.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategoria()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Cuenta]] desde la que se prevé realizar el pago.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuenta()
    {
        return $this->hasOne(Cuenta::class, ['id' => 'cuenta_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Transaccion]] registrada al abonar el vencimiento.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccion()
    {
        return $this->hasOne(Transaccion::class, ['id' => 'transaccion_id']);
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
     * Consulta relacional hacia los [[UsuarioAviso]] generados para este vencimiento.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuariosAvisos()
    {
        return $this->hasMany(UsuarioAviso::class, ['vencimiento_id' => 'id']);
    }
}
