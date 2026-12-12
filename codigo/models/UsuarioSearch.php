<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Query;

/**
 * Modelo de búsqueda del listado administrativo de usuarios.
 * Solo consulta datos; no modifica cuentas ni credenciales.
 */
class UsuarioSearch extends Model
{
    public $id;
    public $email;
    public $nick;
    public $nombre;
    public $apellidos;
    public $confirmado;
    public $bloqueado;
    public $rol;

    public function rules()
    {
        return [
            [['id'], 'integer', 'min' => 1],
            [['email', 'nick', 'nombre', 'apellidos'], 'string', 'max' => 255],
            [['confirmado'], 'in', 'range' => [0, 1]],
            [['bloqueado'], 'in', 'range' => [0, 1, 2]],
            [['rol'], 'in', 'range' => ['normal', 'gestor', 'admin', 'sysadmin']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'email' => 'Correo electrónico',
            'nick' => 'Nick',
            'nombre' => 'Nombre',
            'apellidos' => 'Apellidos',
            'confirmado' => 'Confirmado',
            'bloqueado' => 'Bloqueado',
            'rol' => 'Rol asignado',
        ];
    }

    /**
     * Devuelve los usuarios filtrados, ordenados y paginados.
     * El acceso administrativo se comprueba en el controlador.
     */
    public function search($params, $formName = null)
    {
        $query = Usuario::find()->alias('u');

        $paginacion = Configuracion::getEntero('paginacion', 10);
        if ($paginacion < 1) {
            $paginacion = 10;
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => min($paginacion, 100),
                'pageSizeLimit' => false,
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id', 'email', 'nick', 'nombre', 'apellidos',
                    'confirmado', 'bloqueado', 'fecha_registro',
                    'fecha_acceso', 'num_accesos',
                ],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'u.id' => $this->id,
            'u.confirmado' => $this->confirmado,
            'u.bloqueado' => $this->bloqueado,
        ]);

        $query->andFilterWhere(['like', 'u.email', $this->email])
            ->andFilterWhere(['like', 'u.nick', $this->nick])
            ->andFilterWhere(['like', 'u.nombre', $this->nombre])
            ->andFilterWhere(['like', 'u.apellidos', $this->apellidos]);

        // Filtrar por rol asignado directamente, no por roles heredados.
        if ($this->rol !== null && $this->rol !== '') {
            $asignaciones = (new Query())
                ->select('user_id')
                ->from('auth_assignment')
                ->where(['item_name' => $this->rol]);

            $query->andWhere(['in', 'u.id', $asignaciones]);
        }

        return $dataProvider;
    }
}
