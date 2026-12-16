<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Modelo de búsqueda y filtrado de metas de ahorro personales y de grupo.
 */
class MetaSearch extends Model
{
    /** @var string|null Filtro por nombre de la meta. */
    public $nombre;

    /** @var string|null Filtro por estado (P, C, X, V). */
    public $clase_estado_id;

    /** @var string|null Filtro de ámbito ('personal' o id de grupo autorizado). */
    public $ambito;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'clase_estado_id', 'ambito'], 'trim'],
            [['nombre'], 'string', 'max' => 100],
            [['clase_estado_id'], 'in', 'range' => array_keys(Meta::getClasesEstado())],
            [['ambito'], 'match', 'pattern' => '/^(personal|\d+)$/'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'nombre' => 'Meta',
            'clase_estado_id' => 'Estado',
            'ambito' => 'Ámbito',
        ];
    }

    /**
     * Devuelve el proveedor de datos acotado a las metas visibles por el usuario.
     *
     * @param array $params Parámetros GET de filtrado.
     * @param int $usuarioId Identificador del usuario conectado.
     * @return ActiveDataProvider
     */
    public function search(array $params, $usuarioId)
    {
        $uid = (int) $usuarioId;
        $query = Meta::find()
            ->with(['grupo', 'cuenta', 'usuario'])
            ->where(C4Acceso::ambito($uid));

        $this->load($params);
        if ($this->validate()) {
            if (!empty($this->nombre)) {
                $query->andWhere(['like', 'nombre', $this->nombre]);
            }
            if (!empty($this->clase_estado_id)) {
                $query->andWhere(['clase_estado_id' => $this->clase_estado_id]);
            }
            if ($this->ambito === 'personal') {
                $query->andWhere(['usuario_id' => $uid, 'grupo_id' => null]);
            } elseif (!empty($this->ambito) && ctype_digit($this->ambito)) {
                $grupoId = (int) $this->ambito;
                if (in_array($grupoId, C4Acceso::grupos($uid), true)) {
                    $query->andWhere(['grupo_id' => $grupoId]);
                } else {
                    $query->andWhere('0=1');
                }
            }
        }

        $query->orderBy([
            new \yii\db\Expression("CASE WHEN clase_estado_id = 'P' THEN 0 ELSE 1 END ASC"),
            'fecha_limite' => SORT_ASC,
            'id' => SORT_DESC,
        ]);

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => max(1, Configuracion::getEntero(Configuracion::PAGINACION, 10)),
            ],
            'sort' => false,
        ]);
    }
}
