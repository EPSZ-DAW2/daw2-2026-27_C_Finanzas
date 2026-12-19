<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Modelo de búsqueda y filtrado de transacciones.
 */
class TransaccionSearch extends Model
{
    public $descripcion;
    public $clase_movimiento_id;
    public $cuenta_id;
    public $categoria_id;
    public $grupo_id;
    public $ambito = 'todos';
    public $fecha_desde;
    public $fecha_hasta;

    /**
     * Reglas de validación de los filtros.
     */
    public function rules()
    {
        return [
            [['cuenta_id', 'categoria_id', 'grupo_id'],
                'integer', 'min' => 1],

            [['descripcion'], 'string', 'max' => 150],

            [['clase_movimiento_id'], 'in',
                'range' => array_keys(Categoria::getClasesMovimiento())],

            [['ambito'], 'in',
                'range' => ['todos', 'personal', 'compartido']],

            [['fecha_desde', 'fecha_hasta'], 'date',
                'format' => 'php:Y-m-d'],
        ];
    }

    /**
     * Etiquetas visibles de los filtros.
     */
    public function attributeLabels()
    {
        return [
            'descripcion' => 'Buscar movimiento',
            'clase_movimiento_id' => 'Tipo de movimiento',
            'cuenta_id' => 'Cuenta',
            'categoria_id' => 'Categoría',
            'grupo_id' => 'Grupo',
            'ambito' => 'Ámbito',
            'fecha_desde' => 'Desde',
            'fecha_hasta' => 'Hasta',
        ];
    }

    /**
     * Obtiene los movimientos visibles para un usuario.
     *
     * El usuario y el acceso global deben proceder
     * exclusivamente del controlador, nunca del formulario.
     */
    public function search(
        $params,
        $usuarioId,
        $accesoGlobal = false,
        $paginacion = 10
    ) {
        $query = Transaccion::find()
            ->alias('t')
            ->with(['cuenta', 'categoria', 'grupo', 'usuario']);

        // Seguridad: comprobar que el usuario está operativo.
        if (!$usuarioId
            || !GrupoMiembro::cuentaOperativa($usuarioId)) {

            $query->andWhere('1 = 0');

        } elseif (!$accesoGlobal) {

            // Grupos donde el usuario puede consultar datos.
            $grupos = GrupoMiembro::idsGruposDelUsuario($usuarioId);

            // Movimientos personales propios o grupos autorizados.
            $query->andWhere([
                'or',
                [
                    't.usuario_id' => (int) $usuarioId,
                    't.grupo_id' => null,
                ],
                ['t.grupo_id' => $grupos],
            ]);
        }

        // Configurar la paginación y la ordenación.
        $dataProvider = new ActiveDataProvider([
            'query' => $query,

            'pagination' => [
                'pageSize' => max(1, (int) $paginacion),
                'pageSizeParam' => false,
            ],

            'sort' => [
                'defaultOrder' => [
                    'fecha' => SORT_DESC,
                    'id' => SORT_DESC,
                ],

                'attributes' => [
                    'id',
                    'fecha',
                    'descripcion',
                    'importe',
                    'clase_movimiento_id',
                ],
            ],
        ]);

        // Cargar los filtros recibidos.
        $this->load($params);

        // Si los filtros no son válidos, no devolver registros.
        if (!$this->validate()) {
            $query->andWhere('1 = 0');
            return $dataProvider;
        }

        // Comprobar el intervalo de fechas.
        if (!empty($this->fecha_desde)
            && !empty($this->fecha_hasta)
            && $this->fecha_desde > $this->fecha_hasta) {

            $this->addError(
                'fecha_hasta',
                'La fecha final no puede ser anterior a la inicial.'
            );

            $query->andWhere('1 = 0');

            return $dataProvider;
        }

        // Filtrar por ámbito.
        if ($this->ambito === 'personal') {

            $query->andWhere(['t.grupo_id' => null]);

        } elseif ($this->ambito === 'compartido') {

            $query->andWhere(['not', ['t.grupo_id' => null]]);
        }

        // Filtros por tipo, cuenta, categoría y grupo.
        $query->andFilterWhere([
            't.clase_movimiento_id' => $this->clase_movimiento_id,
            't.cuenta_id' => $this->cuenta_id,
            't.categoria_id' => $this->categoria_id,
            't.grupo_id' => $this->grupo_id,
        ]);

        // Búsqueda por descripción.
        $query->andFilterWhere([
            'like',
            't.descripcion',
            $this->descripcion,
        ]);

        // Filtrar por intervalo de fechas.
        $query->andFilterWhere([
            '>=',
            't.fecha',
            $this->fecha_desde,
        ]);

        $query->andFilterWhere([
            '<=',
            't.fecha',
            $this->fecha_hasta,
        ]);

        return $dataProvider;
    }
}