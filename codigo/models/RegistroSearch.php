<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Búsqueda y filtros del registro de actividad (log).
 * Filtros: tipo, módulo, texto, usuario (nick o correo), IP y rango de fechas.
 */
class RegistroSearch extends Registro
{
    /** @var string Nick o correo del usuario. */
    public $usuarioTexto;

    /** @var string Fecha desde (Y-m-d). */
    public $fechaDesde;

    /** @var string Fecha hasta (Y-m-d). */
    public $fechaHasta;

    public function rules()
    {
        return [
            [['clase_log_id'], 'in', 'range' => array_keys(Registro::getClasesLog())],
            [['modulo', 'texto', 'ip', 'usuarioTexto'], 'safe'],
            [['fechaDesde', 'fechaHasta'], 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels()
    {
        return array_merge(parent::attributeLabels(), [
            'usuarioTexto' => 'Usuario',
            'fechaDesde' => 'Desde',
            'fechaHasta' => 'Hasta',
        ]);
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * @param array $params
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Registro::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => Configuracion::getEntero(Configuracion::PAGINACION, 10)],
            'sort' => [
                'defaultOrder' => ['fecha_registro' => SORT_DESC, 'id' => SORT_DESC],
                'attributes' => ['id', 'fecha_registro', 'clase_log_id', 'modulo', 'usuario_id', 'ip'],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['clase_log_id' => $this->clase_log_id])
            ->andFilterWhere(['like', 'modulo', $this->modulo])
            ->andFilterWhere(['like', 'texto', $this->texto])
            ->andFilterWhere(['like', 'ip', $this->ip]);

        if ($this->fechaDesde) {
            $query->andWhere(['>=', 'fecha_registro', $this->fechaDesde . ' 00:00:00']);
        }
        if ($this->fechaHasta) {
            $query->andWhere(['<=', 'fecha_registro', $this->fechaHasta . ' 23:59:59']);
        }

        if ($this->usuarioTexto !== null && $this->usuarioTexto !== '') {
            $ids = Usuario::find()->select('id')
                ->where(['like', 'nick', $this->usuarioTexto])
                ->orWhere(['like', 'email', $this->usuarioTexto])
                ->column();
            $query->andWhere(['usuario_id' => $ids]);
        }

        return $dataProvider;
    }
}
