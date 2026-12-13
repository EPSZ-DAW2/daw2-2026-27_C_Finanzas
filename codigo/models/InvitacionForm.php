<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\db\Expression;

/**
 * Formulario para invitar a un usuario a un grupo (lo usa el gestor G del grupo).
 *
 * Se busca al usuario por correo o por nick. La invitación queda en grupos_miembros
 * con estado I (invitado pendiente) hasta que el usuario la acepta (A) o la rechaza.
 * Si el usuario estaba de baja (B) en el grupo, se reutiliza su fila y vuelve a I.
 */
class InvitacionForm extends Model
{
    /** @var int Grupo al que se invita. */
    public $grupoId;

    /** @var string Correo o nick del usuario invitado. */
    public $usuario;

    /** @var string Permiso que tendrá al aceptar: L, C o G. */
    public $permiso = GrupoMiembro::PERMISO_COLABORADOR;

    /** @var Usuario|null Usuario encontrado al validar. */
    private $_usuarioInvitado;

    public function rules()
    {
        return [
            [['usuario'], 'trim'],
            [['grupoId', 'usuario', 'permiso'], 'required'],
            [['grupoId'], 'integer'],
            [['permiso'], 'in', 'range' => array_keys(GrupoMiembro::getClasesPermiso())],
            [['usuario'], 'validarUsuario'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'usuario' => 'Correo o nick del usuario',
            'permiso' => 'Permiso en el grupo',
        ];
    }

    /**
     * Comprueba que el usuario existe, no está bloqueado,
     * no está dado de baja y no es ya miembro o invitado del grupo.
     */
    public function validarUsuario($attribute)
    {
        $usuario = Usuario::find()
            ->where(['email' => $this->usuario])
            ->orWhere(['nick' => $this->usuario])
            ->one();

        if ($usuario === null) {
            $this->addError($attribute, 'No existe ningún usuario con ese correo o nick.');
            return;
        }

        // C1: impedir invitaciones a cuentas dadas de baja.
        if ($usuario->bajaAceptada) {
            $this->addError($attribute, 'Ese usuario está dado de baja y no se le puede invitar.');
            return;
        }

        // C1: comprobar todos los tipos de bloqueo.
        if ((int)$usuario->bloqueado !== Usuario::BLOQUEADO_NO) {
            $this->addError($attribute, 'Ese usuario está bloqueado y no se le puede invitar.');
            return;
        }

        $fila = GrupoMiembro::findOne(['grupo_id' => $this->grupoId, 'usuario_id' => $usuario->id]);

        if ($fila !== null && $fila->clase_estado_id === GrupoMiembro::ESTADO_ACTIVO) {
            $this->addError($attribute, 'Ese usuario ya es miembro del grupo.');
            return;
        }

        if ($fila !== null && $fila->clase_estado_id === GrupoMiembro::ESTADO_INVITADO) {
            $this->addError($attribute, 'Ese usuario ya tiene una invitación pendiente en este grupo.');
            return;
        }

        $this->_usuarioInvitado = $usuario;
    }

    /**
     * Guarda la invitación (estado I). Devuelve true si se ha guardado.
     */
    public function invitar()
    {
        if (!$this->validate()) {
            return false;
        }

        $miembro = GrupoMiembro::findOne(['grupo_id' => $this->grupoId, 'usuario_id' => $this->_usuarioInvitado->id]);
        if ($miembro === null) {
            $miembro = new GrupoMiembro([
                'grupo_id' => $this->grupoId,
                'usuario_id' => $this->_usuarioInvitado->id,
            ]);
        }

        // Nueva invitación, o reinvitación de alguien que estaba de baja.
        $miembro->clase_permiso_id = $this->permiso;
        $miembro->clase_estado_id = GrupoMiembro::ESTADO_INVITADO;
        $miembro->fecha_invitacion = new Expression('NOW()');
        $miembro->fecha_alta = null;
        $miembro->fecha_baja = null;

        if (!$miembro->save()) {
            $this->addErrors($miembro->getErrors());
            return false;
        }

        Registro::registrar(Registro::CLASE_INFO, 'grupos',
            'Invitación al grupo id ' . $this->grupoId . ' para el usuario id ' . $this->_usuarioInvitado->id
            . ' con permiso ' . $this->permiso . '.');
        return true;
    }

    /** @return Usuario|null */
    public function getUsuarioInvitado()
    {
        return $this->_usuarioInvitado;
    }
}
