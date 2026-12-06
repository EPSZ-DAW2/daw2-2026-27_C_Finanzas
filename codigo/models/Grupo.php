<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "grupos".
 *
 * @property int $id
 * @property string $nombre Nombre del espacio compartido (familia, piso, equipo...).
 * @property string|null $descripcion Descripción del grupo o NULL si no es necesaria.
 * @property string $divisa Código ISO de divisa del grupo (ej: EUR, USD, GBP).
 * @property int $gestor_usuario_id Usuario con rol "gestor" responsable del grupo.
 * @property int|null $crea_usuario_id Usuario que ha creado el registro o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 * @property string|null $notas_admin Notas para los administradores o NULL.
 *
 * @property Usuario $creaUsuario
 * @property Cuenta[] $cuentas
 * @property Usuario $gestorUsuario
 * @property GrupoMiembro[] $gruposMiembros
 * @property Informe[] $informes
 * @property Meta[] $metas
 * @property Usuario $modiUsuario
 * @property Presupuesto[] $presupuestos
 * @property Transaccion[] $transacciones
 * @property Usuario[] $usuarios
 * @property UsuarioAviso[] $usuariosAvisos
 * @property Vencimiento[] $vencimientos
 */
class Grupo extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'grupos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha', 'notas_admin'], 'default', 'value' => null],
            [['divisa'], 'default', 'value' => 'EUR'],
            [['nombre', 'gestor_usuario_id'], 'required'],
            [['descripcion', 'notas_admin'], 'string'],
            [['gestor_usuario_id', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],
            [['crea_fecha', 'modi_fecha'], 'safe'],
            [['nombre'], 'string', 'max' => 100],
            [['divisa'], 'string', 'max' => 3],
            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],
            [['gestor_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['gestor_usuario_id' => 'id']],
            [['modi_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['modi_usuario_id' => 'id']],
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
            'divisa' => 'Divisa',
            'gestor_usuario_id' => 'Gestor Usuario ID',
            'crea_usuario_id' => 'Crea Usuario ID',
            'crea_fecha' => 'Crea Fecha',
            'modi_usuario_id' => 'Modi Usuario ID',
            'modi_fecha' => 'Modi Fecha',
            'notas_admin' => 'Notas Admin',
        ];
    }

    /**
     * Gets query for [[CreaUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Gets query for [[Cuentas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuentas()
    {
        return $this->hasMany(Cuenta::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[GestorUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGestorUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'gestor_usuario_id']);
    }

    /**
     * Gets query for [[GruposMiembros]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGruposMiembros()
    {
        return $this->hasMany(GrupoMiembro::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[Informes]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getInformes()
    {
        return $this->hasMany(Informe::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[Metas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMetas()
    {
        return $this->hasMany(Meta::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[ModiUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Gets query for [[Presupuestos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPresupuestos()
    {
        return $this->hasMany(Presupuesto::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[Transacciones]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[Usuarios]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuarios()
    {
        return $this->hasMany(Usuario::class, ['id' => 'usuario_id'])->viaTable('grupos_miembros', ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[UsuariosAvisos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuariosAvisos()
    {
        return $this->hasMany(UsuarioAviso::class, ['grupo_id' => 'id']);
    }

    /**
     * Gets query for [[Vencimientos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['grupo_id' => 'id']);
    }

}