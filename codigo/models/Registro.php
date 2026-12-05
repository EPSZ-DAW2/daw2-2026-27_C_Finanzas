<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "registros".
 *
 * @property int $id
 * @property string $fecha_registro Fecha y Hora del registro.
 * @property string $clase_log_id Código de clase de log: E=Error, A=Aviso, I=Información, S=Seguridad, D=Depuración.
 * @property string|null $modulo Módulo o sección de la aplicación que ha generado el mensaje.
 * @property string|null $texto Texto con el mensaje de registro.
 * @property int|null $usuario_id Usuario relacionado o NULL si es del sistema o de un invitado.
 * @property string|null $ip Dirección IP desde donde accede el usuario (IPv4 e IPv6).
 * @property string|null $browser Texto con información del navegador utilizado.
 *
 * @property Usuario $usuario
 */
class Registro extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'registros';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['texto', 'usuario_id', 'ip', 'browser'], 'default', 'value' => null],
            [['modulo'], 'default', 'value' => 'app'],
            [['fecha_registro'], 'safe'],
            [['clase_log_id'], 'required'],
            [['texto', 'browser'], 'string'],
            [['usuario_id'], 'integer'],
            [['clase_log_id'], 'string', 'max' => 1],
            [['modulo'], 'string', 'max' => 50],
            [['ip'], 'string', 'max' => 45],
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
            'fecha_registro' => 'Fecha Registro',
            'clase_log_id' => 'Clase Log ID',
            'modulo' => 'Modulo',
            'texto' => 'Texto',
            'usuario_id' => 'Usuario ID',
            'ip' => 'Ip',
            'browser' => 'Browser',
        ];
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

}