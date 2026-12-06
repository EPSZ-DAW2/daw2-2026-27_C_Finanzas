<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "categorias".
 *
 * @property int $id
 * @property string $nombre Nombre de la categoría.
 * @property string|null $descripcion Texto adicional que describe la categoría o NULL.
 * @property string $clase_movimiento_id Código de clase de movimiento: I=Ingreso, G=Gasto.
 * @property int|null $categoria_id Categoría padre para jerarquía (ej: Supermercado -> Alimentación) o NULL si es raíz.
 * @property string|null $color Color para las gráficas en formato #RRGGBB o NULL.
 * @property string|null $icono Nombre del icono disponible en la aplicación o NULL.
 * @property int $activa Indicador de categoría activa: 0=No (oculta), 1=Si.
 * @property int $revisada Indicador de categoría aceptada por los administradores: 0=No, 1=Si.
 *
 * @property Categoria $categoria
 * @property Categoria[] $categorias
 * @property Presupuestos[] $presupuestos
 * @property Transacciones[] $transacciones
 * @property Vencimientos[] $vencimientos
 */
class Categoria extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'categorias';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion', 'categoria_id', 'color', 'icono'], 'default', 'value' => null],
            [['clase_movimiento_id'], 'default', 'value' => 'G'],
            [['revisada'], 'default', 'value' => 1],
            [['nombre'], 'required'],
            [['descripcion'], 'string'],
            [['categoria_id', 'activa', 'revisada'], 'integer'],
            [['nombre'], 'string', 'max' => 50],
            [['clase_movimiento_id'], 'string', 'max' => 1],
            [['color'], 'string', 'max' => 7],
            [['icono'], 'string', 'max' => 25],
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
            'nombre' => 'Nombre',
            'descripcion' => 'Descripcion',
            'clase_movimiento_id' => 'Clase Movimiento ID',
            'categoria_id' => 'Categoria ID',
            'color' => 'Color',
            'icono' => 'Icono',
            'activa' => 'Activa',
            'revisada' => 'Revisada',
        ];
    }

    /**
     * Gets query for [[Categoria]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategoria()
    {
        return $this->hasOne(Categoria::class, ['id' => 'categoria_id']);
    }

    /**
     * Gets query for [[Categorias]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategorias()
    {
        return $this->hasMany(Categoria::class, ['categoria_id' => 'id']);
    }

    /**
     * Gets query for [[Presupuestos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPresupuestos()
    {
        return $this->hasMany(Presupuestos::class, ['categoria_id' => 'id']);
    }

    /**
     * Gets query for [[Transacciones]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transacciones::class, ['categoria_id' => 'id']);
    }

    /**
     * Gets query for [[Vencimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimientos::class, ['categoria_id' => 'id']);
    }

}
