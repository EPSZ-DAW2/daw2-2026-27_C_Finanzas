<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "usuarios" y clase de identidad para el inicio de sesión (IdentityInterface).
 *
 * @property int $id Identificador único del usuario.
 * @property string $email Correo electrónico único utilizado como identificador de acceso.
 * @property string $password Contraseña cifrada mediante hash seguro (bcrypt/argon2).
 * @property string $nick Alias o nombre corto único visible en la interfaz.
 * @property string $nombre Nombre de pila del usuario.
 * @property string|null $apellidos Apellidos del usuario.
 * @property string|null $auth_key Clave aleatoria de autenticación persistente ("Recordarme").
 * @property string|null $access_token Token de acceso para posibles peticiones API.
 * @property string|null $fecha_registro Fecha y hora en la que se dio de alta el usuario.
 * @property int $confirmado Indica si el registro está validado (0 = Pendiente de validar, 1 = Confirmado).
 * @property string|null $fecha_acceso Fecha y hora del último inicio de sesión correcto.
 * @property int $num_accesos Contador de intentos fallidos consecutivos desde el último acceso válido.
 * @property int $bloqueado Estado de bloqueo de la cuenta (0 = Activo, 1 = Bloqueado por intentos fallidos, 2 = Bloqueado por administrador).
 * @property string|null $fecha_bloqueo Fecha y hora en la que se bloqueó la cuenta.
 * @property string|null $notas_bloqueo Motivo o detalle del bloqueo de la cuenta.
 * @property string|null $fecha_baja_solicitada Fecha y hora en la que el usuario solicitó la baja de su cuenta.
 * @property string|null $notas_admin Observaciones internas registradas por los administradores.
 *
 * @property-read string $passwordHash Alias del hash de contraseña esperado por LoginForm.
 * @property-read string $username Alias del nombre visible esperado por el componente User de Yii2.
 * @property-read string $nombreCompleto Nombre y apellidos concatenados del usuario.
 * @property-read string $estadoBloqueoNombre Descripción legible del estado de bloqueo actual.
 *
 * @property Grupo[] $gruposGestionados Grupos compartidos creados o gestionados por el usuario.
 * @property GrupoMiembro[] $grupoMiembros Pertenencias del usuario a grupos compartidos.
 * @property Cuenta[] $cuentas Cuentas o carteras asociadas al usuario.
 * @property Transaccion[] $transacciones Movimientos financieros registrados por el usuario.
 * @property Meta[] $metas Objetivos de ahorro asociados al usuario.
 * @property Vencimiento[] $vencimientos Pagos programados o vencimientos del usuario.
 * @property UsuarioAviso[] $avisos Notificaciones y avisos recibidos por el usuario.
 * @property Registro[] $registros Eventos de auditoría (log) asociados al usuario.
 */
class Usuario extends \yii\db\ActiveRecord implements \yii\web\IdentityInterface
{
    /**
     * Constantes de la lista fija de estados de bloqueo del usuario.
     */
    const BLOQUEADO_NO = 0;
    const BLOQUEADO_INTENTOS = 1;
    const BLOQUEADO_ADMIN = 2;

    // Marca reservada para una baja aceptada (bloqueo administrativo).
    const MOTIVO_BAJA_ACEPTADA = 'Baja aceptada por administración.';

    /**
     * Constantes de estado de confirmación del alta de usuario.
     */
    const CONFIRMADO_NO = 0;
    const CONFIRMADO_SI = 1;

    // Escenario para el alta pública de usuarios.
    const SCENARIO_REGISTRO = 'registro';

    // Escenario para editar exclusivamente datos personales desde administración.
    const SCENARIO_EDICION_ADMIN = 'edicion_admin';

    // Escenario para editar los datos del perfil propio.
    const SCENARIO_PERFIL = 'perfil';

    /**
     * Atributos virtuales para gestionar el alta o cambio de contraseña en formularios.
     *
     * @var string|null
     */
    public $password1;
    public $password2;

    /**
     * Devuelve el listado fijo de estados de bloqueo con su etiqueta legible
     * para desplegables, filtros y vistas de administración.
     *
     * @return array<int, string> Array asociativo [código => etiqueta].
     */
    public static function getEstadosBloqueo()
    {
        return [
            self::BLOQUEADO_NO => 'Activo (no bloqueado)',
            self::BLOQUEADO_INTENTOS => 'Bloqueado por intentos fallidos',
            self::BLOQUEADO_ADMIN => 'Bloqueado por administrador',
        ];
    }

    /**
     * Devuelve el nombre legible del estado de bloqueo actual del usuario.
     *
     * @return string Descripción del estado de bloqueo.
     */
    public function getEstadoBloqueoNombre()
    {
        $estados = self::getEstadosBloqueo();
        return $estados[(int) $this->bloqueado] ?? 'Desconocido';
    }

    /**
     * Indica si la cuenta está desactivada por una baja aceptada.
     * La marca se asignará únicamente desde la resolución administrativa.
     */
    public function getBajaAceptada(): bool
    {
        return (int) $this->bloqueado === self::BLOQUEADO_ADMIN
            && $this->notas_bloqueo === self::MOTIVO_BAJA_ACEPTADA;
    }

    /** Indica si existe una solicitud de baja pendiente de resolución. */
    public function getBajaPendiente(): bool
    {
        return $this->fecha_baja_solicitada !== null
            && !$this->getBajaAceptada();
    }

    /**
     * Devuelve el nombre completo del usuario concatenando nombre y apellidos.
     *
     * @return string Nombre y apellidos sin espacios sobrantes.
     */
    public function getNombreCompleto()
    {
        return trim($this->nombre . ' ' . ($this->apellidos ?? ''));
    }

    //--->>>
    // Métodos de configuración del modelo ActiveRecord respecto a la tabla "usuarios".
    //--->>>

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'usuarios';
    }

    /**
     * Limita los atributos que se pueden cargar desde el registro público.
     * El prefijo ! permite validar un atributo sin admitir su asignación masiva.
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_REGISTRO] = [
            'email', 'nick', 'nombre', 'apellidos',
            'password1', 'password2', '!password',
            '!confirmado', '!bloqueado', '!num_accesos',
        ];
        $scenarios[self::SCENARIO_EDICION_ADMIN] = [
            'email', 'nick', 'nombre', 'apellidos',
        ];
        $scenarios[self::SCENARIO_PERFIL] = [
            'email', 'nick', 'nombre', 'apellidos',
        ];
        return $scenarios;
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['apellidos', 'auth_key', 'access_token', 'fecha_acceso', 'fecha_bloqueo', 'notas_bloqueo', 'fecha_baja_solicitada', 'notas_admin'], 'default', 'value' => null],
            [['confirmado'], 'default', 'value' => self::CONFIRMADO_NO],
            [['num_accesos'], 'default', 'value' => 0],
            [['bloqueado'], 'default', 'value' => self::BLOQUEADO_NO],
            [['email', 'password', 'nick', 'nombre'], 'required'],
            [['password1', 'password2'], 'required', 'on' => self::SCENARIO_REGISTRO, 'message' => 'Debes introducir y confirmar la contraseña.'],
            [['email'], 'email', 'message' => 'Introduce un correo electrónico válido.'],
            [['email', 'password'], 'string', 'max' => 255],
            [['nick'], 'string', 'max' => 25],
            [['nombre'], 'string', 'max' => 50],
            [['apellidos'], 'string', 'max' => 100],
            [['auth_key'], 'string', 'max' => 32],
            [['access_token'], 'string', 'max' => 64],
            [['confirmado', 'num_accesos', 'bloqueado'], 'integer'],
            [['confirmado'], 'in', 'range' => [self::CONFIRMADO_NO, self::CONFIRMADO_SI]],
            [['bloqueado'], 'in', 'range' => [self::BLOQUEADO_NO, self::BLOQUEADO_INTENTOS, self::BLOQUEADO_ADMIN]],
            [['fecha_registro', 'fecha_acceso', 'fecha_bloqueo', 'fecha_baja_solicitada'], 'safe'],
            [['notas_bloqueo', 'notas_admin'], 'string'],
            [['email'], 'unique', 'message' => 'Ya existe un usuario registrado con ese correo electrónico.'],
            [['nick'], 'unique', 'message' => 'Ese nick ya está en uso por otro usuario.'],
            [['access_token'], 'unique'],
            [['password1', 'password2'], 'string', 'min' => 8, 'tooShort' => 'La contraseña debe tener al menos 8 caracteres.'],
            [['password2'], 'compare', 'compareAttribute' => 'password1', 'message' => 'Las contraseñas no coinciden.'],
            // Evita contraseñas incompatibles con bcrypt.
            [['password1', 'password2'], function ($attribute) {
                $valor = $this->$attribute;
                if (is_string($valor) && (strlen($valor) > 72 || strpos($valor, "\0") !== false)) {
                    $this->addError($attribute, 'La contraseña no puede superar 72 bytes ni contener caracteres nulos.');
                }
            }],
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
            'email' => 'Correo electrónico',
            'password' => 'Contraseña',
            'nick' => 'Nick',
            'nombre' => 'Nombre',
            'apellidos' => 'Apellidos',
            'fecha_registro' => 'Fecha de registro',
            'confirmado' => 'Confirmado',
            'fecha_acceso' => 'Último acceso',
            'num_accesos' => 'Accesos fallidos',
            'bloqueado' => 'Bloqueado',
            'fecha_bloqueo' => 'Fecha de bloqueo',
            'notas_bloqueo' => 'Motivo del bloqueo',
            'fecha_baja_solicitada' => 'Baja solicitada',
            'notas_admin' => 'Notas del administrador',
            'password1' => 'Nueva contraseña',
            'password2' => 'Repetir contraseña',
        ];
    }

    /**
     * Antes de validar, si el usuario ha escrito una contraseña nueva en password1 y password2,
     * la cifra mediante el componente Security de Yii2 y la asigna al atributo "password".
     *
     * @return bool
     */
    public function beforeValidate()
    {
        if (!parent::beforeValidate()) {
            return false;
        }

        if (in_array($this->scenario, [self::SCENARIO_REGISTRO, self::SCENARIO_EDICION_ADMIN, self::SCENARIO_PERFIL], true)) {
            foreach (['email', 'nick', 'nombre', 'apellidos'] as $atributo) {
                if (is_string($this->$atributo)) {
                    $this->$atributo = trim($this->$atributo);
                }
            }
        }

        if ($this->scenario === self::SCENARIO_REGISTRO) {
            // El hash solo puede proceder de las contraseñas del formulario.
            $this->password = null;
        }

        if (!in_array($this->scenario, [self::SCENARIO_EDICION_ADMIN, self::SCENARIO_PERFIL], true)
            && is_string($this->password1) && is_string($this->password2)
            && $this->password1 !== '' && $this->password1 === $this->password2
            && strlen($this->password1) <= 72 && strpos($this->password1, "\0") === false) {
            $this->password = Yii::$app->security->generatePasswordHash($this->password1);
        }
        return true;
    }

    /**
     * Antes de insertar un nuevo usuario en la base de datos, genera automáticamente
     * su clave aleatoria de sesión persistente ("auth_key") si no está definida.
     *
     * @param bool $insert Indica si se trata de una inserción (true) o actualización (false).
     * @return bool
     */
    public function beforeSave($insert)
    {
        if ($insert && empty($this->auth_key)) {
            $this->auth_key = Yii::$app->security->generateRandomString(32);
        }
        return parent::beforeSave($insert);
    }

    //<<<---
    // Fin de métodos de configuración ActiveRecord.
    //<<<---

    //--->>>
    // Métodos requeridos por la interfaz "IdentityInterface" de Yii2.
    //--->>>

    /**
     * Busca una identidad de usuario activa y confirmada a partir de su ID primario.
     * Las cuentas bloqueadas o pendientes de confirmación no recuperan su identidad.
     *
     * @param int|string $id Identificador del usuario.
     * @return static|null Instancia del usuario activo y confirmado o null.
     */
    public static function findIdentity($id)
    {
        if (empty($id)) {
            return null;
        }
        return static::findOne([
            'id' => $id,
            'bloqueado' => self::BLOQUEADO_NO,
            'confirmado' => self::CONFIRMADO_SI,
        ]);
    }

    /**
     * Busca una identidad activa y confirmada a partir de un token de acceso.
     *
     * @param string $token Token de autenticación.
     * @param mixed $type Tipo de token (opcional).
     * @return static|null Instancia del usuario o null si no coincide.
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        if (empty($token)) {
            return null;
        }
        return static::findOne([
            'access_token' => $token,
            'bloqueado' => self::BLOQUEADO_NO,
            'confirmado' => self::CONFIRMADO_SI,
        ]);
    }

    /**
     * Devuelve el identificador único del usuario autenticado.
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Devuelve la clave de autenticación persistente utilizada por las cookies de sesión.
     *
     * @return string|null
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * Comprueba si la clave de autenticación recibida coincide con la almacenada en el usuario.
     *
     * @param string $authKey Clave de autenticación a verificar.
     * @return bool
     */
    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    //<<<---
    // Fin de métodos de "IdentityInterface".
    //<<<---

    /**
     * Busca un usuario por su correo electrónico (identificador de acceso en el formulario de login).
     * No filtra por confirmado ni bloqueado para permitir que LoginForm muestre un aviso específico.
     *
     * @param string $username Correo electrónico introducido en el login.
     * @return static|null
     */
    public static function findByUsername($username)
    {
        if (empty($username)) {
            return null;
        }
        return static::findOne(['email' => $username]);
    }

    /**
     * Comprueba si una contraseña en texto plano coincide con el hash almacenado en la BD.
     *
     * @param string $password Contraseña en texto plano a validar.
     * @return bool True si la contraseña es correcta.
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password);
    }

    /**
     * Propiedad virtual de lectura que devuelve el hash de contraseña almacenado.
     * Mantiene compatibilidad con LoginForm.
     *
     * @return string
     */
    public function getPasswordHash()
    {
        return $this->password;
    }

    /**
     * Propiedad virtual de lectura que devuelve el alias ("nick") que se mostrará
     * en la barra de navegación cuando el usuario inicie sesión.
     *
     * @return string
     */
    public function getUsername()
    {
        return $this->nick;
    }

    //--->>>
    // Relaciones ActiveRecord con el resto de tablas del sistema.
    //--->>>

    /**
     * Consulta relacional hacia los grupos compartidos gestionados por este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGruposGestionados()
    {
        return $this->hasMany(Grupo::class, ['gestor_usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia las pertenencias de este usuario en grupos compartidos.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupoMiembros()
    {
        return $this->hasMany(GrupoMiembro::class, ['usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia las cuentas o carteras de este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCuentas()
    {
        return $this->hasMany(Cuenta::class, ['usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia las transacciones registradas por este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia las metas de ahorro creadas por este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMetas()
    {
        return $this->hasMany(Meta::class, ['usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia los vencimientos o pagos programados de este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia los avisos y notificaciones recibidos por este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAvisos()
    {
        return $this->hasMany(UsuarioAviso::class, ['destino_usuario_id' => 'id']);
    }

    /**
     * Consulta relacional hacia los registros de auditoría (log) asociados a este usuario.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getRegistros()
    {
        return $this->hasMany(Registro::class, ['usuario_id' => 'id']);
    }
}