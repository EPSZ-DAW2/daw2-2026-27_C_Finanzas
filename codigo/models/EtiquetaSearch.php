<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Modelo de búsqueda de etiquetas temáticas (G3 · C3 · T07).
 * Permite filtrar etiquetas por nombre y por estado de revisión.
 */
class EtiquetaSearch extends Etiqueta
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre'], 'trim'],
            [['nombre'], 'string', 'max' => 25],
            [['revisada'], 'in', 'range' => ['0', '1', 0, 1]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * Construye el DataProvider con los filtros aplicados.
     *
     * @param array $params Parámetros GET del listado.
     * @param int $tamanoPagina Elementos por página.
     * @return ActiveDataProvider
     */
    public function search(array $params, int $tamanoPagina = 10): ActiveDataProvider
    {
        $query = Etiqueta::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => max(1, $tamanoPagina),
                'pageSizeLimit' => false,
            ],
            'sort' => [
                'defaultOrder' => ['nombre' => SORT_ASC],
                'attributes' => ['id', 'nombre', 'revisada'],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['like', 'nombre', $this->nombre]);
        $query->andFilterWhere(['revisada' => $this->revisada]);

        return $dataProvider;
    }
}
