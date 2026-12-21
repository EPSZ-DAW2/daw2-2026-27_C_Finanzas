<?php

namespace app\models;

use Yii;

/**
 * Modelo correspondiente a la tabla "transacciones_etiquetas".
 *
 * @property int $id
 * @property int $transaccion_id Transacción relacionada.
 * @property int $etiqueta_id Etiqueta relacionada.
 *
 * @property Etiqueta $etiqueta
 * @property Transaccion $transaccion
 */
class TransaccionEtiqueta extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'transacciones_etiquetas';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['transaccion_id', 'etiqueta_id'], 'required'],

            [['transaccion_id', 'etiqueta_id'], 'integer'],

            [['transaccion_id', 'etiqueta_id'], 'unique', 'targetAttribute' => ['transaccion_id', 'etiqueta_id']],

            [['etiqueta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Etiqueta::class, 'targetAttribute' => ['etiqueta_id' => 'id']],

            [['transaccion_id'], 'exist', 'skipOnError' => true, 'targetClass' => Transaccion::class, 'targetAttribute' => ['transaccion_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'transaccion_id' => 'Transacción',
            'etiqueta_id' => 'Etiqueta',
        ];
    }

    /**
     * Obtiene la etiqueta asociada.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getEtiqueta()
    {
        return $this->hasOne(Etiqueta::class, ['id' => 'etiqueta_id']);
    }

    /**
     * Obtiene la transacción asociada.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccion()
    {
        return $this->hasOne(Transaccion::class, ['id' => 'transaccion_id']);
    }
}
