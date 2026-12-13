<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\base\Model;
use yii\base\Security;

/** Formulario de acceso, bloqueo automático y auditoría. */
class LoginForm extends Model
{
    public $username = '';
    public $password = '';
    public $rememberMe = true;

    private ?Usuario $_user = null;
    private bool $_userLoaded = false;
    private bool $_credencialesIncorrectas = false;

    public function __construct(private readonly Security $security, $config = [])
    {
        parent::__construct($config);
    }

    public function rules(): array
    {
        return [
            [['username', 'password'], 'required'],
            [['username', 'password'], 'string'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Correo electrónico',
            'password' => 'Contraseña',
            'rememberMe' => 'Recordarme',
        ];
    }

    /** Valida sin modificar la base de datos. */
    public function validatePassword(string $attribute, array|null $params): void
    {
        if ($this->hasErrors()) {
            return;
        }

        $user = $this->getUser();
        if (!$user || !$this->security->validatePassword($this->password, $user->passwordHash)) {
            $this->_credencialesIncorrectas = true;
            $this->addError($attribute, 'Correo o contraseña incorrectos.');
            return;
        }

        // Distinguir una baja aceptada del bloqueo ordinario tras validar las credenciales.
        if ($user->bajaAceptada) {
            $this->addError($attribute, 'Tu cuenta ha sido dada de baja. Contacta con administración para obtener más información.');
            return;
        }

        if ((int) $user->bloqueado !== Usuario::BLOQUEADO_NO) {
            $this->addError($attribute, 'Tu cuenta está bloqueada. Contacta con un administrador.');
            return;
        }

        if ((int) $user->confirmado !== Usuario::CONFIRMADO_SI) {
            $this->addError($attribute, 'Tu registro aún no ha sido validado por un administrador.');
        }
    }

    /** Procesa un intento de acceso. Serializa los intentos de una misma cuenta. */
    public function login(): bool
    {
        $this->_credencialesIncorrectas = false;
        $this->_userLoaded = false;
        $this->_user = null;

        if (is_string($this->username)) {
            $this->username = trim($this->username);
        }

        // Rechazar peticiones malformadas antes de consultar la BD.
        if (!is_string($this->username) || !is_string($this->password)
            || $this->username === '' || $this->password === '') {
            $this->validate();
            return false;
        }

        $user = $this->getUser();
        $db = Usuario::getDb();
        $tx = $db->beginTransaction();
        $sesionIniciada = false;
        $bloqueadoAhora = false;
        $intentos = 0;
        $usuarioId = null;

        try {
            // Releer bajo bloqueo para no perder incrementos ni sobrescribir un bloqueo administrativo.
            if ($user !== null) {
                $this->_user = Usuario::findBySql(
                    'SELECT * FROM usuarios WHERE id = :id FOR UPDATE',
                    [':id' => $user->id]
                )->one();
            }
            $user = $this->getUser();
            $usuarioId = $user?->id;

            if (!$this->validate()) {
                if ($this->_credencialesIncorrectas && $user !== null
                    && (int) $user->bloqueado === Usuario::BLOQUEADO_NO
                    && (int) $user->confirmado === Usuario::CONFIRMADO_SI) {
                    $intentos = (int) $user->num_accesos + 1;
                    $atributos = ['num_accesos' => $intentos];

                    if ($intentos >= Configuracion::getMaxIntentosLogin()) {
                        $atributos['bloqueado'] = Usuario::BLOQUEADO_INTENTOS;
                        $atributos['fecha_bloqueo'] = date('Y-m-d H:i:s');
                        $atributos['notas_bloqueo'] = 'Bloqueo automático por intentos fallidos.';
                        $bloqueadoAhora = true;
                    }
                    $user->updateAttributes($atributos);
                }
            } else {
                $sesionIniciada = Yii::$app->user->login(
                    $user,
                    $this->rememberMe ? 3600 * 24 * 30 : 0
                );
                if ($sesionIniciada) {
                    $user->updateAttributes([
                        'fecha_acceso' => date('Y-m-d H:i:s'),
                        'num_accesos' => 0,
                    ]);
                } else {
                    $this->addError('password', 'No se ha podido iniciar sesión.');
                }
            }
            $tx->commit();
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            if ($sesionIniciada) {
                Yii::$app->user->logout();
            }
            throw $e;
        }

        // Auditar después de confirmar los cambios; nunca guardar contraseñas.
        if ($sesionIniciada) {
            $this->auditar(Registro::CLASE_INFO, 'Inicio de sesión correcto.', $usuarioId);
        } elseif ($this->_credencialesIncorrectas) {
            $this->auditar(Registro::CLASE_SEGURIDAD, 'Intento de inicio de sesión fallido.', $usuarioId);
        } elseif ($usuarioId !== null && $this->hasErrors('password')) {
            $this->auditar(Registro::CLASE_SEGURIDAD, 'Acceso denegado.', $usuarioId);
        }

        if ($bloqueadoAhora) {
            $this->auditar(Registro::CLASE_SEGURIDAD,
                'Cuenta bloqueada automáticamente tras ' . $intentos . ' intentos fallidos.', $usuarioId);
        }

        return $sesionIniciada;
    }

    /** Si falla la auditoría en BD, dejar constancia en el log técnico. */
    private function auditar($clase, string $texto, $usuarioId): void
    {
        try {
            if (Registro::registrar($clase, 'login', $texto, $usuarioId)) {
                return;
            }
        } catch (\Throwable $e) {
            // No deshacer una autenticación ya confirmada por un fallo del registro.
        }
        Yii::error('No se pudo guardar auditoría de login: ' . $texto . ' Usuario: ' . ($usuarioId ?? 'desconocido'), __METHOD__);
    }

    public function getUser(): ?Usuario
    {
        if (!$this->_userLoaded) {
            $this->_user = is_string($this->username)
                ? Usuario::findByUsername($this->username)
                : null;
            $this->_userLoaded = true;
        }
        return $this->_user;
    }
}
