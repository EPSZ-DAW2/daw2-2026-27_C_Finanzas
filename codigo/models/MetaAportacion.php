<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "metas_aportaciones" (aportaciones y retiradas en metas de ahorro).
 *
 * @property int $id Identificador único de la aportación o retirada.
 * @property int $meta_id Identificador de la meta relacionada.
 * @property int $usuario_id Identificador del usuario que aporta o retira el dinero.
 * @property float $importe Cantidad aportada (positiva) o retirada (negativa), nunca cero.
 * @property string $fecha Fecha en la que se realiza el movimiento en la meta.
 * @property string|null $notas Notas adicionales sobre la aportación, o NULL.
 *
 * @property Meta $meta Relación con la meta de ahorro asociada.
 * @property Usuario $usuario Relación con el usuario que realiza el movimiento.
 */
class MetaAportacion extends \yii\db\ActiveRecord
{
    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'metas_aportaciones';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['notas'], 'default', 'value' => null],
            [['meta_id', 'usuario_id', 'importe', 'fecha'], 'required'],
            [['meta_id', 'usuario_id'], 'integer'],
            [['importe'], 'number'],
            [['importe'], 'compare', 'compareValue' => 0, 'operator' => '!=', 'type' => 'number', 'message' => 'El importe de la aportación no puede ser cero.'],
            [['importe'], 'validarSaldoNoNegativo'],
            [['fecha'], 'date', 'format' => 'php:Y-m-d'],
            [['notas'], 'string'],
            [['meta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Meta::class, 'targetAttribute' => ['meta_id' => 'id']],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
        ];
    }

    /**
     * Validador personalizado para impedir que una retirada deje el saldo total
     * ahorrado en la meta por debajo de cero.
     *
     * @param string $attribute Nombre del atributo validado.
     * @return void
     */
    public function validarSaldoNoNegativo($attribute)
    {
        $importe = (float) $this->$attribute;
        if ($importe >= 0 || empty($this->meta_id)) {
            return;
        }

        // Excluye el propio registro al editar para calcular el saldo previo real
        $query = self::find()->where(['meta_id' => $this->meta_id]);
        if (!$this->isNewRecord && $this->id !== null) {
            $query->andWhere(['<>', 'id', $this->id]);
        }

        $saldoActual = (float) ($query->sum('importe') ?? 0);
        if (($saldoActual + $importe) < 0) {
            $this->addError($attribute, 'La retirada supera el saldo actualmente ahorrado en la meta.');
        }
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
            'meta_id' => 'Meta de ahorro',
            'usuario_id' => 'Usuario',
            'importe' => 'Importe',
            'fecha' => 'Fecha',
            'notas' => 'Notas',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Meta]] al que pertenece la aportación.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMeta()
    {
        return $this->hasOne(Meta::class, ['id' => 'meta_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] que realizó la aportación o retirada.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }
}
