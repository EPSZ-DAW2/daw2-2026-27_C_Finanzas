<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "cuentas".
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
 * @property Usuario $creaUsuario
 * @property Grupo $grupo
 * @property Meta[] $metas
 * @property Usuario $modiUsuario
 * @property Transaccion[] $transacciones
 * @property Usuario $usuario
 * @property Vencimiento[] $vencimientos
 */
class Cuenta extends \yii\db\ActiveRecord
{

    /**
     * Lista fija de clases de cuenta (código => texto), para desplegables y vistas.
     */
    public static function clasesCuenta()
    {
        return [
            'E' => 'Efectivo',
            'B' => 'Banco',
            'T' => 'Tarjeta',
            'A' => 'Ahorro',
            'O' => 'Otra',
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
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['grupo_id', 'descripcion', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha'], 'default', 'value' => null],
            [['clase_cuenta_id'], 'default', 'value' => 'B'],
            [['saldo_inicial'], 'default', 'value' => 0.00],
            [['activa'], 'default', 'value' => 1],
            [['usuario_id', 'nombre'], 'required'],
            [['usuario_id', 'grupo_id', 'activa', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],
            [['saldo_inicial'], 'number'],
            [['descripcion'], 'string'],
            [['crea_fecha', 'modi_fecha'], 'safe'],
            [['nombre'], 'string', 'max' => 100],
            [['clase_cuenta_id'], 'string', 'max' => 1],
            [['clase_cuenta_id'], 'in', 'range' => array_keys(self::clasesCuenta())],
            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['modi_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['modi_usuario_id' => 'id']],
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
            'usuario_id' => 'Usuario',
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