<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "presupuestos".
 *
 * @property int $id
 * @property int $usuario_id Usuario dueño del presupuesto.
 * @property int|null $grupo_id Grupo del presupuesto compartido o NULL si es personal.
 * @property int $categoria_id Categoría a la que se aplica el límite (incluye sus subcategorías).
 * @property float $importe_limite Límite de gasto para cada periodo. Lo gastado se calcula con SUM() de transacciones.
 * @property string $clase_periodo_id Código de periodo: S=Semanal, M=Mensual, A=Anual.
 * @property int $porcentaje_aviso Porcentaje del límite a partir del cual se genera un aviso (1 a 100).
 * @property string $fecha_inicio Fecha desde la que se aplica el presupuesto.
 * @property string|null $fecha_fin Fecha hasta la que se aplica o NULL si no tiene fin.
 * @property int $activo Indicador de presupuesto activo: 0=No, 1=Si.
 * @property int|null $crea_usuario_id Usuario que ha creado el registro o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 *
 * @property Categorias $categoria
 * @property Usuarios $creaUsuario
 * @property Grupos $grupo
 * @property Usuarios $modiUsuario
 * @property Usuarios $usuario
 * @property UsuariosAvisos[] $usuariosAvisos
 */
class Presupuesto extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'presupuestos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['grupo_id', 'fecha_fin', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha'], 'default', 'value' => null],
            [['clase_periodo_id'], 'default', 'value' => 'M'],
            [['porcentaje_aviso'], 'default', 'value' => 80],
            [['activo'], 'default', 'value' => 1],
            [['usuario_id', 'categoria_id', 'importe_limite', 'fecha_inicio'], 'required'],
            [['usuario_id', 'grupo_id', 'categoria_id', 'porcentaje_aviso', 'activo', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],
            [['importe_limite'], 'number'],
            [['fecha_inicio', 'fecha_fin', 'crea_fecha', 'modi_fecha'], 'safe'],
            [['clase_periodo_id'], 'string', 'max' => 1],
            [['categoria_id'], 'exist', 'skipOnError' => true, 'targetClass' => Categorias::class, 'targetAttribute' => ['categoria_id' => 'id']],
            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuarios::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupos::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['modi_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuarios::class, 'targetAttribute' => ['modi_usuario_id' => 'id']],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuarios::class, 'targetAttribute' => ['usuario_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'usuario_id' => 'Usuario ID',
            'grupo_id' => 'Grupo ID',
            'categoria_id' => 'Categoria ID',
            'importe_limite' => 'Importe Limite',
            'clase_periodo_id' => 'Clase Periodo ID',
            'porcentaje_aviso' => 'Porcentaje Aviso',
            'fecha_inicio' => 'Fecha Inicio',
            'fecha_fin' => 'Fecha Fin',
            'activo' => 'Activo',
            'crea_usuario_id' => 'Crea Usuario ID',
            'crea_fecha' => 'Crea Fecha',
            'modi_usuario_id' => 'Modi Usuario ID',
            'modi_fecha' => 'Modi Fecha',
        ];
    }

    /**
     * Gets query for [[Categoria]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategoria()
    {
        return $this->hasOne(Categorias::class, ['id' => 'categoria_id']);
    }

    /**
     * Gets query for [[CreaUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuarios::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Gets query for [[Grupo]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupos::class, ['id' => 'grupo_id']);
    }

    /**
     * Gets query for [[ModiUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuarios::class, ['id' => 'modi_usuario_id']);
    }

    /**
     * Gets query for [[Usuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuarios::class, ['id' => 'usuario_id']);
    }

    /**
     * Gets query for [[UsuariosAvisos]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuariosAvisos()
    {
        return $this->hasMany(UsuariosAvisos::class, ['presupuesto_id' => 'id']);
    }

}
