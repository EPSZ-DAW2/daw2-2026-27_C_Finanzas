<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Búsqueda de consejos financieros (C3).
 *  - Administración: filtra por todos los campos editoriales y por estado de publicación.
 *  - Portal público: siempre limitado a Consejo::findPublicos(); se ignora el filtro de estado.
 */
class ConsejoSearch extends Consejo
{
    /** Texto libre que se busca en título, resumen y contenido. */
    public $texto;

    /** En el portal público los filtros viajan por GET con nombres cortos (?texto=&categoria=). */
    public $modoPublico = false;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['texto', 'titulo', 'categoria'], 'trim'],
            [['texto'], 'string', 'max' => 100],
            [['titulo', 'categoria'], 'string', 'max' => 150],
            [['visible'], 'boolean'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // Ignora los escenarios del modelo padre.
        return Model::scenarios();
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return parent::attributeLabels() + ['texto' => 'Buscar'];
    }

    /**
     * El formulario de búsqueda viaja por GET con nombres cortos en el portal público.
     * {@inheritdoc}
     */
    public function formName()
    {
        return $this->modoPublico ? '' : parent::formName();
    }

    /**
     * Listado con filtros.
     *
     * @param array $params Parámetros de la petición.
     * @param bool $soloPublicos Limitar a consejos visibles para visitantes.
     * @param int $tamanoPagina Elementos por página.
     */
    public function search($params, bool $soloPublicos = false, int $tamanoPagina = 10): ActiveDataProvider
    {
        $this->modoPublico = $soloPublicos;
        $query = $soloPublicos ? Consejo::findPublicos() : Consejo::find()->with('creaUsuario');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => max(1, $tamanoPagina),
                'pageSizeLimit' => false,
            ],
            'sort' => [
                'defaultOrder' => $soloPublicos
                    ? ['fecha_publicacion' => SORT_DESC, 'id' => SORT_DESC]
                    : ['id' => SORT_DESC],
                'attributes' => ['id', 'titulo', 'categoria', 'visible', 'fecha_publicacion', 'modi_fecha'],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // Con filtros no válidos no se muestra nada en lugar de ignorarlos en silencio.
            $query->andWhere('0=1');
            return $dataProvider;
        }

        if (!$soloPublicos) {
            $query->andFilterWhere(['visible' => $this->visible]);
            $query->andFilterWhere(['like', 'titulo', $this->titulo]);
        }

        $query->andFilterWhere(['categoria' => $this->categoria]);

        if ($this->texto !== null && $this->texto !== '') {
            $query->andWhere(['or',
                ['like', 'titulo', $this->texto],
                ['like', 'resumen', $this->texto],
                ['like', 'contenido', $this->texto],
            ]);
        }

        return $dataProvider;
    }
}
