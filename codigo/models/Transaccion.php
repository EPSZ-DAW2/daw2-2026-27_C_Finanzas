<?php

namespace app\models;

use Yii;

/**
 * Modelo correspondiente a la tabla "transacciones".
 *
 * @property int $id
 * @property int $usuario_id Usuario que registra el movimiento.
 * @property int|null $grupo_id Grupo del movimiento compartido o NULL si es personal.
 * @property int $cuenta_id Cuenta de la que sale o a la que entra el dinero.
 * @property int $categoria_id Categoría del movimiento.
 * @property string $clase_movimiento_id Código de clase de movimiento: I=Ingreso, G=Gasto.
 * @property float $importe Importe siempre positivo; la clase de movimiento da el signo.
 * @property string $fecha Fecha del movimiento.
 * @property string $descripcion Concepto corto del movimiento.
 * @property string|null $notas Notas adicionales del usuario o NULL.
 * @property int|null $crea_usuario_id Usuario que ha creado el registro o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 *
 * @property Categoria $categoria
 * @property Usuario|null $creaUsuario
 * @property Cuenta $cuenta
 * @property Etiqueta[] $etiquetas
 * @property Grupo|null $grupo
 * @property Usuario|null $modiUsuario
 * @property TransaccionEtiqueta[] $transaccionesEtiquetas
 * @property TransaccionRecibo[] $transaccionesRecibos
 * @property Usuario $usuario
 * @property Vencimiento[] $vencimientos
 */
class Transaccion extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'transacciones';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['grupo_id', 'notas', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha'], 'default', 'value' => null],

            [['usuario_id', 'cuenta_id', 'categoria_id', 'clase_movimiento_id', 'importe', 'fecha', 'descripcion'], 'required'],

            [['usuario_id', 'grupo_id', 'cuenta_id', 'categoria_id', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],

            [['importe'], 'number', 'min' => 0.01],

            [['fecha', 'crea_fecha', 'modi_fecha'], 'safe'],

            [['notas'], 'string'],

            [['clase_movimiento_id'], 'string', 'max' => 1],

            [['clase_movimiento_id'], 'in', 'range' => ['I', 'G']],

            [['descripcion'], 'string', 'max' => 150],

            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categoria::class, 'targetAttribute' => ['categoria_id' => 'id']],

            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],

            [['cuenta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Cuenta::class, 'targetAttribute' => ['cuenta_id' => 'id']],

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
            'cuenta_id' => 'Cuenta',
            'categoria_id' => 'Categoría',
            'clase_movimiento_id' => 'Tipo de movimiento',
            'importe' => 'Importe',
            'fecha' => 'Fecha',
            'descripcion' => 'Descripción',
            'notas' => 'Notas',
            'crea_usuario_id' => 'Creado por',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
        ];
    }

    /**
     * Obtiene la categoría de la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategoria()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Obtiene el usuario que ha creado el registro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Obtiene la cuenta asociada a la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuenta()
    {
        return $this->hasOne(Cuenta::class, ['id' => 'cuenta_id']);
    }

    /**
     * Obtiene las etiquetas asociadas a la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEtiquetas()
    {
        return $this->hasMany(Etiqueta::class, ['id' => 'etiqueta_id'])
            ->viaTable('transacciones_etiquetas', ['transaccion_id' => 'id']);
    }

    /**
     * Obtiene el grupo compartido de la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Obtiene el usuario que ha modificado el registro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Obtiene las relaciones entre transacciones y etiquetas.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccionesEtiquetas()
    {
        return $this->hasMany(TransaccionEtiqueta::class, ['transaccion_id' => 'id']);
    }

    /**
     * Obtiene los recibos asociados a la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccionesRecibos()
    {
        return $this->hasMany(TransaccionRecibo::class, ['transaccion_id' => 'id']);
    }

    /**
     * Obtiene el usuario asociado a la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Obtiene los vencimientos asociados a la transacción.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['transaccion_id' => 'id']);
    }
}
