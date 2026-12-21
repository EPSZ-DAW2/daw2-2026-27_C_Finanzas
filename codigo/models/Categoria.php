<?php

namespace app\models;

use Yii;

/**
 * Modelo de la tabla "categorias".
 * Categorías de ingresos y gastos en forma de árbol (padre -> hijas).
 *
 * @property int $id
 * @property string $nombre Nombre de la categoría.
 * @property string|null $descripcion Texto adicional que describe la categoría o NULL.
 * @property string $clase_movimiento_id Código de clase de movimiento: I=Ingreso, G=Gasto.
 * @property int|null $categoria_id Categoría padre (ej: Supermercado -> Alimentación) o NULL si es raíz.
 * @property string|null $color Color para las gráficas en formato #RRGGBB o NULL.
 * @property string|null $icono Nombre del icono disponible en la aplicación o NULL.
 * @property int $activa Indicador de categoría activa: 0=No (oculta), 1=Si.
 * @property int $revisada Indicador de categoría aceptada por los administradores: 0=No, 1=Si.
 *
 * @property Categoria $padre
 * @property Categoria[] $hijas
 * @property Presupuesto[] $presupuestos
 * @property Transaccion[] $transacciones
 * @property Vencimiento[] $vencimientos
 */
class Categoria extends \yii\db\ActiveRecord
{
    /** Códigos de clase de movimiento. */
    const CLASE_INGRESO = 'I';
    const CLASE_GASTO = 'G';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'categorias';
    }

    /**
     * Lista de clases de movimiento para desplegables y filtros.
     * @return array
     */
    public static function getClasesMovimiento()
    {
        return [
            self::CLASE_INGRESO => 'Ingreso',
            self::CLASE_GASTO => 'Gasto',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion', 'categoria_id', 'color', 'icono'], 'default', 'value' => null],
            [['clase_movimiento_id'], 'default', 'value' => self::CLASE_GASTO],
            [['activa', 'revisada'], 'default', 'value' => 1],
            [['nombre', 'clase_movimiento_id'], 'required'],
            [['descripcion'], 'string'],
            [['categoria_id'], 'integer'],
            [['activa', 'revisada'], 'boolean'],
            [['nombre'], 'string', 'max' => 50],
            [['clase_movimiento_id'], 'in', 'range' => array_keys(self::getClasesMovimiento())],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/', 'message' => 'El color debe tener el formato #RRGGBB.'],
            [['icono'], 'string', 'max' => 25],
            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categoria::class, 'targetAttribute' => ['categoria_id' => 'id']],
            [['categoria_id'], 'compare', 'compareAttribute' => 'id', 'operator' => '!=', 'type' => 'number',
                'message' => 'Una categoría no puede ser su propia categoría padre.'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nombre' => 'Nombre',
            'descripcion' => 'Descripción',
            'clase_movimiento_id' => 'Tipo de movimiento',
            'categoria_id' => 'Categoría padre',
            'color' => 'Color',
            'icono' => 'Icono',
            'activa' => 'Activa',
            'revisada' => 'Revisada',
        ];
    }

    /**
     * Categoría padre (NULL si es una categoría principal).
     * @return \yii\db\ActiveQuery
     */
    public function getPadre()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Subcategorías (hijas) de esta categoría.
     * @return \yii\db\ActiveQuery
     */
    public function getHijas()
    {
        return $this->hasMany(Categoria::class, ['categoria_id' => 'id']);
    }

    /**
     * Presupuestos que usan esta categoría.
     * @return \yii\db\ActiveQuery
     */
    public function getPresupuestos()
    {
        return $this->hasMany(Presupuesto::class, ['categoria_id' => 'id']);
    }

    /**
     * Transacciones de esta categoría.
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['categoria_id' => 'id']);
    }

    /**
     * Vencimientos de esta categoría.
     * @return \yii\db\ActiveQuery
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['categoria_id' => 'id']);
    }
}
