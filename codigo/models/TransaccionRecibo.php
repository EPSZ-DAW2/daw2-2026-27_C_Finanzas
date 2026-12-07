<?php

namespace app\models;

use Yii;

/**
 * Modelo correspondiente a la tabla "transacciones_recibos".
 *
 * @property int $id
 * @property int $transaccion_id Transacción relacionada.
 * @property string $nombre Nombre identificativo del fichero interno en carpeta custodiada.
 * @property string $nombre_original Nombre del fichero tal y como lo subió el usuario.
 * @property string $tipo_mime Tipo de fichero: image/jpeg, image/png o application/pdf.
 * @property int $tamanio Tamaño del fichero en bytes.
 * @property int $orden Orden de aparición dentro de los recibos de la transacción.
 * @property int|null $crea_usuario_id Usuario que ha subido el fichero o NULL.
 * @property string|null $crea_fecha Fecha y Hora de subida.
 *
 * @property Usuario|null $creaUsuario
 * @property Transaccion $transaccion
 */
class TransaccionRecibo extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'transacciones_recibos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['crea_usuario_id'], 'default', 'value' => null],

            [['orden'], 'default', 'value' => 0],

            [['transaccion_id', 'nombre', 'nombre_original', 'tipo_mime'], 'required'],

            [['transaccion_id', 'tamanio', 'orden', 'crea_usuario_id'], 'integer'],

            [['tamanio'], 'integer', 'min' => 0],

            [['crea_fecha'], 'safe'],

            [['nombre', 'nombre_original'], 'string', 'max' => 255],

            [['tipo_mime'], 'string', 'max' => 50],

            [['tipo_mime'], 'in', 'range' => ['image/jpeg', 'image/png', 'application/pdf']],

            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],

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
            'nombre' => 'Nombre interno',
            'nombre_original' => 'Nombre original',
            'tipo_mime' => 'Tipo de archivo',
            'tamanio' => 'Tamaño (bytes)',
            'orden' => 'Orden',
            'crea_usuario_id' => 'Subido por',
            'crea_fecha' => 'Fecha de subida',
        ];
    }

    /**
     * Obtiene el usuario que ha subido el recibo.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Obtiene la transacción asociada al recibo.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccion()
    {
        return $this->hasOne(Transaccion::class, ['id' => 'transaccion_id']);
    }
}