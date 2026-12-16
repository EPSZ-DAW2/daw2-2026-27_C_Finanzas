<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Modelo de búsqueda y filtrado de cuentas y carteras (T05 · C3).
 * Permite filtrar por nombre, tipo (clase_cuenta_id), ámbito (personal o grupo)
 * y estado (activa/inactiva), siempre acotado a las cuentas autorizadas del usuario.
 */
class CuentaSearch extends Cuenta
{
    /** Valor del filtro ámbito para mostrar solo cuentas personales. */
    const AMBITO_PERSONAL = 'personal';

    /** Filtro de ámbito: '' = todos, 'personal' = personales, '<id>' = grupo concreto. */
    public $ambito;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'clase_cuenta_id', 'ambito'], 'trim'],
            [['nombre'], 'string', 'max' => 100],
            [['clase_cuenta_id'], 'in', 'range' => array_keys(self::clasesCuenta())],
            [['activa'], 'in', 'range' => ['0', '1', 0, 1]],
            [['ambito'], 'validarAmbito'],
        ];
    }

    /**
     * Valida que el filtro de ámbito sea vacío, 'personal' o un identificador entero positivo.
     *
     * @param string $attribute
     */
    public function validarAmbito($attribute)
    {
        $valor = (string) $this->$attribute;
        if ($valor === '' || $valor === self::AMBITO_PERSONAL) {
            return;
        }
        if (filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $this->addError($attribute, 'El ámbito seleccionado no es válido.');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return parent::attributeLabels() + [
            'ambito' => 'Ámbito',
        ];
    }

    /**
     * Construye el DataProvider filtrado dentro del ámbito autorizado del usuario.
     *
     * @param array $params Parámetros de consulta (GET).
     * @param int $usuarioId Usuario autenticado que consulta.
     * @param int $tamanoPagina Elementos por página.
     * @return ActiveDataProvider
     */
    public function search(array $params, int $usuarioId, int $tamanoPagina = 10): ActiveDataProvider
    {
        $query = Cuenta::consultaAutorizadas($usuarioId, GrupoMiembro::PERMISO_LECTURA)
            ->with(['grupo', 'usuario']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => max(1, $tamanoPagina),
                'pageSizeLimit' => false,
            ],
            'sort' => [
                'defaultOrder' => ['activa' => SORT_DESC, 'nombre' => SORT_ASC],
                'attributes' => ['nombre', 'clase_cuenta_id', 'saldo_inicial', 'activa', 'crea_fecha'],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['like', 'cuentas.nombre', $this->nombre]);
        $query->andFilterWhere(['cuentas.clase_cuenta_id' => $this->clase_cuenta_id]);
        $query->andFilterWhere(['cuentas.activa' => $this->activa]);

        if ($this->ambito === self::AMBITO_PERSONAL) {
            $query->andWhere(['cuentas.grupo_id' => null, 'cuentas.usuario_id' => $usuarioId]);
        } elseif ($this->ambito !== null && $this->ambito !== '') {
            $grupoId = (int) $this->ambito;
            $gruposAutorizados = GrupoMiembro::idsGruposDelUsuario($usuarioId, GrupoMiembro::PERMISO_LECTURA);
            if (in_array($grupoId, $gruposAutorizados, true)) {
                $query->andWhere(['cuentas.grupo_id' => $grupoId]);
            } else {
                $query->andWhere('0=1');
            }
        }

        return $dataProvider;
    }
}
