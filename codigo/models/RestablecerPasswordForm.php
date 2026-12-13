<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;

/**
 * Formulario de restablecimiento administrativo de credenciales.
 *
 * Valida la nueva contraseña, su confirmación y el motivo.
 * La autorización, la actualización y la auditoría se realizan
 * en UsuarioController.
 */
class RestablecerPasswordForm extends Model
{
    public $password1;
    public $password2;
    public $motivo;

    public function rules(): array
    {
        return [
            [['password1', 'password2'], 'required',
                'message' => 'Debes introducir y confirmar la nueva contraseña.',
            ],

            [['password1', 'password2'], 'string', 'min' => 8,
                'tooShort' => 'La contraseña debe tener al menos 8 caracteres.',
            ],

            // Evita contraseñas incompatibles con bcrypt.
            [['password1', 'password2'], function ($attribute) {
                $valor = $this->$attribute;

                if (is_string($valor)
                    && (strlen($valor) > 72 || strpos($valor, "\0") !== false)) {
                    $this->addError(
                        $attribute,
                        'La contraseña no puede superar 72 bytes ni contener caracteres nulos.'
                    );
                }
            }],

            ['password2', 'compare',
                'compareAttribute' => 'password1',
                'message' => 'Las contraseñas no coinciden.',
            ],

            // Normalizar únicamente el motivo, nunca las contraseñas.
            ['motivo', 'filter',
                'filter' => static function ($valor) {
                    return is_string($valor) ? trim($valor) : $valor;
                },
            ],

            ['motivo', 'required',
                'message' => 'Debes indicar el motivo del restablecimiento.',
            ],

            ['motivo', 'string', 'max' => 500,
                'tooLong' => 'El motivo no puede superar los 500 caracteres.',
            ],

            // Evita incluir las contraseñas del formulario en la auditoría.
            ['motivo', function ($attribute) {
                foreach ([$this->password1, $this->password2] as $password) {
                    if (is_string($password) && $password !== ''
                        && strpos($this->motivo, $password) !== false) {
                        $this->addError(
                            $attribute,
                            'No incluyas contraseñas en el motivo del restablecimiento.'
                        );
                        break;
                    }
                }
            }],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'password1' => 'Nueva contraseña',
            'password2' => 'Confirmar nueva contraseña',
            'motivo' => 'Motivo del restablecimiento',
        ];
    }
}
