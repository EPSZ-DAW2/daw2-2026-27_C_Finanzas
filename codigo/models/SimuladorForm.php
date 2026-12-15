<?php

namespace app\models;

use yii\base\Model;

/**
 * Simulador público de presupuestos (G2 · C2).
 *
 * El visitante (sin registrarse) pone sus ingresos mensuales y qué porcentaje
 * quiere dedicar a cada categoría. Lo que sobra es el ahorro.
 * No se guarda nada en la base de datos: solo se valida y se calcula.
 *
 * Las recomendaciones siguen la regla 50/30/20, muy usada en educación financiera:
 *   - 50 % como máximo para necesidades (vivienda, alimentación, transporte).
 *   - 30 % como máximo para gastos personales (ocio y otros).
 *   - 20 % como mínimo para ahorro.
 */
class SimuladorForm extends Model
{
    public $ingresos;
    public $vivienda = 30;
    public $alimentacion = 12;
    public $transporte = 8;
    public $ocio = 15;
    public $otros = 15;

    /** Límites de la regla 50/30/20 (en %). */
    const MAX_NECESIDADES = 50;
    const MAX_PERSONALES = 30;
    const MIN_AHORRO = 20;
    /** La vivienda no debería pasar de este % de los ingresos. */
    const MAX_VIVIENDA = 35;

    /**
     * Categorías del reparto: atributo => [etiqueta, tipo].
     * El tipo indica en qué bloque de la regla 50/30/20 cuenta.
     * @return array
     */
    public static function categorias()
    {
        return [
            'vivienda' => ['Vivienda', 'necesidad'],
            'alimentacion' => ['Alimentación', 'necesidad'],
            'transporte' => ['Transporte', 'necesidad'],
            'ocio' => ['Ocio', 'personal'],
            'otros' => ['Otros gastos', 'personal'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        $porcentajes = array_keys(self::categorias());
        return [
            [['ingresos'], 'required', 'message' => 'Indica tus ingresos mensuales.'],
            [['ingresos'], 'number', 'min' => 1, 'max' => 1000000,
                'tooSmall' => 'Los ingresos tienen que ser mayores que 0.',
                'tooBig' => 'Los ingresos no pueden pasar de 1.000.000 €.'],
            [$porcentajes, 'required', 'message' => 'Pon un porcentaje (puede ser 0).'],
            [$porcentajes, 'number', 'min' => 0, 'max' => 100,
                'tooSmall' => 'El porcentaje no puede ser negativo.',
                'tooBig' => 'El porcentaje no puede pasar de 100.'],
            [['otros'], 'validarSuma', 'skipOnError' => true],
        ];
    }

    /**
     * La suma de los porcentajes no puede pasar del 100 % (no se puede gastar más de lo que se gana).
     * Se pone en "otros" (el último campo) para que el error salga al final del reparto.
     */
    public function validarSuma($attribute)
    {
        $suma = $this->getPorcentajeGastos();
        if ($suma > 100) {
            $this->addError($attribute, 'Entre todas las categorías suman un ' . self::formatearPct($suma)
                . ' %. No pueden pasar del 100 %.');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        $etiquetas = ['ingresos' => 'Ingresos mensuales (€)'];
        foreach (self::categorias() as $attr => $datos) {
            $etiquetas[$attr] = $datos[0] . ' (%)';
        }
        return $etiquetas;
    }

    // =====================================================================
    // Cálculos (solo tienen sentido después de validate()).
    // =====================================================================

    /** @return float % total dedicado a gastos */
    public function getPorcentajeGastos()
    {
        $suma = 0;
        foreach (array_keys(self::categorias()) as $attr) {
            $suma += (float)$this->$attr;
        }
        return round($suma, 2);
    }

    /** @return float % que queda para ahorro */
    public function getPorcentajeAhorro()
    {
        return round(100 - $this->getPorcentajeGastos(), 2);
    }

    /**
     * Suma de % por tipo ('necesidad' o 'personal').
     * @param string $tipo
     * @return float
     */
    public function getPorcentajeTipo($tipo)
    {
        $suma = 0;
        foreach (self::categorias() as $attr => $datos) {
            if ($datos[1] === $tipo) {
                $suma += (float)$this->$attr;
            }
        }
        return round($suma, 2);
    }

    /**
     * Euros al mes que corresponden a un porcentaje de los ingresos.
     * @param float $pct
     * @return float
     */
    public function importe($pct)
    {
        return round((float)$this->ingresos * $pct / 100, 2);
    }

    /**
     * Tabla del reparto: una fila por categoría más la del ahorro.
     * @return array [['nombre' => ..., 'pct' => ..., 'importe' => ...], ...]
     */
    public function getReparto()
    {
        $filas = [];
        foreach (self::categorias() as $attr => $datos) {
            $filas[] = ['nombre' => $datos[0], 'pct' => (float)$this->$attr, 'importe' => $this->importe((float)$this->$attr)];
        }
        $ahorro = $this->getPorcentajeAhorro();
        $filas[] = ['nombre' => 'Ahorro', 'pct' => $ahorro, 'importe' => $this->importe($ahorro)];
        return $filas;
    }

    /**
     * Comparación con la regla 50/30/20.
     * @return array [['nombre', 'actual', 'limite', 'tipo' => 'max'|'min', 'ok' => bool], ...]
     */
    public function getComparacionRegla()
    {
        $necesidades = $this->getPorcentajeTipo('necesidad');
        $personales = $this->getPorcentajeTipo('personal');
        $ahorro = $this->getPorcentajeAhorro();
        return [
            ['nombre' => 'Necesidades (vivienda, alimentación, transporte)', 'actual' => $necesidades,
                'limite' => self::MAX_NECESIDADES, 'tipo' => 'max', 'ok' => $necesidades <= self::MAX_NECESIDADES],
            ['nombre' => 'Gastos personales (ocio y otros)', 'actual' => $personales,
                'limite' => self::MAX_PERSONALES, 'tipo' => 'max', 'ok' => $personales <= self::MAX_PERSONALES],
            ['nombre' => 'Ahorro', 'actual' => $ahorro,
                'limite' => self::MIN_AHORRO, 'tipo' => 'min', 'ok' => $ahorro >= self::MIN_AHORRO],
        ];
    }

    /**
     * Recomendaciones de ahorro según el reparto.
     * @return array [['tipo' => 'success'|'warning'|'danger'|'info', 'texto' => ...], ...]
     */
    public function getRecomendaciones()
    {
        $r = [];
        $ahorro = $this->getPorcentajeAhorro();
        $necesidades = $this->getPorcentajeTipo('necesidad');
        $personales = $this->getPorcentajeTipo('personal');

        if ($ahorro <= 0) {
            $r[] = ['tipo' => 'danger', 'texto' => 'Con este reparto no te queda nada para ahorrar. '
                . 'Cualquier gasto imprevisto te obligaría a endeudarte.'];
        } elseif ($ahorro < self::MIN_AHORRO) {
            $falta = self::MIN_AHORRO - $ahorro;
            $r[] = ['tipo' => 'warning', 'texto' => 'Ahorras un ' . self::formatearPct($ahorro) . ' %. Para llegar al '
                . self::MIN_AHORRO . ' % recomendado tendrías que recortar ' . self::formatearEuros($this->importe($falta))
                . ' al mes en otras categorías.'];
        } else {
            $r[] = ['tipo' => 'success', 'texto' => '¡Bien! Ahorras un ' . self::formatearPct($ahorro) . ' % de tus ingresos ('
                . self::formatearEuros($this->importe($ahorro)) . ' al mes).'];
        }

        if ($necesidades > self::MAX_NECESIDADES) {
            $r[] = ['tipo' => 'warning', 'texto' => 'Las necesidades básicas se llevan un ' . self::formatearPct($necesidades)
                . ' % (lo recomendable es como máximo un ' . self::MAX_NECESIDADES . ' %). Revisa si puedes reducir algún gasto fijo.'];
        }
        if ((float)$this->vivienda > self::MAX_VIVIENDA) {
            $r[] = ['tipo' => 'warning', 'texto' => 'La vivienda supera el ' . self::MAX_VIVIENDA
                . ' % de tus ingresos. Es el gasto que más suele desequilibrar un presupuesto.'];
        }
        if ($personales > self::MAX_PERSONALES) {
            $r[] = ['tipo' => 'warning', 'texto' => 'El ocio y otros gastos suman un ' . self::formatearPct($personales)
                . ' % (recomendado: hasta un ' . self::MAX_PERSONALES . ' %). Es la parte más fácil de recortar.'];
        }

        if ($ahorro > 0) {
            $r[] = ['tipo' => 'info', 'texto' => 'Si mantienes este reparto, en un año ahorrarías '
                . self::formatearEuros($this->importe($ahorro) * 12) . '.'];
        }
        return $r;
    }

    /** @return string porcentaje con formato español, sin decimales si no hacen falta */
    public static function formatearPct($pct)
    {
        return (floor($pct) == $pct) ? number_format($pct, 0, ',', '.') : number_format($pct, 2, ',', '.');
    }

    /** @return string importe con formato español */
    public static function formatearEuros($importe)
    {
        return number_format($importe, 2, ',', '.') . ' €';
    }
}
