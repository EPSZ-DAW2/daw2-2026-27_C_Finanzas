<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "configuraciones".
 *
 * @property string $variable Nombre del parámetro de configuración.
 * @property string|null $valor Valor del parámetro (como texto) o NULL si no tiene.
 * @property string|null $descripcion Explicación del parámetro para el administrador.
 */
class Configuracion extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'configuraciones';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['valor', 'descripcion'], 'default', 'value' => null],
            [['variable'], 'required'],
            [['valor', 'descripcion'], 'string'],
            [['variable'], 'string', 'max' => 50],
            [['variable'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'variable' => 'Variable',
            'valor' => 'Valor',
            'descripcion' => 'Descripcion',
        ];
    }

}
