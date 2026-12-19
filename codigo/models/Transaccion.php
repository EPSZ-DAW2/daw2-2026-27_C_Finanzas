<?php

namespace app\models;

/**
 * Modelo correspondiente a la tabla "transacciones".
 *
 * @property int $id
 * @property int $usuario_id Usuario que registra el movimiento.
 * @property int|null $grupo_id Grupo del movimiento o NULL si es personal.
 * @property int $cuenta_id Cuenta asociada al movimiento.
 * @property int $categoria_id Categoría del movimiento.
 * @property string $clase_movimiento_id I=Ingreso, G=Gasto.
 * @property float $importe Importe siempre positivo.
 * @property string $fecha Fecha del movimiento.
 * @property string $descripcion Concepto corto del movimiento.
 * @property string|null $notas Notas adicionales.
 * @property int|null $crea_usuario_id Usuario que creó el registro.
 * @property string|null $crea_fecha Fecha de creación.
 * @property int|null $modi_usuario_id Usuario que modificó el registro.
 * @property string|null $modi_fecha Fecha de modificación.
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
            [['grupo_id', 'notas', 'crea_usuario_id',
                'modi_usuario_id', 'modi_fecha'],
                'default', 'value' => null],

            [['usuario_id', 'cuenta_id', 'categoria_id',
                'clase_movimiento_id', 'importe', 'fecha',
                'descripcion'], 'required'],

            [['usuario_id', 'grupo_id', 'cuenta_id',
                'categoria_id', 'crea_usuario_id',
                'modi_usuario_id'], 'integer', 'min' => 1],

            [['importe'], 'number',
                'min' => 0.01,
                'max' => 9999999999.99],

            [['importe'], 'match',
    'pattern' => '/^[0-9]{1,10}(\.[0-9]{1,2})?$/',
    'message' => 'El importe debe tener como máximo dos decimales.'],

            [['fecha'], 'date',
                'format' => 'php:Y-m-d',
                'message' => 'Introduce una fecha válida.'],

            [['crea_fecha', 'modi_fecha'], 'safe'],

            [['descripcion'], 'trim'],

            [['descripcion'], 'required'],

            [['notas'], 'string'],

            [['descripcion'], 'string', 'max' => 150],

            [['clase_movimiento_id'], 'string', 'max' => 1],

            [['clase_movimiento_id'], 'in',
                'range' => array_keys(Categoria::getClasesMovimiento())],

            [['categoria_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Categoria::class,
                'targetAttribute' => ['categoria_id' => 'id']],

            [['cuenta_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Cuenta::class,
                'targetAttribute' => ['cuenta_id' => 'id']],

            [['grupo_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Grupo::class,
                'targetAttribute' => ['grupo_id' => 'id']],

            [['usuario_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Usuario::class,
                'targetAttribute' => ['usuario_id' => 'id']],

            [['crea_usuario_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Usuario::class,
                'targetAttribute' => ['crea_usuario_id' => 'id']],

            [['modi_usuario_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Usuario::class,
                'targetAttribute' => ['modi_usuario_id' => 'id']],

            // Validaciones adicionales del Sprint 1.
            [['cuenta_id'], 'validarCuenta'],

            [['categoria_id'], 'validarCategoria'],

            [['importe'], 'validarPagoVinculado', 'skipOnError' => false],
        ];
    }

    /**
     * Comprueba que la cuenta existe, está activa
     * y pertenece al ámbito de la transacción.
     */
    public function validarCuenta($attribute, $params)
    {
        if ($this->hasErrors('usuario_id')
            || $this->hasErrors('grupo_id')) {
            return;
        }

        $cuenta = Cuenta::findOne($this->cuenta_id);

        if ($cuenta === null) {
            $this->addError($attribute, 'La cuenta seleccionada no existe.');
            return;
        }

        if ((int) $cuenta->activa !== 1) {
            $this->addError($attribute, 'La cuenta seleccionada no está activa.');
            return;
        }

        // Movimiento personal.
        if ($this->grupo_id === null) {
            if ($cuenta->grupo_id !== null
                || (int) $cuenta->usuario_id !== (int) $this->usuario_id) {
                $this->addError(
                    $attribute,
                    'La cuenta debe ser personal y pertenecer al usuario del movimiento.'
                );
            }

            return;
        }

        // Movimiento compartido.
        if ($cuenta->grupo_id === null
            || (int) $cuenta->grupo_id !== (int) $this->grupo_id) {
            $this->addError(
                $attribute,
                'La cuenta debe pertenecer al grupo del movimiento.'
            );
        }
    }

    /**
     * Comprueba que la categoría está activa y que
     * corresponde al tipo de movimiento seleccionado.
     */
    public function validarCategoria($attribute, $params)
    {
        if ($this->hasErrors('clase_movimiento_id')) {
            return;
        }

        $categoria = Categoria::findOne($this->categoria_id);

        if ($categoria === null) {
            $this->addError($attribute, 'La categoría seleccionada no existe.');
            return;
        }

        if ((int) $categoria->activa !== 1
            && ($this->isNewRecord
                || (int) $this->categoria_id !== (int) $this->getOldAttribute('categoria_id'))) {
            $this->addError(
                $attribute,
                'La categoría seleccionada no está activa.'
            );
            return;
        }

        if ($categoria->clase_movimiento_id !== $this->clase_movimiento_id) {
            $this->addError(
                $attribute,
                'La categoría no corresponde al tipo de movimiento.'
            );
        }
    }

    /** Un pago ya enlazado a un vencimiento conserva sus datos financieros. */
    public function validarPagoVinculado($attribute, $params): void
    {
        if ($this->isNewRecord || !$this->getVencimientos()->exists()) {
            return;
        }
        foreach (['cuenta_id', 'categoria_id', 'fecha', 'clase_movimiento_id', 'importe'] as $campo) {
            if ($this->hasErrors($campo)) {
                continue;
            }
            $actual = $this->$campo;
            $anterior = $this->getOldAttribute($campo);
            $igual = $campo === 'importe'
                ? is_numeric($actual) && number_format((float) $actual, 2, '.', '') === number_format((float) $anterior, 2, '.', '')
                : (string) $actual === (string) $anterior;
            if (!$igual) {
                $this->addError($campo, 'No se puede cambiar este dato de un pago vinculado a un vencimiento.');
            }
        }
    }

    /**
     * Devuelve el nombre legible del tipo de movimiento.
     */
    public function getClaseMovimientoNombre()
    {
        $clases = Categoria::getClasesMovimiento();

        return $clases[$this->clase_movimiento_id]
            ?? $this->clase_movimiento_id;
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
     */
    public function getCategoria()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Obtiene el usuario que ha creado el registro.
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Obtiene la cuenta asociada.
     */
    public function getCuenta()
    {
        return $this->hasOne(Cuenta::class, ['id' => 'cuenta_id']);
    }

    /**
     * Obtiene las etiquetas asociadas.
     */
    public function getEtiquetas()
    {
        return $this->hasMany(Etiqueta::class, ['id' => 'etiqueta_id'])
            ->viaTable('transacciones_etiquetas', ['transaccion_id' => 'id']);
    }

    /**
     * Obtiene el grupo compartido.
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Obtiene el usuario que ha modificado el registro.
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Obtiene las asociaciones con etiquetas.
     */
    public function getTransaccionesEtiquetas()
    {
        return $this->hasMany(
            TransaccionEtiqueta::class,
            ['transaccion_id' => 'id']
        );
    }

    /**
     * Obtiene los recibos asociados.
     */
    public function getTransaccionesRecibos()
    {
        return $this->hasMany(
            TransaccionRecibo::class,
            ['transaccion_id' => 'id']
        );
    }

    /**
     * Obtiene el usuario asociado.
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

    /**
     * Obtiene los vencimientos asociados.
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['transaccion_id' => 'id']);
    }
}
