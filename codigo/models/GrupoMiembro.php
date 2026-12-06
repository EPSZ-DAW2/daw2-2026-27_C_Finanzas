<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "grupos_miembros" (integrantes y permisos de espacios compartidos).
 *
 * @property int $id Identificador único de la pertenencia al grupo.
 * @property int $grupo_id Identificador del grupo compartido relacionado.
 * @property int $usuario_id Identificador del usuario miembro del grupo.
 * @property string $clase_permiso_id Código de permiso dentro del grupo: L=Lectura, C=Colaborador (añadir movimientos), G=Gestor de grupo.
 * @property string $clase_estado_id Código de estado del miembro: I=Invitado (pendiente), A=Activo, B=Baja.
 * @property string|null $fecha_invitacion Fecha y hora en la que se envió la invitación al grupo.
 * @property string|null $fecha_alta Fecha y hora en la que el usuario aceptó la invitación, o NULL si aún está pendiente.
 * @property string|null $fecha_baja Fecha y hora de baja del grupo, o NULL si sigue perteneciendo a él.
 *
 * @property Grupo $grupo Relación con el grupo compartido al que pertenece el registro.
 * @property Usuario $usuario Relación con el usuario integrante del grupo.
 */
class GrupoMiembro extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de permisos dentro de un grupo compartido.
     */
    const PERMISO_LECTURA = 'L';
    const PERMISO_COLABORADOR = 'C';
    const PERMISO_GESTOR = 'G';

    /**
     * Constantes de la lista fija de estados de un miembro dentro del grupo.
     */
    const ESTADO_INVITADO = 'I';
    const ESTADO_ACTIVO = 'A';
    const ESTADO_BAJA = 'B';

    /**
     * Devuelve el listado fijo de niveles de permiso dentro de un grupo
     * para desplegables, filtros y vistas de administración.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesPermiso()
    {
        return [
            self::PERMISO_LECTURA => 'Solo Lectura',
            self::PERMISO_COLABORADOR => 'Colaborador',
            self::PERMISO_GESTOR => 'Gestor de grupo',
        ];
    }

    /**
     * Devuelve el listado fijo de estados posibles de un integrante en el grupo
     * para desplegables, filtros y listados.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesEstado()
    {
        return [
            self::ESTADO_INVITADO => 'Invitado (pendiente)',
            self::ESTADO_ACTIVO => 'Activo',
            self::ESTADO_BAJA => 'Baja',
        ];
    }

    /**
     * Devuelve el nombre legible del permiso asignado al miembro actual.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo del permiso en el grupo.
     */
    public function getClasePermisoNombre()
    {
        $permisos = self::getClasesPermiso();
        return $permisos[$this->clase_permiso_id] ?? $this->clase_permiso_id;
    }

    /**
     * Devuelve el nombre legible del estado actual del miembro en el grupo.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo del estado del miembro.
     */
    public function getClaseEstadoNombre()
    {
        $estados = self::getClasesEstado();
        return $estados[$this->clase_estado_id] ?? $this->clase_estado_id;
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'grupos_miembros';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['fecha_alta', 'fecha_baja'], 'default', 'value' => null],
            [['clase_permiso_id'], 'default', 'value' => self::PERMISO_COLABORADOR],
            [['clase_estado_id'], 'default', 'value' => self::ESTADO_INVITADO],
            [['grupo_id', 'usuario_id'], 'required'],
            [['grupo_id', 'usuario_id'], 'integer'],
            [['fecha_invitacion', 'fecha_alta', 'fecha_baja'], 'safe'],
            [['clase_permiso_id', 'clase_estado_id'], 'string', 'max' => 1],
            [['clase_permiso_id'], 'in', 'range' => [
                self::PERMISO_LECTURA,
                self::PERMISO_COLABORADOR,
                self::PERMISO_GESTOR,
            ]],
            [['clase_estado_id'], 'in', 'range' => [
                self::ESTADO_INVITADO,
                self::ESTADO_ACTIVO,
                self::ESTADO_BAJA,
            ]],
            [['grupo_id', 'usuario_id'], 'unique', 'targetAttribute' => ['grupo_id', 'usuario_id'], 'message' => 'Este usuario ya forma parte o tiene una invitación en este grupo.'],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
        ];
    }

    /**
     * Etiquetas legibles en español para formularios, vistas de detalle y tablas GridView.
     *
     * @return array<string, string>
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'grupo_id' => 'Grupo',
            'usuario_id' => 'Usuario',
            'clase_permiso_id' => 'Permiso en el grupo',
            'clase_estado_id' => 'Estado',
            'fecha_invitacion' => 'Fecha de invitación',
            'fecha_alta' => 'Fecha de alta',
            'fecha_baja' => 'Fecha de baja',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Grupo]] al que pertenece el miembro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] que es miembro del grupo.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }
}