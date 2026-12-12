<?php

namespace app\models;

use Yii;
use yii\base\Model;

/** Formulario de cambio de contraseña del usuario autenticado. */
class CambiarPasswordForm extends Model
{
    public $passwordActual;
    public $password1;
    public $password2;

    public function rules()
    {
        return [
            [['passwordActual', 'password1', 'password2'], 'required'],
            [['passwordActual'], 'string'],
            [['password1', 'password2'], 'string', 'min' => 8],
            [['passwordActual', 'password1', 'password2'], function ($attribute) {
                $valor = $this->$attribute;
                if (is_string($valor) && (strlen($valor) > 72 || strpos($valor, "\0") !== false)) {
                    $this->addError($attribute, 'La contraseña no puede superar 72 bytes ni contener caracteres nulos.');
                }
            }],
            ['password2', 'compare', 'compareAttribute' => 'password1', 'message' => 'Las contraseñas no coinciden.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'passwordActual' => 'Contraseña actual',
            'password1' => 'Nueva contraseña',
            'password2' => 'Confirmar nueva contraseña',
        ];
    }

    /** Cambia exclusivamente la contraseña de la identidad autenticada. */
    public function cambiarPassword(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        $usuarioId = Yii::$app->user->id;
        if (Yii::$app->user->isGuest || $usuarioId === null) {
            $this->addError('passwordActual', 'Debes iniciar sesión.');
            return false;
        }

        $tx = null;
        try {
            $tx = Usuario::getDb()->beginTransaction();
            $usuario = Usuario::findBySql(
                'SELECT * FROM usuarios WHERE id = :id FOR UPDATE',
                [':id' => $usuarioId]
            )->one();

            if ($usuario === null || (int) $usuario->bloqueado !== Usuario::BLOQUEADO_NO
                || (int) $usuario->confirmado !== Usuario::CONFIRMADO_SI) {
                $tx->rollBack();
                $this->addError('passwordActual', 'La cuenta no está disponible.');
                return false;
            }
            if (!$usuario->validatePassword($this->passwordActual)) {
                $tx->rollBack();
                $this->addError('passwordActual', 'La contraseña actual no es correcta.');
                return false;
            }
            if ($usuario->validatePassword($this->password1)) {
                $tx->rollBack();
                $this->addError('password1', 'La nueva contraseña debe ser diferente de la actual.');
                return false;
            }

            if ($usuario->updateAttributes([
                'password' => Yii::$app->security->generatePasswordHash($this->password1),
                'auth_key' => Yii::$app->security->generateRandomString(32),
                'access_token' => null,
            ]) !== 1) {
                throw new \RuntimeException('No se pudo actualizar la contraseña.');
            }
            if (!Registro::registrar(Registro::CLASE_SEGURIDAD, 'usuarios',
                'Cambio de contraseña personal. Usuario ID ' . (int) $usuarioId . '.', (int) $usuarioId)) {
                throw new \RuntimeException('No se pudo registrar la auditoría.');
            }
            $tx->commit();
            return true;
        } catch (\Throwable $e) {
            if ($tx !== null && $tx->isActive) {
                $tx->rollBack();
            }
            Yii::error('Error al cambiar contraseña: ' . get_class($e), __METHOD__);
            $this->addError('passwordActual', 'No se pudo cambiar la contraseña. Inténtalo de nuevo.');
            return false;
        }
    }
}
