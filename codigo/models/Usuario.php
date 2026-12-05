<?php

namespace app\models;

use Yii;

/**
 * Modelo de la tabla "usuarios" y clase de identidad para el login (IdentityInterface).
 *
 * @property int $id
 * @property string $email
 * @property string $password
 * @property string $nick
 * @property string $nombre
 * @property string|null $apellidos
 * @property string|null $auth_key
 * @property string|null $access_token
 * @property string|null $fecha_registro
 * @property int $confirmado
 * @property string|null $fecha_acceso
 * @property int $num_accesos
 * @property int $bloqueado
 * @property string|null $fecha_bloqueo
 * @property string|null $notas_bloqueo
 * @property string|null $fecha_baja_solicitada
 * @property string|null $notas_admin
 *
 * @property-read string $passwordHash
 */
class Usuario extends \yii\db\ActiveRecord
  implements \yii\web\IdentityInterface
{

  //Atributos para almacenar el control de cambio de la posible contraseña.
  public $password1;
  public $password2;

  //--->>>
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //--->>>

  /**
   * {@inheritdoc}
   */
  public static function tableName()
  {
    return 'usuarios';
  }

  /**
   * {@inheritdoc}
   */
  public function rules()
  {
    return [
      [['email', 'password', 'nick', 'nombre'], 'required'],
      [['email'], 'email'],
      [['email', 'password'], 'string', 'max' => 255],
      [['nick'], 'string', 'max' => 25],
      [['nombre'], 'string', 'max' => 50],
      [['apellidos'], 'string', 'max' => 100],
      [['auth_key'], 'string', 'max' => 32],
      [['access_token'], 'string', 'max' => 64],
      [['confirmado', 'num_accesos', 'bloqueado'], 'integer'],
      [['fecha_registro', 'fecha_acceso', 'fecha_bloqueo', 'fecha_baja_solicitada'], 'safe'],
      [['notas_bloqueo', 'notas_admin'], 'string'],
      [['email'], 'unique', 'message' => 'Ya existe un usuario con ese correo.'],
      [['nick'], 'unique', 'message' => 'Ese nick ya está en uso.'],
      [['access_token'], 'unique'],
      [['password1', 'password2'], 'string', 'min' => 8],
      [['password2'], 'compare', 'compareAttribute' => 'password1', 'message' => 'Las contraseñas no coinciden.'],
    ];
  }

  /**
   * {@inheritdoc}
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
   * Si se ha escrito una contraseña nueva (password1 y password2 iguales),
   * se guarda cifrada en "password".
   */
  public function beforeValidate()
  {
    if (!empty($this->password1) && $this->password1 === $this->password2) {
      $this->password = Yii::$app->security->generatePasswordHash($this->password1);
    }
    return parent::beforeValidate();
  }

  /**
   * Al crear un usuario nuevo se le genera su clave de autorización ("recordarme").
   */
  public function beforeSave($insert)
  {
    if ($insert && empty($this->auth_key)) {
      $this->auth_key = Yii::$app->security->generateRandomString(32);
    }
    return parent::beforeSave($insert);
  }

  //<<<---
  // Métodos necesarios para configurar el modelo respecto de la tabla a la que representa en la base de datos.
  //<<<---

  //--->>>
  // Métodos necesarios para cumplir con el "IdentityInterface".
  //--->>>

  /**
   * {@inheritdoc}
   */
  public static function findIdentity($id)
  {
    //Un usuario bloqueado deja de tener sesión válida.
    if (empty($id)) return null;
    return static::findOne(['id' => $id, 'bloqueado' => 0]);
  }

  /**
   * {@inheritdoc}
   */
  public static function findIdentityByAccessToken($token, $type = null)
  {
    if (empty($token)) return null;
    return static::findOne(['access_token' => $token]);
  }

  /**
   * {@inheritdoc}
   */
  public function getId()
  {
    return $this->id;
  }

  /**
   * {@inheritdoc}
   */
  public function getAuthKey()
  {
    return $this->auth_key;
  }

  /**
   * {@inheritdoc}
   */
  public function validateAuthKey($authKey)
  {
    return $this->getAuthKey() === $authKey;
  }

  //<<<---
  // Métodos necesarios para cumplir con el "IdentityInterface".
  //<<<---

  /**
   * Buscar un "Usuario" por su correo (el "login" de la aplicación).
   * No filtra por confirmado/bloqueado para que LoginForm pueda dar
   * un mensaje claro en cada caso.
   *
   * @param string $username
   * @return static|null
   */
  public static function findByUsername($username)
  {
    if (empty($username)) return null;
    return static::findOne(['email' => $username]);
  }

  /**
   * Validar la contraseña recibida con el hash guardado (sistema "Security" de Yii2).
   *
   * @param string $password password a validar
   * @return bool Si la clave es válida para el usuario actual.
   */
  public function validatePassword($password)
  {
    return Yii::$app->security->validatePassword($password, $this->password);
  }

  /**
   * El LoginForm de la plantilla usa $user->passwordHash.
   */
  public function getPasswordHash()
  {
    return $this->password;
  }

  /**
   * Nombre que se muestra en el menú (la plantilla usa identity->username).
   */
  public function getUsername()
  {
    return $this->nick;
  }

}
