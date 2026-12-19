<?php

namespace app\models;

use Yii;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;

/**
 * Modelo ActiveRecord para la tabla "grupos" (espacios compartidos: familia, piso, equipo...).
 *
 * Al crear un grupo, su responsable (gestor_usuario_id) se añade automáticamente
 * a grupos_miembros como Gestor (G) y Activo (A).
 * Los permisos se comprueban con GrupoMiembro (puedeVer, puedeColaborar, puedeGestionar).
 *
 * @property int $id
 * @property string $nombre Nombre del espacio compartido (familia, piso, equipo...).
 * @property string|null $descripcion Descripción del grupo o NULL si no es necesaria.
 * @property string $divisa Código ISO de divisa del grupo (ej: EUR, USD, GBP).
 * @property int $gestor_usuario_id Usuario responsable del grupo.
 * @property int|null $crea_usuario_id Usuario que ha creado el registro o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 * @property string|null $notas_admin Notas para los administradores o NULL.
 *
 * @property Usuario $creaUsuario
 * @property Cuenta[] $cuentas
 * @property Usuario $gestorUsuario
 * @property GrupoMiembro[] $gruposMiembros
 * @property Informe[] $informes
 * @property Meta[] $metas
 * @property Usuario $modiUsuario
 * @property Presupuesto[] $presupuestos
 * @property Transaccion[] $transacciones
 * @property Usuario[] $usuarios
 * @property UsuarioAviso[] $usuariosAvisos
 * @property Vencimiento[] $vencimientos
 */
class Grupo extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'grupos';
    }

    /**
     * Divisas que se ofrecen en el formulario.
     * @return array<string, string>
     */
    public static function getDivisas()
    {
        return [
            'EUR' => 'EUR - Euro',
            'USD' => 'USD - Dólar estadounidense',
            'GBP' => 'GBP - Libra esterlina',
            'MAD' => 'MAD - Dírham marroquí',
        ];
    }

    /**
     * Rellena automáticamente los campos de auditoría al crear y modificar.
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'createdAtAttribute' => 'crea_fecha',
                'updatedAtAttribute' => 'modi_fecha',
                'value' => new Expression('NOW()'),
            ],
            [
                'class' => BlameableBehavior::class,
                'createdByAttribute' => 'crea_usuario_id',
                'updatedByAttribute' => 'modi_usuario_id',
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['descripcion', 'notas_admin', '!crea_usuario_id', '!modi_usuario_id', '!modi_fecha'], 'default', 'value' => null],
            [['divisa'], 'default', 'value' => 'EUR'],
            [['nombre'], 'trim'],
            [['nombre', '!gestor_usuario_id'], 'required'],
            [['descripcion', 'notas_admin'], 'string'],
            // El prefijo ! valida el atributo pero NO deja cargarlo desde un formulario (asignación masiva).
            [['!gestor_usuario_id', '!crea_usuario_id', '!modi_usuario_id'], 'integer'],
            [['!crea_fecha', '!modi_fecha'], 'safe'],
            [['nombre'], 'string', 'max' => 100],
            [['divisa'], 'match', 'pattern' => '/^[A-Z]{3}$/', 'message' => 'La divisa debe ser un código de 3 letras en mayúsculas (ej: EUR).'],
            [['!crea_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['crea_usuario_id' => 'id']],
            [['!gestor_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['gestor_usuario_id' => 'id']],
            [['!modi_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['modi_usuario_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'nombre' => 'Nombre',
            'descripcion' => 'Descripción',
            'divisa' => 'Divisa',
            'gestor_usuario_id' => 'Responsable',
            'crea_usuario_id' => 'Creado por',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
            'notas_admin' => 'Notas de administración',
        ];
    }

    /**
     * Al crear el grupo, el responsable entra como miembro Gestor (G) y Activo (A).
     * Si no se puede guardar el miembro, se lanza una excepción para deshacer la transacción.
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert) {
            $miembro = new GrupoMiembro([
                'grupo_id' => $this->id,
                'usuario_id' => $this->gestor_usuario_id,
                'clase_permiso_id' => GrupoMiembro::PERMISO_GESTOR,
                'clase_estado_id' => GrupoMiembro::ESTADO_ACTIVO,
                'fecha_invitacion' => new Expression('NOW()'),
                'fecha_alta' => new Expression('NOW()'),
            ]);
            if (!$miembro->save()) {
                throw new \yii\base\Exception('No se pudo añadir al responsable como miembro del grupo.');
            }
        }
    }

    /**
     * Cuenta los datos que dependen del grupo. Un grupo con datos no se puede borrar:
     * si se borrara, esos datos se quedarían con grupo_id = NULL y parecerían personales.
     *
     * @return array<string, int> [descripción => número de filas], solo las que tienen datos.
     */
    public function contarDatosAsociados()
    {
        $relaciones = [
            'cuentas' => $this->getCuentas(),
            'movimientos' => $this->getTransacciones(),
            'presupuestos' => $this->getPresupuestos(),
            'metas' => $this->getMetas(),
            'vencimientos' => $this->getVencimientos(),
            'avisos' => $this->getUsuariosAvisos(),
            'informes' => $this->getInformes(),
        ];
        $datos = [];
        foreach ($relaciones as $nombre => $consulta) {
            $n = (int)$consulta->count();
            if ($n > 0) {
                $datos[$nombre] = $n;
            }
        }
        return $datos;
    }

    /* ---------- Permisos sobre este grupo (atajos de GrupoMiembro) ---------- */

    /** @return bool true si el usuario (o el conectado) es el responsable del grupo. */
    public function esResponsable($usuarioId = null)
    {
        if ($usuarioId === null) {
            $usuarioId = Yii::$app->user->isGuest ? null : Yii::$app->user->id;
        }
        return $usuarioId !== null && (int)$this->gestor_usuario_id === (int)$usuarioId;
    }

    /** @return bool L, C o G activo en este grupo. */
    public function puedeVerlo($usuarioId = null)
    {
        return GrupoMiembro::puedeVer($this->id, $usuarioId);
    }

    /** @return bool G activo en este grupo. */
    public function puedeGestionarlo($usuarioId = null)
    {
        return GrupoMiembro::puedeGestionar($this->id, $usuarioId);
    }

    /* ---------- Relaciones ---------- */

    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    public function getCuentas()
    {
        return $this->hasMany(Cuenta::class, ['grupo_id' => 'id']);
    }

    public function getGestorUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'gestor_usuario_id']);
    }

    public function getGruposMiembros()
    {
        return $this->hasMany(GrupoMiembro::class, ['grupo_id' => 'id']);
    }

    public function getInformes()
    {
        return $this->hasMany(Informe::class, ['grupo_id' => 'id']);
    }

    public function getMetas()
    {
        return $this->hasMany(Meta::class, ['grupo_id' => 'id']);
    }

    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }

    public function getPresupuestos()
    {
        return $this->hasMany(Presupuesto::class, ['grupo_id' => 'id']);
    }

    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['grupo_id' => 'id']);
    }

    public function getUsuarios()
    {
        return $this->hasMany(Usuario::class, ['id' => 'usuario_id'])->viaTable('grupos_miembros', ['grupo_id' => 'id']);
    }

    public function getUsuariosAvisos()
    {
        return $this->hasMany(UsuarioAviso::class, ['grupo_id' => 'id']);
    }

    public function getVencimientos()
    {
        return $this->hasMany(Vencimiento::class, ['grupo_id' => 'id']);
    }
}
