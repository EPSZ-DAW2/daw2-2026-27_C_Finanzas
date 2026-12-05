<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "grupos_miembros".
 *
 * @property int $id
 * @property int $grupo_id Grupo relacionado.
 * @property int $usuario_id Usuario miembro del grupo.
 * @property string $clase_permiso_id Código de permiso dentro del grupo: L=Lectura, C=Colaborador (añadir movimientos), G=Gestor de grupo.
 * @property string $clase_estado_id Código de estado del miembro: I=Invitado (pendiente), A=Activo, B=Baja.
 * @property string|null $fecha_invitacion Fecha y Hora de la invitación al grupo.
 * @property string|null $fecha_alta Fecha y Hora en que aceptó la invitación o NULL si aún no.
 * @property string|null $fecha_baja Fecha y Hora de baja del grupo o NULL si sigue en él.
 *
 * @property Grupo $grupo
 * @property Usuario $usuario
 */
class GrupoMiembro extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'grupos_miembros';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['fecha_alta', 'fecha_baja'], 'default', 'value' => null],
            [['clase_permiso_id'], 'default', 'value' => 'C'],
            [['clase_estado_id'], 'default', 'value' => 'I'],
            [['grupo_id', 'usuario_id'], 'required'],
            [['grupo_id', 'usuario_id'], 'integer'],
            [['fecha_invitacion', 'fecha_alta', 'fecha_baja'], 'safe'],
            [['clase_permiso_id', 'clase_estado_id'], 'string', 'max' => 1],
            [['grupo_id', 'usuario_id'], 'unique', 'targetAttribute' => ['grupo_id', 'usuario_id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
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
            'grupo_id' => 'Grupo ID',
            'usuario_id' => 'Usuario ID',
            'clase_permiso_id' => 'Clase Permiso ID',
            'clase_estado_id' => 'Clase Estado ID',
            'fecha_invitacion' => 'Fecha Invitacion',
            'fecha_alta' => 'Fecha Alta',
            'fecha_baja' => 'Fecha Baja',
        ];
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
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }

}