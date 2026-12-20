<?php

namespace app\models;

use Yii;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;

/**
 * Modelo de la tabla "etiquetas" (G3 · C3 · T07): etiquetas temáticas transversales para movimientos.
 *
 * @property int $id
 * @property string $nombre Texto de la etiqueta (ej: viaje, regalo...).
 * @property string|null $color Color de etiqueta en formato #RRGGBB.
 * @property string|null $descripcion Texto adicional que describe la etiqueta o NULL.
 * @property int $revisada Indicador de etiqueta aceptada por los administradores: 0=No, 1=Si.
 *
 * @property TransaccionEtiqueta[] $transaccionesEtiquetas
 * @property Transaccion[] $transacciones
 */
class Etiqueta extends \yii\db\ActiveRecord
{
    const REVISADA_NO = 0;
    const REVISADA_SI = 1;
    const COLOR_DEFECTO = '#6c757d';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'etiquetas';
    }

    /**
     * Lista fija de estados de revisión para filtros y desplegables.
     *
     * @return array<int, string>
     */
    public static function getEstadosRevisada(): array
    {
        return [
            self::REVISADA_SI => 'Sí',
            self::REVISADA_NO => 'No',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['nombre', 'color', 'descripcion'], 'trim'],
            [['descripcion'], 'default', 'value' => null],
            [['color'], 'default', 'value' => self::COLOR_DEFECTO],
            [['revisada'], 'default', 'value' => self::REVISADA_NO],
            [['nombre'], 'required'],
            [['descripcion'], 'string'],
            [['revisada'], 'boolean'],
            [['nombre'], 'string', 'max' => 25],
            [['color'], 'string', 'max' => 7],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/', 'message' => 'El color debe tener el formato #RRGGBB.'],
            [['nombre'], 'unique', 'message' => 'Ya existe una etiqueta con ese nombre.'],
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
            'color' => 'Color',
            'descripcion' => 'Descripción',
            'revisada' => 'Revisada',
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeHints()
    {
        return [
            'nombre' => 'Nombre corto y único (máximo 25 caracteres), por ejemplo: viaje, deducible, urgente.',
            'color' => 'Color de la insignia mostrada junto a los movimientos.',
            'revisada' => 'Solo las etiquetas revisadas aparecen disponibles por defecto al crear movimientos.',
        ];
    }

    /* ======================================================================
     * CONTRATO DE SELECCIÓN Y ASOCIACIÓN PARA MOVIMIENTOS (C2 / Ayoub)
     * ====================================================================== */

    /**
     * Consulta reutilizable de etiquetas disponibles para formularios de movimientos.
     *
     * Si $soloRevisadas es true (valor por defecto), incluye únicamente etiquetas revisadas
     * más las indicadas en $incluirIds (para no perder etiquetas ya asociadas al editar un movimiento).
     *
     * @param bool $soloRevisadas true = solo revisadas (salvo $incluirIds); false = todas.
     * @param int[] $incluirIds IDs adicionales a incluir aunque no estén revisadas.
     * @return ActiveQuery
     */
    public static function consultaDisponibles(bool $soloRevisadas = true, array $incluirIds = []): ActiveQuery
    {
        $query = static::find();
        if ($soloRevisadas) {
            $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $incluirIds), static function (int $id): bool {
                return $id > 0;
            })));
            if ($idsLimpios !== []) {
                $query->where(['or', ['revisada' => self::REVISADA_SI], ['id' => $idsLimpios]]);
            } else {
                $query->where(['revisada' => self::REVISADA_SI]);
            }
        }
        return $query->orderBy(['nombre' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Contrato para formularios de movimientos (dropDownList / checkboxList).
     * Devuelve un mapa [id => nombre] de etiquetas disponibles ordenadas alfabéticamente.
     *
     * Uso habitual:
     *  - Alta de movimiento:    Etiqueta::listaDisponibles()
     *  - Edición de movimiento: Etiqueta::listaDisponibles(true, $idsActualesDelMovimiento)
     *  - Administración/filtro: Etiqueta::listaDisponibles(false)
     *
     * @param bool $soloRevisadas true = solo etiquetas revisadas (+ $incluirIds); false = todas.
     * @param int[] $incluirIds IDs de etiquetas ya asociadas a conservar en la selección.
     * @return array<int, string> Mapa [etiqueta_id => nombre] listo para formularios.
     */
    public static function listaDisponibles(bool $soloRevisadas = true, array $incluirIds = []): array
    {
        return ArrayHelper::map(
            static::consultaDisponibles($soloRevisadas, $incluirIds)->all(),
            'id',
            'nombre'
        );
    }

    /**
     * Asocia y sincroniza un conjunto de etiquetas a una transacción existente
     * evitando duplicados (elimina solo las retiradas e inserta solo las nuevas).
     *
     * Debe invocarse dentro de una transacción de base de datos activa si forma parte
     * del guardado atómico de un movimiento.
     *
     * @param int $transaccionId ID de la transacción guardada.
     * @param int[] $etiquetaIds IDs de etiquetas a dejar asociadas.
     * @return bool true si la sincronización finalizó correctamente.
     */
    public static function sincronizarEnTransaccion(int $transaccionId, array $etiquetaIds): bool
    {
        $idsNuevos = array_values(array_unique(array_filter(array_map('intval', $etiquetaIds), static function (int $id): bool {
            return $id > 0;
        })));

        $actuales = array_map(
            'intval',
            TransaccionEtiqueta::find()
                ->select('etiqueta_id')
                ->where(['transaccion_id' => $transaccionId])
                ->column()
        );

        $aEliminar = array_values(array_diff($actuales, $idsNuevos));
        $aInsertar = array_values(array_diff($idsNuevos, $actuales));

        if ($aEliminar !== []) {
            TransaccionEtiqueta::deleteAll([
                'transaccion_id' => $transaccionId,
                'etiqueta_id' => $aEliminar,
            ]);
        }

        foreach ($aInsertar as $etiquetaId) {
            $enlace = new TransaccionEtiqueta();
            $enlace->transaccion_id = $transaccionId;
            $enlace->etiqueta_id = $etiquetaId;
            if (!$enlace->save()) {
                return false;
            }
        }

        return true;
    }

    /* ======================================================================
     * UTILIDADES DE DOMINIO
     * ====================================================================== */

    /** Indica si la etiqueta está aceptada/revisada por administración. */
    public function esRevisada(): bool
    {
        return (int) $this->revisada === self::REVISADA_SI;
    }

    /** Devuelve un color hexadecimal válido (#RRGGBB) listo para pintar insignias. */
    public function getColorSeguro(): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $this->color)
            ? (string) $this->color
            : self::COLOR_DEFECTO;
    }

    /* ======================================================================
     * RELACIONES
     * ====================================================================== */

    /**
     * Gets query for [[TransaccionesEtiquetas]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransaccionesEtiquetas()
    {
        return $this->hasMany(TransaccionEtiqueta::class, ['etiqueta_id' => 'id']);
    }

    /**
     * Transacciones que tienen esta etiqueta (a través de transacciones_etiquetas).
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransacciones()
    {
        return $this->hasMany(Transaccion::class, ['id' => 'transaccion_id'])
            ->viaTable('transacciones_etiquetas', ['etiqueta_id' => 'id']);
    }
}
