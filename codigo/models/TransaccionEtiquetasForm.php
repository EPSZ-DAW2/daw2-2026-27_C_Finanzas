<?php

namespace app\models;

use yii\base\Model;
use yii\helpers\ArrayHelper;

/**
 * Gestiona la selección y asociación de etiquetas
 * de una transacción.
 */
class TransaccionEtiquetasForm extends Model
{
    public $etiquetaIds = [];

    private $movimiento;
    private $idsOriginales = [];

    /**
     * Reglas de validación.
     */
    public function rules()
    {
        return [
            [['etiquetaIds'], 'validarEtiquetas',
                'skipOnEmpty' => false],
        ];
    }

    /**
     * Etiquetas visibles del formulario.
     */
    public function attributeLabels()
    {
        return [
            'etiquetaIds' => 'Etiquetas',
        ];
    }

    /**
     * Prepara el formulario y recupera las etiquetas
     * que ya tiene asociadas el movimiento.
     */
    public function preparar(Transaccion $movimiento)
    {
        $this->movimiento = $movimiento;

        $this->idsOriginales = [];

        if (!$movimiento->isNewRecord) {

            $this->idsOriginales = array_map(
                'intval',
                $movimiento->getTransaccionesEtiquetas()
                    ->select('etiqueta_id')
                    ->column()
            );
        }

        $this->etiquetaIds = $this->idsOriginales;
    }

    /**
     * Consulta de etiquetas disponibles.
     *
     * Permite seleccionar etiquetas revisadas y conservar
     * las que ya estaban asociadas al movimiento.
     */
    private function consultaPermitidas()
    {
        return Etiqueta::find()
            ->where([
                'or',
                ['revisada' => 1],
                ['id' => $this->idsOriginales],
            ]);
    }

    /**
     * Obtiene las opciones para el formulario.
     */
    public function getOpciones()
    {
        return ArrayHelper::map(
            $this->consultaPermitidas()
                ->orderBy(['nombre' => SORT_ASC])
                ->all(),
            'id',
            'nombre'
        );
    }

    /**
     * Valida los identificadores recibidos.
     */
    public function validarEtiquetas($attribute, $params)
    {
        // Una selección vacía es válida.
        if ($this->etiquetaIds === '') {
            $this->etiquetaIds = [];
        }

        if (!is_array($this->etiquetaIds)) {

            $this->addError(
                $attribute,
                'La selección de etiquetas no es válida.'
            );

            $this->etiquetaIds = $this->idsOriginales;

            return;
        }

        $ids = [];

        foreach ($this->etiquetaIds as $valor) {

            if (!is_string($valor) && !is_int($valor)) {

                $this->addError(
                    $attribute,
                    'Identificador de etiqueta incorrecto.'
                );

                $this->etiquetaIds = $this->idsOriginales;

                return;
            }

            $id = filter_var(
                $valor,
                FILTER_VALIDATE_INT
            );

            if ($id === false || $id <= 0) {

                $this->addError(
                    $attribute,
                    'Identificador de etiqueta incorrecto.'
                );

                $this->etiquetaIds = $this->idsOriginales;

                return;
            }

            $ids[] = $id;
        }

        // Evitar identificadores duplicados.
        $ids = array_values(array_unique($ids));

        if (!empty($ids)) {

            $permitidas = array_map(
                'intval',
                $this->consultaPermitidas()
                    ->andWhere(['id' => $ids])
                    ->select('id')
                    ->column()
            );

            if (!empty(array_diff($ids, $permitidas))) {

                $this->addError(
                    $attribute,
                    'Alguna etiqueta no existe o no está disponible.'
                );

                $this->etiquetaIds = $this->idsOriginales;

                return;
            }
        }

        $this->etiquetaIds = $ids;
    }

    /**
     * Sincroniza las asociaciones de etiquetas.
     *
     * Debe ejecutarse dentro de la misma transacción
     * de base de datos que guarda el movimiento.
     */
    public function sincronizar()
    {
        if ($this->movimiento === null
            || $this->movimiento->isNewRecord) {

            throw new \LogicException(
                'El movimiento debe estar guardado.'
            );
        }

        $transaction = Transaccion::getDb()->getTransaction();

        if ($transaction === null || !$transaction->isActive) {

            throw new \LogicException(
                'Se necesita una transacción de base de datos activa.'
            );
        }

        if (!$this->validate()) {
            return false;
        }

        $transaccionId = (int) $this->movimiento->id;

        $actuales = array_map(
            'intval',
            TransaccionEtiqueta::find()
                ->where(['transaccion_id' => $transaccionId])
                ->select('etiqueta_id')
                ->column()
        );

        $eliminar = array_diff(
            $actuales,
            $this->etiquetaIds
        );

        $anadir = array_diff(
            $this->etiquetaIds,
            $actuales
        );

        // Eliminar únicamente las asociaciones retiradas.
        if (!empty($eliminar)) {

            TransaccionEtiqueta::deleteAll([
                'transaccion_id' => $transaccionId,
                'etiqueta_id' => array_values($eliminar),
            ]);
        }

        // Crear únicamente las asociaciones nuevas.
        foreach ($anadir as $etiquetaId) {

            $asociacion = new TransaccionEtiqueta();

            $asociacion->transaccion_id = $transaccionId;
            $asociacion->etiqueta_id = $etiquetaId;

            if (!$asociacion->save()) {

                $this->addError(
                    'etiquetaIds',
                    'No se ha podido asociar una etiqueta.'
                );

                return false;
            }
        }

        return true;
    }
}