<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "consejos".
 *
 * @property int $id
 * @property string $titulo Título corto del consejo.
 * @property string $categoria Temática del consejo (ej: Ahorro, Presupuestos, Inversión, Deudas).
 * @property string|null $resumen Resumen breve para la portada o NULL.
 * @property string $contenido Texto completo del consejo.
 * @property int $visible Indicador de consejo visible en el portal público: 0=Borrador, 1=Visible.
 * @property string|null $fecha_publicacion Fecha y Hora de publicación o NULL.
 * @property int|null $crea_usuario_id Usuario autor del consejo o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 *
 * @property Usuario $creaUsuario
 * @property Usuario $modiUsuario
 */
class Consejo extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'consejos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['resumen', 'fecha_publicacion', 'crea_usuario_id', 'modi_usuario_id', 'modi_fecha'], 'default', 'value' => null],
            [['categoria'], 'default', 'value' => 'Ahorro'],
            [['visible'], 'default', 'value' => 0],
            [['titulo', 'contenido'], 'required'],
            [['resumen', 'contenido'], 'string'],
            [['visible', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],
            [['visible'], 'in', 'range' => [0, 1]],
            [['fecha_publicacion', 'crea_fecha', 'modi_fecha'], 'safe'],
            [['titulo'], 'string', 'max' => 150],
            [['categoria'], 'string', 'max' => 50],
            [['crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],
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
            'titulo' => 'Título',
            'categoria' => 'Categoría',
            'resumen' => 'Resumen',
            'contenido' => 'Contenido',
            'visible' => 'Visible',
            'fecha_publicacion' => 'Fecha de publicación',
            'crea_usuario_id' => 'Autor',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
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
     * Gets query for [[ModiUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

}