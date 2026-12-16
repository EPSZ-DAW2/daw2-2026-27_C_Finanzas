<?php

namespace app\models;

use Yii;
use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * Modelo de la tabla "consejos" (G3/W3 · C3): artículos de educación financiera.
 *
 * Los campos de auditoría (crea_usuario_id, crea_fecha, modi_usuario_id, modi_fecha)
 * y la fecha de publicación NO son asignables desde formularios: no aparecen en rules()
 * y los rellenan los behaviors y beforeSave().
 *
 * @property int $id
 * @property string $titulo Título corto del consejo.
 * @property string $categoria Temática del consejo (ej: Ahorro, Presupuestos, Inversión, Deudas).
 * @property string|null $resumen Resumen breve para la portada o NULL.
 * @property string $contenido Texto completo del consejo.
 * @property int $visible Indicador de consejo visible en el portal público: 0=Borrador, 1=Visible.
 * @property string|null $fecha_publicacion Fecha y Hora de publicación o NULL.
 * @property int|null $crea_usuario_id Usuario autor del consejo o NULL.
 * @property string|null $crea_fecha Fecha y Hora de creación del registro.
 * @property int|null $modi_usuario_id Usuario que ha modificado el registro por última vez o NULL.
 * @property string|null $modi_fecha Fecha y Hora de la última modificación o NULL.
 *
 * @property Usuario $creaUsuario
 * @property Usuario $modiUsuario
 */
class Consejo extends \yii\db\ActiveRecord
{
    const VISIBLE_NO = 0;
    const VISIBLE_SI = 1;

    /** Temáticas sugeridas (el campo admite otras de hasta 50 caracteres). */
    const CATEGORIAS_SUGERIDAS = [
        'Ahorro',
        'Presupuestos',
        'Deudas',
        'Inversión',
        'Economía doméstica',
        'Finanzas compartidas',
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'consejos';
    }

    /**
     * Auditoría automática: autor/fecha de creación y de última modificación.
     * {@inheritdoc}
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
     * Solo los campos editoriales son asignables de forma masiva.
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['titulo', 'categoria', 'resumen', 'contenido'], 'trim'],
            [['resumen'], 'default', 'value' => null],
            [['categoria'], 'default', 'value' => 'Ahorro'],
            [['visible'], 'default', 'value' => self::VISIBLE_NO],
            [['titulo', 'categoria', 'contenido'], 'required'],
            [['resumen', 'contenido'], 'string'],
            [['resumen'], 'string', 'max' => 500],
            [['visible'], 'boolean'],
            [['titulo'], 'string', 'max' => 150],
            [['categoria'], 'string', 'max' => 50],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'titulo' => 'Título',
            'categoria' => 'Temática',
            'resumen' => 'Resumen',
            'contenido' => 'Contenido',
            'visible' => 'Publicado en el portal',
            'fecha_publicacion' => 'Fecha de publicación',
            'crea_usuario_id' => 'Autor',
            'crea_fecha' => 'Fecha de creación',
            'modi_usuario_id' => 'Modificado por',
            'modi_fecha' => 'Fecha de modificación',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeHints()
    {
        return [
            'resumen' => 'Texto breve (máximo 500 caracteres) que se muestra en la portada y en el listado público.',
            'contenido' => 'Texto completo del consejo. Los saltos de línea se respetan; no se admite HTML.',
            'visible' => 'Si no se marca, el consejo queda como borrador y no lo ven los visitantes.',
        ];
    }

    /**
     * La fecha de publicación se fija automáticamente la primera vez que el consejo se publica.
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ((int) $this->visible === self::VISIBLE_SI && empty($this->fecha_publicacion)) {
            $this->fecha_publicacion = new Expression('NOW()');
        }
        return true;
    }

    /**
     * Recarga los valores calculados por la BD (NOW()) para mostrarlos tras guardar.
     * {@inheritdoc}
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        $this->refresh();
    }

    /**
     * Consulta de consejos visibles para el público: publicados y con fecha ya alcanzada.
     * Debe usarse en toda la parte pública (listado, detalle y portada).
     */
    public static function findPublicos(): ActiveQuery
    {
        return static::find()
            ->andWhere(['visible' => self::VISIBLE_SI])
            ->andWhere(['or',
                ['fecha_publicacion' => null],
                ['<=', 'fecha_publicacion', new Expression('NOW()')],
            ]);
    }

    /**
     * Temáticas para desplegables y filtros: sugeridas + las ya usadas.
     * @param bool $soloPublicas limitar a las temáticas de consejos visibles
     * @return array<string, string>
     */
    public static function listaCategorias(bool $soloPublicas = false): array
    {
        $query = $soloPublicas ? static::findPublicos() : static::find();
        $usadas = $query->select('categoria')->distinct()->column();
        $lista = $soloPublicas ? $usadas : array_merge(self::CATEGORIAS_SUGERIDAS, $usadas);
        $lista = array_values(array_unique(array_filter(array_map('strval', $lista), 'strlen')));
        sort($lista, SORT_NATURAL | SORT_FLAG_CASE);
        return array_combine($lista, $lista);
    }

    /** Texto breve para tarjetas: el resumen o, si no hay, el inicio del contenido. */
    public function getExtracto(int $longitud = 160): string
    {
        $texto = trim((string) ($this->resumen ?: $this->contenido));
        return \yii\helpers\StringHelper::truncate($texto, $longitud);
    }

    /** Nombre visible del autor o un guion si se borró el usuario. */
    public function getNombreAutor(): string
    {
        return $this->creaUsuario ? $this->creaUsuario->nick : '—';
    }

    /**
     * Gets query for [[CreaUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCreaUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'crea_usuario_id']);
    }

    /**
     * Gets query for [[ModiUsuario]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getModiUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'modi_usuario_id']);
    }
}
