<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "etiquetas".
 *
 * @property int $id
 * @property string $nombre Texto de la etiqueta (ej: viaje, regalo...).
 * @property string|null $color Color de etiqueta en formato #RRGGBB.
 * @property string|null $descripcion Texto adicional que describe la etiqueta o NULL.
 * @property int $revisada Indicador de etiqueta aceptada por los administradores: 0=No, 1=Si.
 *
 * @property TransaccionEtiqueta[] $transaccionesEtiquetas
 * @property Transaccion[] $transacciones
 */
class Etiqueta extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'etiquetas';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion'], 'default', 'value' => null],
            [['color'], 'default', 'value' => '#6c757d'],
            [['revisada'], 'default', 'value' => 0],
            [['nombre'], 'required'],
            [['descripcion'], 'string'],
            [['revisada'], 'integer'],
            [['nombre'], 'string', 'max' => 25],
            [['color'], 'string', 'max' => 7],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/', 'message' => 'El color debe tener el formato #RRGGBB.'],
            [['nombre'], 'unique', 'message' => 'Ya existe una etiqueta con ese nombre.'],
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
            'color' => 'Color',
            'descripcion' => 'Descripción',
            'revisada' => 'Revisada',
        ];
    }

    /**
     * Gets query for [[TransaccionesEtiquetas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccionesEtiquetas()
    {
        return $this->hasMany(TransaccionEtiqueta::class, ['etiqueta_id' => 'id']);
    }

    /**
     * Transacciones que tienen esta etiqueta (a través de transacciones_etiquetas).
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['id' => 'transaccion_id'])->viaTable('transacciones_etiquetas', ['etiqueta_id' => 'id']);
    }

}