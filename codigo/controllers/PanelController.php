<?php

namespace app\controllers;

use Yii;
use app\models\Categoria;
use app\models\Cuenta;
use app\models\Grupo;
use app\models\GrupoMiembro;
use app\models\Presupuesto;
use app\models\ResumenFinanciero;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

/**
 * Panel de Flujo de Caja / Dashboard Financiero (W3 · C3 · T06).
 *
 * Consume exclusivamente el motor común ResumenFinanciero y los modelos de
 * Presupuesto, Cuenta, Categoria y GrupoMiembro.
 *
 * Regla obligatoria de monedas:
 *  - El ámbito "TODO" solo se habilita y calcula cuando todos los ámbitos del usuario
 *    (personal en EUR + grupos activos) comparten la misma divisa.
 *  - Si existen divisas distintas, bloquea la suma global y muestra un aviso claro
 *    para elegir un ámbito individual.
 */
class PanelController extends Controller
{
    public const AMBITO_PERSONAL = 'personal';

    public const PERIODO_MES = 'mes';
    public const PERIODO_3M = '3m';
    public const PERIODO_6M = '6m';
    public const PERIODO_ANIO = 'anio';
    public const PERIODO_HISTORICO = 'historico';

    /** Paleta de respaldo para categorías sin color propio definido. */
    private const PALETA_CATEGORIAS = [
        '#1F6F5C',
        '#2E86AB',
        '#E67E22',
        '#8E44AD',
        '#C0392B',
        '#16A085',
        '#D35400',
        '#34495E',
        '#27AE60',
        '#7F8C8D',
    ];

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Comprueba que la cuenta de usuario esté operativa antes de cargar el panel.
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (!Yii::$app->user->isGuest && !GrupoMiembro::cuentaOperativa((int) Yii::$app->user->id)) {
            throw new ForbiddenHttpException('Tu cuenta de usuario no está operativa para acceder al panel financiero.');
        }

        return true;
    }

    /**
     * Pantalla principal del dashboard financiero (/panel/index).
     *
     * @return string
     * @throws ForbiddenHttpException Si se intenta consultar un grupo no autorizado.
     */
    public function actionIndex(): string
    {
        $uid = (int) Yii::$app->user->id;

        // 1. Grupos activos del usuario (vía GrupoMiembro).
        $gruposIds = GrupoMiembro::idsGruposDelUsuario($uid, GrupoMiembro::PERMISO_LECTURA);
        $gruposActivos = $gruposIds !== []
            ? Grupo::find()->where(['id' => $gruposIds])->orderBy(['nombre' => SORT_ASC])->indexBy('id')->all()
            : [];

        // 2. Comprobación obligatoria de compatibilidad de monedas para la opción "TODO".
        // El ámbito personal opera en EUR; cada grupo aporta su divisa configurada.
        $divisas = ['EUR'];
        foreach ($gruposActivos as $grupo) {
            $div = strtoupper(trim((string) ($grupo->divisa ?: 'EUR')));
            if ($div !== '') {
                $divisas[] = $div;
            }
        }
        $divisasUnicas = array_values(array_unique($divisas));
        $todoCompatible = count($divisasUnicas) === 1;

        // 3. Resolver ámbito solicitado (?ambito=personal|todo|<grupo_id>).
        $ambitoParam = trim((string) $this->request->get('ambito', self::AMBITO_PERSONAL));
        if ($ambitoParam === '') {
            $ambitoParam = self::AMBITO_PERSONAL;
        }

        $ambitoSeleccionado = self::AMBITO_PERSONAL;
        $grupoIdMotor = null;
        $nombreAmbito = 'Personal';
        $divisaActual = 'EUR';
        $bloqueoTodoMonedas = false;

        if ($ambitoParam === ResumenFinanciero::TODO) {
            $ambitoSeleccionado = ResumenFinanciero::TODO;
            $nombreAmbito = 'Todo (personal y grupos)';
            if ($todoCompatible) {
                $grupoIdMotor = ResumenFinanciero::TODO;
                $divisaActual = $divisasUnicas[0];
            } else {
                // Bloqueo estricto: nunca se suman importes de divisas distintas.
                $bloqueoTodoMonedas = true;
            }
        } elseif ($ambitoParam !== self::AMBITO_PERSONAL) {
            if (filter_var($ambitoParam, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                $ambitoSeleccionado = self::AMBITO_PERSONAL;
            } else {
                $gid = (int) $ambitoParam;
                if (!isset($gruposActivos[$gid]) || !GrupoMiembro::puedeVer($gid, $uid)) {
                    throw new ForbiddenHttpException('No tienes permiso para consultar el panel de este grupo.');
                }
                $ambitoSeleccionado = (string) $gid;
                $grupoIdMotor = $gid;
                $nombreAmbito = 'Grupo: ' . $gruposActivos[$gid]->nombre;
                $divisaActual = strtoupper(trim((string) ($gruposActivos[$gid]->divisa ?: 'EUR')));
            }
        }

        // 4. Resolver periodo solicitado (?periodo=mes|3m|6m|anio|historico).
        $periodos = self::listaPeriodos();
        $periodoSeleccionado = (string) $this->request->get('periodo', self::PERIODO_MES);
        if (!isset($periodos[$periodoSeleccionado])) {
            $periodoSeleccionado = self::PERIODO_MES;
        }
        [$desde, $hasta, $etiquetaPeriodo] = $this->resolverRangoPeriodo($periodoSeleccionado);

        // Para la gráfica de evolución mensual, si el filtro es "mes" mostramos los últimos 6 meses
        // para aportar contexto temporal; en el resto de periodos se usa el rango elegido.
        if ($periodoSeleccionado === self::PERIODO_MES) {
            [$desdeEvolucion, $hastaEvolucion, $etiquetaEvolucion] = $this->resolverRangoPeriodo(self::PERIODO_6M);
        } else {
            $desdeEvolucion = $desde;
            $hastaEvolucion = $hasta;
            $etiquetaEvolucion = $etiquetaPeriodo;
        }

        // 5. Inicializar métricas (se calculan solo si no existe bloqueo por monedas en TODO).
        $saldoTotal = 0.0;
        $totalesPeriodo = ['ingresos' => 0.0, 'gastos' => 0.0, 'balance' => 0.0, 'movimientos' => 0];
        $totalesHistorico = ['ingresos' => 0.0, 'gastos' => 0.0, 'balance' => 0.0, 'movimientos' => 0];
        $tasaAhorro = null;
        $evolucionMensual = [];
        $gastosCategorias = [];
        $presupuestos = [];
        $numCuentasActivas = 0;

        if (!$bloqueoTodoMonedas) {
            $saldoTotal = ResumenFinanciero::saldoTotal($uid, $grupoIdMotor);
            $totalesPeriodo = ResumenFinanciero::totales($uid, $grupoIdMotor, $desde, $hasta);
            $totalesHistorico = ResumenFinanciero::totales($uid, $grupoIdMotor);
            $tasaAhorro = ResumenFinanciero::tasaAhorro($uid, $grupoIdMotor, $desde, $hasta);

            $evolucionRaw = ResumenFinanciero::totalesPorMes($uid, $grupoIdMotor, $desdeEvolucion, $hastaEvolucion);
            $evolucionMensual = $this->prepararEvolucionMensual($evolucionRaw);

            $gastosRaw = ResumenFinanciero::gastosPorCategoria($uid, $grupoIdMotor, $desde, $hasta);
            $gastosCategorias = $this->prepararGastosPorCategoria($gastosRaw);

            $presupuestos = $this->cargarPresupuestosVigentes($uid, $grupoIdMotor, $gruposIds);
            $numCuentasActivas = $this->contarCuentasActivas($uid, $grupoIdMotor, $gruposIds);
        }

        return $this->render('index', [
            'ambitoSeleccionado' => $ambitoSeleccionado,
            'nombreAmbito' => $nombreAmbito,
            'divisaActual' => $divisaActual,
            'gruposActivos' => $gruposActivos,
            'todoCompatible' => $todoCompatible,
            'divisasDetectadas' => $divisasUnicas,
            'bloqueoTodoMonedas' => $bloqueoTodoMonedas,
            'periodos' => $periodos,
            'periodoSeleccionado' => $periodoSeleccionado,
            'etiquetaPeriodo' => $etiquetaPeriodo,
            'etiquetaEvolucion' => $etiquetaEvolucion,
            'saldoTotal' => $saldoTotal,
            'totalesPeriodo' => $totalesPeriodo,
            'totalesHistorico' => $totalesHistorico,
            'tasaAhorro' => $tasaAhorro,
            'evolucionMensual' => $evolucionMensual,
            'gastosCategorias' => $gastosCategorias,
            'presupuestos' => $presupuestos,
            'numCuentasActivas' => $numCuentasActivas,
        ]);
    }

    /**
     * Etiquetas de los periodos disponibles en el filtro del panel.
     *
     * @return array<string, string>
     */
    public static function listaPeriodos(): array
    {
        return [
            self::PERIODO_MES => 'Este mes',
            self::PERIODO_3M => 'Últimos 3 meses',
            self::PERIODO_6M => 'Últimos 6 meses',
            self::PERIODO_ANIO => 'Este año',
            self::PERIODO_HISTORICO => 'Todo el histórico',
        ];
    }

    /**
     * Devuelve [desde, hasta, etiquetaDescriptiva] para el periodo elegido.
     *
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    protected function resolverRangoPeriodo(string $periodo): array
    {
        $hoy = new \DateTimeImmutable('today');

        switch ($periodo) {
            case self::PERIODO_3M:
                $desde = $hoy->modify('first day of -2 months')->format('Y-m-d');
                $hasta = $hoy->format('Y-m-t');
                return [$desde, $hasta, 'Últimos 3 meses'];

            case self::PERIODO_6M:
                $desde = $hoy->modify('first day of -5 months')->format('Y-m-d');
                $hasta = $hoy->format('Y-m-t');
                return [$desde, $hasta, 'Últimos 6 meses'];

            case self::PERIODO_ANIO:
                $anio = $hoy->format('Y');
                return [$anio . '-01-01', $anio . '-12-31', 'Año ' . $anio];

            case self::PERIODO_HISTORICO:
                return [null, null, 'Todo el histórico'];

            case self::PERIODO_MES:
            default:
                [$desde, $hasta] = ResumenFinanciero::rangoMes();
                return [$desde, $hasta, $this->formatearMesCorto($hoy->format('Y-m'))];
        }
    }

    /**
     * Enriquece los resultados de ResumenFinanciero::totalesPorMes() con etiquetas legibles en español.
     *
     * @param array<int, array<string, mixed>> $filas
     * @return array<int, array{mes: string, etiqueta: string, ingresos: float, gastos: float, balance: float}>
     */
    protected function prepararEvolucionMensual(array $filas): array
    {
        $resultado = [];
        foreach ($filas as $fila) {
            $mes = (string) $fila['mes'];
            $resultado[] = [
                'mes' => $mes,
                'etiqueta' => $this->formatearMesCorto($mes),
                'ingresos' => round((float) $fila['ingresos'], 2),
                'gastos' => round((float) $fila['gastos'], 2),
                'balance' => round((float) $fila['balance'], 2),
            ];
        }
        return $resultado;
    }

    /**
     * Enriquece ResumenFinanciero::gastosPorCategoria() con nombre, color y porcentaje.
     *
     * @param array<int, array{categoria_id: int, total: float}> $filas
     * @return array<int, array{categoria_id: int, nombre: string, color: string, total: float, porcentaje: float}>
     */
    protected function prepararGastosPorCategoria(array $filas): array
    {
        if ($filas === []) {
            return [];
        }

        $ids = array_column($filas, 'categoria_id');
        $categorias = Categoria::find()
            ->where(['id' => $ids])
            ->indexBy('id')
            ->all();

        $totalGlobal = 0.0;
        foreach ($filas as $fila) {
            $totalGlobal += (float) $fila['total'];
        }

        $paleta = self::PALETA_CATEGORIAS;
        $numColores = count($paleta);
        $resultado = [];

        foreach ($filas as $indice => $fila) {
            $cid = (int) $fila['categoria_id'];
            $cat = $categorias[$cid] ?? null;
            $color = ($cat && preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $cat->color))
                ? (string) $cat->color
                : $paleta[$indice % $numColores];

            $total = round((float) $fila['total'], 2);
            $resultado[] = [
                'categoria_id' => $cid,
                'nombre' => $cat ? $cat->nombre : ('Categoría #' . $cid),
                'color' => $color,
                'total' => $total,
                'porcentaje' => $totalGlobal > 0 ? round(($total / $totalGlobal) * 100, 1) : 0.0,
            ];
        }

        return $resultado;
    }

    /**
     * Carga los presupuestos activos y vigentes del ámbito seleccionado,
     * ordenados de mayor a menor porcentaje consumido para destacar los más críticos.
     *
     * @param int $usuarioId
     * @param int|string|null $grupoIdMotor
     * @param int[] $gruposIds
     * @return Presupuesto[]
     */
    protected function cargarPresupuestosVigentes(int $usuarioId, $grupoIdMotor, array $gruposIds): array
    {
        $query = Presupuesto::find()
            ->with(['categoria', 'grupo'])
            ->where(['activo' => 1]);

        if ($grupoIdMotor === null) {
            $query->andWhere(['usuario_id' => $usuarioId, 'grupo_id' => null]);
        } elseif ($grupoIdMotor === ResumenFinanciero::TODO) {
            $personal = ['usuario_id' => $usuarioId, 'grupo_id' => null];
            if ($gruposIds === []) {
                $query->andWhere($personal);
            } else {
                $query->andWhere(['or', $personal, ['grupo_id' => $gruposIds]]);
            }
        } else {
            $query->andWhere(['grupo_id' => (int) $grupoIdMotor]);
        }

        $vigentes = [];
        foreach ($query->all() as $presupuesto) {
            if ($presupuesto->estaVigente()) {
                $vigentes[] = $presupuesto;
            }
        }

        usort($vigentes, static function (Presupuesto $a, Presupuesto $b): int {
            return $b->getPorcentajeExacto() <=> $a->getPorcentajeExacto();
        });

        return $vigentes;
    }

    /**
     * Cuenta las cuentas activas disponibles en el ámbito seleccionado.
     *
     * @param int $usuarioId
     * @param int|string|null $grupoIdMotor
     * @param int[] $gruposIds
     * @return int
     */
    protected function contarCuentasActivas(int $usuarioId, $grupoIdMotor, array $gruposIds): int
    {
        $query = Cuenta::find()->where(['activa' => Cuenta::ACTIVA_SI]);

        if ($grupoIdMotor === null) {
            $query->andWhere(['usuario_id' => $usuarioId, 'grupo_id' => null]);
        } elseif ($grupoIdMotor === ResumenFinanciero::TODO) {
            $personal = ['usuario_id' => $usuarioId, 'grupo_id' => null];
            if ($gruposIds === []) {
                $query->andWhere($personal);
            } else {
                $query->andWhere(['or', $personal, ['grupo_id' => $gruposIds]]);
            }
        } else {
            $query->andWhere(['grupo_id' => (int) $grupoIdMotor]);
        }

        return (int) $query->count();
    }

    /** Convierte 'YYYY-MM' a una etiqueta corta en español (ej. '2026-12' => 'Dic 2026'). */
    protected function formatearMesCorto(string $mesYm): string
    {
        static $meses = [
            '01' => 'Ene',
            '02' => 'Feb',
            '03' => 'Mar',
            '04' => 'Abr',
            '05' => 'May',
            '06' => 'Jun',
            '07' => 'Jul',
            '08' => 'Ago',
            '09' => 'Sep',
            '10' => 'Oct',
            '11' => 'Nov',
            '12' => 'Dic',
        ];
        if (preg_match('/^(\d{4})-(\d{2})$/', $mesYm, $m)) {
            return ($meses[$m[2]] ?? $m[2]) . ' ' . $m[1];
        }
        return $mesYm;
    }
}
