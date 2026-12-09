<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use app\models\Presupuesto;

/**
 * PresupuestoSearch represents the model behind the search form of `app\models\Presupuesto`.
 */
class PresupuestoSearch extends Presupuesto
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'usuario_id', 'grupo_id', 'categoria_id', 'porcentaje_aviso', 'activo', 'crea_usuario_id', 'modi_usuario_id'], 'integer'],
            [['importe_limite'], 'number'],
            [['clase_periodo_id', 'fecha_inicio', 'fecha_fin', 'crea_fecha', 'modi_fecha'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Presupuesto::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'usuario_id' => $this->usuario_id,
            'grupo_id' => $this->grupo_id,
            'categoria_id' => $this->categoria_id,
            'importe_limite' => $this->importe_limite,
            'porcentaje_aviso' => $this->porcentaje_aviso,
            'fecha_inicio' => $this->fecha_inicio,
            'fecha_fin' => $this->fecha_fin,
            'activo' => $this->activo,
            'crea_usuario_id' => $this->crea_usuario_id,
            'crea_fecha' => $this->crea_fecha,
            'modi_usuario_id' => $this->modi_usuario_id,
            'modi_fecha' => $this->modi_fecha,
        ]);

        $query->andFilterWhere(['like', 'clase_periodo_id', $this->clase_periodo_id]);

        return $dataProvider;
    }
}
