<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveQuery;
use yii\db\Expression;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;

/**
 * Motor común de cálculo financiero (C1). Base: borrador de Inass.
 * Consumidores: panel de C3 e informes de C4.
 *
 * Ámbito: null = personal; id = grupo autorizado; TODO = personal + grupos activos.
 * El usuario solicitado debe ser el usuario conectado y tener una cuenta operativa.
 * Los accesos administrativos globales requieren un circuito específico y auditable.
 * Las fechas Y-m-d son inclusivas. Los totales sin fechas no limitan el periodo.
 * Los importes se agregan en SQL (DECIMAL); se devuelven float por compatibilidad.
 */
class ResumenFinanciero
{
    public const TODO = 'todo';
    public const INGRESO = 'I';
    public const GASTO = 'G';

    /** Ingresos, gastos, balance y número de movimientos del periodo. */
    public static function totales($usuarioId, $grupoId = null, $desde = null, $hasta = null): array
    {
        $fila = self::consultaBase($usuarioId, $grupoId, $desde, $hasta)
            ->select(self::columnasTotales() + ['movimientos' => new Expression('COUNT(*)')])
            ->one();

        return self::formatearTotales($fila) + ['movimientos' => (int) $fila['movimientos']];
    }

    /** Evolución mensual ordenada; solo incluye meses con movimientos. */
    public static function totalesPorMes($usuarioId, $grupoId = null, $desde = null, $hasta = null): array
    {
        $filas = self::consultaBase($usuarioId, $grupoId, $desde, $hasta)
            ->select(['mes' => new Expression("DATE_FORMAT(fecha, '%Y-%m')")] + self::columnasTotales())
            ->groupBy('mes')
            ->orderBy(['mes' => SORT_ASC])
            ->all();

        return array_map(static function (array $fila): array {
            return ['mes' => $fila['mes']] + self::formatearTotales($fila);
        }, $filas);
    }

    /** Gastos por categoría directa, de mayor a menor importe. */
    public static function gastosPorCategoria($usuarioId, $grupoId = null, $desde = null, $hasta = null): array
    {
        $filas = self::consultaBase($usuarioId, $grupoId, $desde, $hasta)
            ->andWhere(['clase_movimiento_id' => self::GASTO])
            ->select(['categoria_id', 'total' => new Expression('SUM(importe)')])
            ->groupBy('categoria_id')
            ->orderBy(['total' => SORT_DESC, 'categoria_id' => SORT_ASC])
            ->all();

        return array_map(static function (array $fila): array {
            return ['categoria_id' => (int) $fila['categoria_id'], 'total' => (float) $fila['total']];
        }, $filas);
    }

    /**
     * Consulta de movimientos autorizados. No sustituir su filtro con where().
     * Los movimientos de cuentas inactivas conservan su valor histórico.
     * @throws ForbiddenHttpException Si el ámbito no está autorizado.
     * @throws BadRequestHttpException Si los identificadores o fechas son inválidos.
     */
    public static function consultaBase($usuarioId, $grupoId = null, $desde = null, $hasta = null): ActiveQuery
    {
        $ambito = self::resolverAmbito($usuarioId, $grupoId);
        $desde = self::validarFecha($desde);
        $hasta = self::validarFecha($hasta);
        if ($desde !== null && $hasta !== null && $desde > $hasta) {
            throw new BadRequestHttpException('La fecha inicial no puede superar a la final.');
        }

        $query = Transaccion::find()->asArray()->where(self::filtroAmbito($ambito));
        if ($desde !== null) {
            $query->andWhere(['>=', 'fecha', $desde]);
        }
        if ($hasta !== null) {
            $query->andWhere(['<=', 'fecha', $hasta]);
        }
        return $query;
    }

    /** Primer y último día del mes de una fecha (hoy por defecto). */
    public static function rangoMes($fecha = null): array
    {
        $fecha = self::validarFecha($fecha) ?? date('Y-m-d');
        $d = new \DateTimeImmutable($fecha);
        return [$d->format('Y-m-01'), $d->format('Y-m-t')];
    }

    /**
     * Saldo de una cuenta autorizada, activa o inactiva.
     * Saldo inicial + ingresos - gastos acumulados hasta $hasta (hoy por defecto).
     */
    public static function saldoCuenta($usuarioId, $cuentaId, $hasta = null): float
    {
        $cuentaId = self::validarId($cuentaId);
        $ambito = self::resolverAmbito($usuarioId, self::TODO);
        $fila = self::consultaSaldos($ambito, $hasta)
            ->andWhere(['c.id' => $cuentaId])
            ->one();
        if ((int) $fila['cuentas'] === 0) {
            throw new ForbiddenHttpException('La cuenta no existe o no está autorizada.');
        }
        return (float) $fila['saldo'];
    }

    /** Saldo de las cuentas del ámbito; por defecto, únicamente las activas. */
    public static function saldoTotal($usuarioId, $grupoId = null, $hasta = null, bool $soloActivas = true): float
    {
        $ambito = self::resolverAmbito($usuarioId, $grupoId);
        $query = self::consultaSaldos($ambito, $hasta);
        if ($soloActivas) {
            $query->andWhere(['c.activa' => 1]);
        }
        return (float) $query->scalar();
    }

    /** Ahorro neto sobre ingresos, en porcentaje; null si no hay ingresos. */
    public static function tasaAhorro($usuarioId, $grupoId = null, $desde = null, $hasta = null): ?float
    {
        $totales = self::totales($usuarioId, $grupoId, $desde, $hasta);
        return $totales['ingresos'] > 0
            ? round(100 * $totales['balance'] / $totales['ingresos'], 2)
            : null;
    }

    /** Agregación monetaria en SQL: no se resta ni se acumula dinero en float. */
    private static function columnasTotales(): array
    {
        return [
            'ingresos' => new Expression("COALESCE(SUM(CASE WHEN clase_movimiento_id = 'I' THEN importe ELSE 0 END), 0)"),
            'gastos' => new Expression("COALESCE(SUM(CASE WHEN clase_movimiento_id = 'G' THEN importe ELSE 0 END), 0)"),
            'balance' => self::expresionBalance(),
        ];
    }

    private static function expresionBalance(string $prefijo = ''): Expression
    {
        // El prefijo se define exclusivamente en este modelo, nunca desde una petición.
        return new Expression("COALESCE(SUM(CASE WHEN {$prefijo}clase_movimiento_id = 'I' THEN {$prefijo}importe WHEN {$prefijo}clase_movimiento_id = 'G' THEN -{$prefijo}importe ELSE 0 END), 0)");
    }

    private static function formatearTotales(array $fila): array
    {
        return [
            'ingresos' => (float) $fila['ingresos'],
            'gastos' => (float) $fila['gastos'],
            'balance' => (float) $fila['balance'],
        ];
    }

    /**
     * Una fila de saldo por cuenta antes de sumar: evita duplicar el saldo inicial.
     * La correspondencia de ámbito impide mezclar movimientos de otra cuenta/ámbito
     * aunque existan registros incoherentes. Las escrituras deben validarla en C2/C4.
     * No se presupone una fecha histórica de apertura distinta de la disponible.
     */
    private static function consultaSaldos(array $ambito, $hasta): ActiveQuery
    {
        $hasta = self::validarFecha($hasta) ?? date('Y-m-d');

        $movimientos = Transaccion::find()->alias('t')
            ->select(['cuenta_id' => 't.cuenta_id', 'balance' => self::expresionBalance('t.')])
            ->innerJoin(['a' => Cuenta::tableName()],
                'a.id = t.cuenta_id AND ((a.grupo_id IS NULL AND t.grupo_id IS NULL AND a.usuario_id = t.usuario_id) OR a.grupo_id = t.grupo_id)')
            ->where(self::filtroAmbito($ambito, 't.'))
            ->andWhere(['<=', 't.fecha', $hasta])
            ->groupBy('t.cuenta_id');

        return Cuenta::find()->alias('c')->asArray()
            ->select([
                'saldo' => new Expression('COALESCE(SUM(c.saldo_inicial + COALESCE(m.balance, 0)), 0)'),
                'cuentas' => new Expression('COUNT(c.id)'),
            ])
            ->leftJoin(['m' => $movimientos], 'm.cuenta_id = c.id')
            ->where(self::filtroAmbito($ambito, 'c.'));
    }

    /** Comprueba el actor, el estado global de su cuenta y la pertenencia al grupo. */
    private static function resolverAmbito($usuarioId, $grupoId): array
    {
        $usuarioId = self::validarId($usuarioId);
        if (!Yii::$app->has('user') || Yii::$app->user->isGuest
            || (int) Yii::$app->user->id !== $usuarioId) {
            throw new ForbiddenHttpException('No tienes permiso para consultar este usuario.');
        }
        if (!Usuario::find()->where(['id' => $usuarioId, 'confirmado' => 1, 'bloqueado' => 0])->exists()) {
            throw new ForbiddenHttpException('La cuenta no está operativa.');
        }

        if ($grupoId === null) {
            return ['usuario' => $usuarioId, 'personal' => true, 'grupos' => []];
        }
        if ($grupoId === self::TODO) {
            return ['usuario' => $usuarioId, 'personal' => true,
                'grupos' => GrupoMiembro::idsGruposDelUsuario($usuarioId)];
        }

        $grupoId = self::validarId($grupoId);
        if (!GrupoMiembro::puedeVer($grupoId, $usuarioId)) {
            throw new ForbiddenHttpException('No tienes permiso para consultar este grupo.');
        }
        return ['usuario' => $usuarioId, 'personal' => false, 'grupos' => [$grupoId]];
    }

    /** El propietario solo se filtra en el ámbito personal, no en el compartido. */
    private static function filtroAmbito(array $ambito, string $prefijo = ''): array
    {
        $personal = [$prefijo . 'usuario_id' => $ambito['usuario'], $prefijo . 'grupo_id' => null];
        $grupos = [$prefijo . 'grupo_id' => $ambito['grupos']];
        if (!$ambito['personal']) {
            return $grupos;
        }
        return $ambito['grupos'] === [] ? $personal : ['or', $personal, $grupos];
    }

    private static function validarId($id): int
    {
        if ((!is_int($id) && !is_string($id))
            || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new BadRequestHttpException('Identificador no válido.');
        }
        return (int) $id;
    }

    private static function validarFecha($fecha): ?string
    {
        if ($fecha === null) {
            return null;
        }
        if (!is_string($fecha) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $fecha)
            || (int) substr($fecha, 0, 4) < 1000) {
            throw new BadRequestHttpException('Fecha no válida. Usa el formato Y-m-d.');
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($d === false || $d->format('Y-m-d') !== $fecha) {
            throw new BadRequestHttpException('Fecha no válida.');
        }
        return $fecha;
    }
}
