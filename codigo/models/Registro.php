<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "registros" (auditoría y logs del sistema).
 *
 * @property int $id Identificador único del registro.
 * @property string $fecha_registro Fecha y hora en la que se generó el evento.
 * @property string $clase_log_id Código de clase de log: E=Error, A=Aviso, I=Información, S=Seguridad, D=Depuración.
 * @property string|null $modulo Módulo o sección de la aplicación que ha generado el mensaje.
 * @property string|null $texto Descripción detallada del evento registrado.
 * @property int|null $usuario_id Identificador del usuario relacionado, o NULL si es del sistema o de un invitado.
 * @property string|null $ip Dirección IP desde donde accede el usuario (IPv4 o IPv6).
 * @property string|null $browser Cadena de información del navegador utilizado (User-Agent).
 *
 * @property Usuario $usuario Relación con el usuario que originó el registro.
 */
class Registro extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de clases de registro del sistema.
     */
    const CLASE_ERROR = 'E';
    const CLASE_AVISO = 'A';
    const CLASE_INFO = 'I';
    const CLASE_SEGURIDAD = 'S';
    const CLASE_DEPURACION = 'D';

    /**
     * Devuelve el listado fijo de clases de registro con su descripción legible
     * para usar en desplegables, filtros y listados de administración.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesLog()
    {
        return [
            self::CLASE_ERROR => 'Error',
            self::CLASE_AVISO => 'Aviso',
            self::CLASE_INFO => 'Información',
            self::CLASE_SEGURIDAD => 'Seguridad',
            self::CLASE_DEPURACION => 'Depuración',
        ];
    }

    /**
     * Devuelve el nombre descriptivo de la clase de log asignada al registro actual.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre legible de la clase de log.
     */
    public function getClaseLogNombre()
    {
        $clases = self::getClasesLog();
        return $clases[$this->clase_log_id] ?? $this->clase_log_id;
    }

    /**
     * Método auxiliar estático para insertar un nuevo evento en el log del sistema
     * desde cualquier controlador o modelo de la aplicación.
     *
     * Captura automáticamente el usuario autenticado (si no se indica otro),
     * la dirección IP del cliente y el navegador desde la petición HTTP actual.
     *
     * @param string $clase Código de clase de log (E, A, I, S, D).
     * @param string $modulo Nombre del módulo origen (ej: 'usuarios', 'auth', 'transacciones').
     * @param string $texto Mensaje descriptivo del suceso a registrar.
     * @param int|null $usuarioId ID del usuario relacionado (NULL para detectar el usuario conectado).
     * @return bool Devuelve true si el registro se guardó correctamente en la base de datos.
     */
    public static function registrar($clase, $modulo, $texto, $usuarioId = null)
    {
        $log = new self();
        $log->clase_log_id = $clase;
        $log->modulo = $modulo;
        $log->texto = $texto;

        // Asigna el usuario pasado por parámetro o, en su defecto, el usuario autenticado en sesión
        if ($usuarioId !== null) {
            $log->usuario_id = $usuarioId;
        } elseif (Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            // En la consola (comandos yii) no existe el componente user: el registro queda sin usuario.
            $log->usuario_id = Yii::$app->user->id;
        }

        // Extrae la IP y el navegador si la ejecución proviene de una petición web HTTP
        if (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request) {
            $log->ip = Yii::$app->request->userIP;
            $log->browser = Yii::$app->request->userAgent;
        }

        return $log->save();
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'registros';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['texto', 'usuario_id', 'ip', 'browser'], 'default', 'value' => null],
            [['modulo'], 'default', 'value' => 'app'],
            [['fecha_registro'], 'safe'],
            [['clase_log_id'], 'required'],
            [['texto', 'browser'], 'string'],
            [['usuario_id'], 'integer'],
            [['clase_log_id'], 'string', 'max' => 1],
            [['clase_log_id'], 'in', 'range' => [
                self::CLASE_ERROR,
                self::CLASE_AVISO,
                self::CLASE_INFO,
                self::CLASE_SEGURIDAD,
                self::CLASE_DEPURACION,
            ]],
            [['modulo'], 'string', 'max' => 50],
            [['ip'], 'string', 'max' => 45],
            [['usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['usuario_id' => 'id']],
        ];
    }

    /**
     * Etiquetas legibles en español para formularios, vistas de detalle y tablas GridView.
     *
     * @return array<string, string>
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'fecha_registro' => 'Fecha de registro',
            'clase_log_id' => 'Clase de mensaje',
            'modulo' => 'Módulo',
            'texto' => 'Mensaje',
            'usuario_id' => 'Usuario',
            'ip' => 'Dirección IP',
            'browser' => 'Navegador',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] asociado al registro.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'usuario_id']);
    }
}