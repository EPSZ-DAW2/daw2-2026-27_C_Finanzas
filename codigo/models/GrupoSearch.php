<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Búsqueda y filtrado de grupos.
 * Cada usuario ve solo los grupos donde es miembro activo; el sysadmin los ve todos.
 */
class GrupoSearch extends Grupo
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'gestor_usuario_id'], 'integer'],
            [['nombre', 'descripcion', 'divisa'], 'safe'],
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
     * Crea el proveedor de datos con los filtros aplicados.
     *
     * @param array $params
     * @param string|null $formName
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = Grupo::find()->with('gestorUsuario');

        // Solo los grupos del usuario (miembro activo), salvo el sysadmin.
        if (!Yii::$app->user->can('sysadmin')) {
            $query->andWhere(['id' => GrupoMiembro::idsGruposDelUsuario()]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => Configuracion::getEntero(Configuracion::PAGINACION, 10)],
            'sort' => ['defaultOrder' => ['nombre' => SORT_ASC]],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'gestor_usuario_id' => $this->gestor_usuario_id,
        ]);

        $query->andFilterWhere(['like', 'nombre', $this->nombre])
            ->andFilterWhere(['like', 'descripcion', $this->descripcion])
            ->andFilterWhere(['like', 'divisa', $this->divisa]);

        return $dataProvider;
    }
}
