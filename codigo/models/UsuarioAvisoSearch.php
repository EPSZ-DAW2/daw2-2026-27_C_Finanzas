<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Modelo de búsqueda y filtrado para la bandeja personal de avisos
 * y la bandeja administrativa de consultas e incidencias.
 */
class UsuarioAvisoSearch extends Model
{
    /** @var string|null Filtro por clase de aviso (V, P, M, I, C, N). */
    public $clase_aviso_id;

    /** @var string|null Filtro por estado de lectura ('1' solo no leídos, '0' solo leídos). */
    public $solo_no_leidos;

    /** @var string|null Filtro de gestión admin ('pendientes' o 'aceptadas'). */
    public $estado_admin;

    /** @var string|null Búsqueda textual libre en título o texto. */
    public $q;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['clase_aviso_id', 'solo_no_leidos', 'estado_admin', 'q'], 'trim'],
            [['clase_aviso_id'], 'in', 'range' => array_keys(UsuarioAviso::getClasesAviso())],
            [['solo_no_leidos'], 'in', 'range' => ['0', '1']],
            [['estado_admin'], 'in', 'range' => ['pendientes', 'aceptadas']],
            [['q'], 'string', 'max' => 100],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'clase_aviso_id' => 'Tipo de aviso',
            'solo_no_leidos' => 'Estado de lectura',
            'estado_admin' => 'Estado de gestión',
            'q' => 'Buscar',
        ];
    }

    /**
     * Proveedor de datos para la bandeja personal del usuario autenticado.
     *
     * @param array $params Parámetros de consulta HTTP.
     * @param int $usuarioId Identificador del usuario destinatario.
     * @return ActiveDataProvider
     */
    public function searchBandeja(array $params, $usuarioId)
    {
        $query = UsuarioAviso::find()
            ->with(['origenUsuario', 'grupo', 'presupuesto', 'vencimiento', 'meta'])
            ->where(['destino_usuario_id' => (int) $usuarioId]);

        $this->load($params);
        if ($this->validate()) {
            if (!empty($this->clase_aviso_id)) {
                $query->andWhere(['clase_aviso_id' => $this->clase_aviso_id]);
            }
            if ($this->solo_no_leidos === '1') {
                $query->andWhere(['fecha_lectura' => null]);
            } elseif ($this->solo_no_leidos === '0') {
                $query->andWhere(['not', ['fecha_lectura' => null]]);
            }
            if (!empty($this->q)) {
                $query->andWhere(['or', ['like', 'titulo', $this->q], ['like', 'texto', $this->q]]);
            }
        }

        $query->orderBy([
            new \yii\db\Expression('CASE WHEN fecha_lectura IS NULL THEN 0 ELSE 1 END ASC'),
            'fecha_aviso' => SORT_DESC,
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

    /**
     * Proveedor de datos con las consultas e incidencias enviadas por un usuario al soporte.
     *
     * @param int $usuarioId Identificador del usuario remitente.
     * @return ActiveDataProvider
     */
    public function searchEnviadas($usuarioId)
    {
        $query = UsuarioAviso::find()
            ->where([
                'origen_usuario_id' => (int) $usuarioId,
                'destino_usuario_id' => null,
                'clase_aviso_id' => [UsuarioAviso::CLASE_CONSULTA, UsuarioAviso::CLASE_INCIDENCIA],
            ])
            ->orderBy(['fecha_aviso' => SORT_DESC, 'id' => SORT_DESC]);

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 5],
            'sort' => false,
        ]);
    }

    /**
     * Proveedor de datos para la bandeja administrativa de consultas e incidencias.
     * Solo incluye avisos dirigidos al equipo administrador (destino_usuario_id IS NULL).
     *
     * @param array $params Parámetros de consulta HTTP.
     * @return ActiveDataProvider
     */
    public function searchAdmin(array $params)
    {
        $query = UsuarioAviso::find()
            ->with(['origenUsuario', 'grupo'])
            ->where([
                'destino_usuario_id' => null,
                'clase_aviso_id' => [UsuarioAviso::CLASE_CONSULTA, UsuarioAviso::CLASE_INCIDENCIA],
            ]);

        $this->load($params);
        if ($this->validate()) {
            if (in_array($this->clase_aviso_id, [UsuarioAviso::CLASE_CONSULTA, UsuarioAviso::CLASE_INCIDENCIA], true)) {
                $query->andWhere(['clase_aviso_id' => $this->clase_aviso_id]);
            }
            if ($this->estado_admin === 'pendientes') {
                $query->andWhere(['fecha_aceptado' => null]);
            } elseif ($this->estado_admin === 'aceptadas') {
                $query->andWhere(['not', ['fecha_aceptado' => null]]);
            }
            if (!empty($this->q)) {
                $query->andWhere(['or', ['like', 'titulo', $this->q], ['like', 'texto', $this->q]]);
            }
        }

        $query->orderBy([
            new \yii\db\Expression('CASE WHEN fecha_aceptado IS NULL THEN 0 ELSE 1 END ASC'),
            'fecha_aviso' => SORT_DESC,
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
