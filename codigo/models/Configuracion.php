<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "configuraciones" (parámetros globales de la aplicación).
 *
 * Uso desde cualquier parte:
 *   Configuracion::getMaxIntentosLogin();       // int, por defecto 5
 *   Configuracion::getValidarNuevosUsuarios();  // bool, por defecto true
 *   Configuracion::getValor('paginacion', 10);  // valor tal cual o el defecto
 *   Configuracion::getEntero('paginacion', 10); // int
 *
 * @property string $variable Nombre del parámetro (clave primaria).
 * @property string|null $valor Valor del parámetro.
 * @property string|null $descripcion Explicación del parámetro.
 */
class Configuracion extends \yii\db\ActiveRecord
{
    const MAX_INTENTOS_LOGIN = 'max_intentos_login';
    const VALIDAR_NUEVOS_USUARIOS = 'validar_nuevos_usuarios';
    const PAGINACION = 'paginacion';
    const DIAS_RETENCION_REGISTROS = 'dias_retencion_registros';
    const DIAS_RETENCION_AVISOS = 'dias_retencion_avisos';

    /** Tipos de valor conocidos para validar al editar. */
    const TIPO_ENTERO = 'entero';
    const TIPO_BOOLEANO = 'booleano';

    /** Caché por petición de los valores leídos. */
    private static $cache = [];

    public static function tableName()
    {
        return 'configuraciones';
    }

    /**
     * Tipo de cada parámetro conocido. Los que no estén aquí se tratan como texto libre.
     * @return array<string, string>
     */
    public static function getTiposConocidos()
    {
        return [
            self::MAX_INTENTOS_LOGIN => self::TIPO_ENTERO,
            self::VALIDAR_NUEVOS_USUARIOS => self::TIPO_BOOLEANO,
            self::PAGINACION => self::TIPO_ENTERO,
            self::DIAS_RETENCION_REGISTROS => self::TIPO_ENTERO,
            self::DIAS_RETENCION_AVISOS => self::TIPO_ENTERO,
        ];
    }

    public function rules()
    {
        return [
            [['valor', 'descripcion'], 'default', 'value' => null],
            [['variable'], 'required'],
            [['valor', 'descripcion'], 'string'],
            [['variable'], 'string', 'max' => 50],
            [['variable'], 'match', 'pattern' => '/^[a-z0-9_]+$/', 'message' => 'Solo minúsculas, números y guion bajo.'],
            [['variable'], 'unique'],
            [['valor'], 'validarValor'],
        ];
    }

    /**
     * Comprueba que el valor tiene el formato correcto según el tipo del parámetro.
     */
    public function validarValor($attribute)
    {
        $tipo = self::getTiposConocidos()[$this->variable] ?? null;
        $valor = trim((string)$this->$attribute);

        if ($tipo === self::TIPO_ENTERO && (!ctype_digit($valor) || (int)$valor < 1)) {
            $this->addError($attribute, 'Debe ser un número entero mayor que 0.');
        }
        if ($tipo === self::TIPO_BOOLEANO && !in_array($valor, ['0', '1'], true)) {
            $this->addError($attribute, 'Debe ser 1 (sí) o 0 (no).');
        }
    }

    public function attributeLabels()
    {
        return [
            'variable' => 'Variable',
            'valor' => 'Valor',
            'descripcion' => 'Descripción',
        ];
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        self::$cache = [];
    }

    public function afterDelete()
    {
        parent::afterDelete();
        self::$cache = [];
    }

    /**
     * Valor de un parámetro, o $defecto si no existe o está vacío.
     */
    public static function getValor($variable, $defecto = null)
    {
        if (!array_key_exists($variable, self::$cache)) {
            $fila = static::findOne($variable);
            self::$cache[$variable] = $fila ? $fila->valor : null;
        }
        $valor = self::$cache[$variable];
        return ($valor === null || $valor === '') ? $defecto : $valor;
    }

    /**
     * Valor de un parámetro como entero, o $defecto si no es numérico.
     */
    public static function getEntero($variable, $defecto = 0)
    {
        $valor = self::getValor($variable);
        return is_numeric($valor) ? (int)$valor : $defecto;
    }

    /**
     * Valor de un parámetro como booleano (1, si, sí, true, yes = true).
     */
    public static function getBooleano($variable, $defecto = false)
    {
        $valor = self::getValor($variable);
        if ($valor === null) {
            return $defecto;
        }
        return in_array(mb_strtolower(trim($valor)), ['1', 'si', 'sí', 'true', 'yes'], true);
    }

    /** @return int Accesos fallidos seguidos antes de bloquear (por defecto 5). */
    public static function getMaxIntentosLogin()
    {
        $max = self::getEntero(self::MAX_INTENTOS_LOGIN, 5);
        return $max > 0 ? $max : 5;
    }

    /** @return bool Si los nuevos usuarios quedan pendientes de validar (por defecto sí). */
    public static function getValidarNuevosUsuarios()
    {
        return self::getBooleano(self::VALIDAR_NUEVOS_USUARIOS, true);
    }
}
