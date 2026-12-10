<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "configuraciones" (parámetros globales).
 *
 * Uso desde cualquier parte de la aplicación:
 *   Configuracion::getMaxIntentosLogin();         // int, por defecto 5
 *   Configuracion::getValidarNuevosUsuarios();    // bool, por defecto true
 *   Configuracion::getValor('paginacion', 10);    // texto o valor por defecto
 *
 * @property string $variable Nombre del parámetro de configuración.
 * @property string|null $valor Valor del parámetro (como texto) o NULL si no tiene.
 * @property string|null $descripcion Explicación del parámetro para el administrador.
 */
class Configuracion extends \yii\db\ActiveRecord
{
    /**
     * Nombres de las variables de configuración usadas en la aplicación.
     */
    const MAX_INTENTOS_LOGIN = 'max_intentos_login';
    const VALIDAR_NUEVOS_USUARIOS = 'validar_nuevos_usuarios';
    const PAGINACION = 'paginacion';
    const DIAS_RETENCION_REGISTROS = 'dias_retencion_registros';
    const DIAS_RETENCION_AVISOS = 'dias_retencion_avisos';

    /**
     * Valores leídos en esta petición, para no repetir consultas a la BD.
     * @var array<string, string|null>
     */
    private static $cache = [];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'configuraciones';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['valor', 'descripcion'], 'default', 'value' => null],
            [['variable'], 'required'],
            [['valor', 'descripcion'], 'string'],
            [['variable'], 'string', 'max' => 50],
            [['variable'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'variable' => 'Variable',
            'valor' => 'Valor',
            'descripcion' => 'Descripción',
        ];
    }

    /**
     * Al guardar o borrar un parámetro se vacía la caché para leer el valor nuevo.
     */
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

    //--->>>
    // Lectura de parámetros (para usar desde cualquier módulo).
    //--->>>

    /**
     * Devuelve el valor (texto) de una variable o $defecto si no existe o está vacía.
     *
     * @param string $variable Nombre de la variable (usar las constantes de esta clase).
     * @param mixed $defecto Valor a devolver si no hay dato en la tabla.
     * @return mixed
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
     * Devuelve el valor como número entero (o $defecto si no es un número válido).
     */
    public static function getEntero($variable, $defecto = 0)
    {
        $valor = self::getValor($variable);
        return is_numeric($valor) ? (int) $valor : $defecto;
    }

    /**
     * Devuelve el valor como sí/no. Acepta 1/0, si/no, true/false.
     */
    public static function getBooleano($variable, $defecto = false)
    {
        $valor = self::getValor($variable);
        if ($valor === null) {
            return $defecto;
        }
        return in_array(mb_strtolower(trim($valor)), ['1', 'si', 'sí', 'true', 'yes'], true);
    }

    /**
     * Número de accesos fallidos seguidos antes de bloquear al usuario (por defecto 5).
     */
    public static function getMaxIntentosLogin()
    {
        $max = self::getEntero(self::MAX_INTENTOS_LOGIN, 5);
        return $max > 0 ? $max : 5;
    }

    /**
     * Si los nuevos registros quedan pendientes de validar por un administrador (por defecto sí).
     */
    public static function getValidarNuevosUsuarios()
    {
        return self::getBooleano(self::VALIDAR_NUEVOS_USUARIOS, true);
    }

    //<<<---
}