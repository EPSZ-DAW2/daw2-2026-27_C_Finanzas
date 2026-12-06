<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\base\Model;
use yii\base\Security;

/**
 * LoginForm is the model behind the login form.
 *
 * @property-read Usuario|null $user
 *
 */
class LoginForm extends Model
{
    public string $username = '';
    public string $password = '';
    public bool $rememberMe = true;
    //--private User|null $_user = null;
    private Usuario|null $_user = null;
    private bool $_userLoaded = false;
    public function __construct(private readonly Security $security, $config = [])
    {
        parent::__construct($config);
    }

    /**
     * @return array the validation rules.
     */
    public function rules(): array
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Etiquetas en español para el formulario de login.
     */
    public function attributeLabels(): array
    {
        return [
            'username' => 'Correo electrónico',
            'password' => 'Contraseña',
            'rememberMe' => 'Recordarme',
        ];
    }

    /**
     * Comprueba la contraseña y el estado del usuario (bloqueado / sin validar).
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword(string $attribute, array|null $params): void
    {
        if ($this->hasErrors()) {
            return;
        }

        $user = $this->getUser();

        //Correo o contraseña incorrectos: se suma un acceso fallido.
        if (!$user || !$this->security->validatePassword($this->password, $user->passwordHash)) {
            if ($user) {
                $user->updateCounters(['num_accesos' => 1]);
            }
            $this->addError($attribute, 'Correo o contraseña incorrectos.');
            return;
        }

        //Usuario bloqueado (por accesos fallidos o por un administrador).
        if ((int) $user->bloqueado !== 0) {
            $this->addError($attribute, 'Tu cuenta está bloqueada. Contacta con un administrador.');
            return;
        }

        //Registro todavía no validado por un administrador.
        if ((int) $user->confirmado !== 1) {
            $this->addError($attribute, 'Tu registro aún no ha sido validado por un administrador.');
        }
    }

    /**
     * Inicia sesión y guarda la fecha del último acceso.
     * @return bool whether the user is logged in successfully
     */
    public function login(): bool
    {
        if ($this->validate()) {
            $user = $this->getUser();
            $user->updateAttributes([
                'fecha_acceso' => date('Y-m-d H:i:s'),
                'num_accesos' => 0,
            ]);
            return Yii::$app->user->login($user, $this->rememberMe ? 3600 * 24 * 30 : 0);
        }

        return false;
    }

    /**
     * Finds user by [[username]]
     *
     * @return Usuario|null
     */
    public function getUser(): Usuario|null
    {
        if (!$this->_userLoaded) {
            //--$this->_user = User::findByUsername($this->username);
            $this->_user = Usuario::findByUsername($this->username);
            $this->_userLoaded = true;
        }

        return $this->_user;
    }
}