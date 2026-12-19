<?php

namespace app\controllers;

use Yii;
use app\models\Configuracion;
use app\models\Etiqueta;
use app\models\EtiquetaSearch;
use app\models\Registro;
use app\models\TransaccionEtiqueta;
use yii\db\Expression;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Mantenimiento y unificación transaccional de Etiquetas temáticas (G3 · C3 · T07).
 *
 * Solo para administradores del portal (admin) y del sistema (sysadmin, que hereda admin),
 * siguiendo el mismo contrato de permisos que CategoriaController y ConsejoController.
 */
class EtiquetaController extends Controller
{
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
                        'roles' => ['admin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Listado de etiquetas con filtro por nombre y estado de revisión.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new EtiquetaSearch();
        $dataProvider = $searchModel->search(
            $this->request->queryParams,
            Configuracion::getEntero(Configuracion::PAGINACION, 10)
        );

        $ids = array_map(static function (Etiqueta $e): int {
            return (int) $e->id;
        }, $dataProvider->getModels());

        $usosPorEtiqueta = $this->contarUsosPorEtiqueta($ids);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'usosPorEtiqueta' => $usosPorEtiqueta,
        ]);
    }

    /**
     * Detalle de una etiqueta y recuento de movimientos asociados.
     *
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel((int) $id);
        $numUsos = (int) TransaccionEtiqueta::find()->where(['etiqueta_id' => $model->id])->count();

        return $this->render('view', [
            'model' => $model,
            'numUsos' => $numUsos,
        ]);
    }

    /**
     * Alta de una nueva etiqueta.
     *
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Etiqueta();
        $model->loadDefaultValues();
        $model->revisada = Etiqueta::REVISADA_SI;

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            $this->registrar('Etiqueta creada: #' . $model->id . ' "' . $model->nombre . '".');
            Yii::$app->session->setFlash('success', 'Etiqueta "' . Html::encode($model->nombre) . '" creada correctamente.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Modificación de una etiqueta existente.
     *
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel((int) $id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            $this->registrar('Etiqueta modificada: #' . $model->id . ' "' . $model->nombre . '".');
            Yii::$app->session->setFlash('success', 'Etiqueta "' . Html::encode($model->nombre) . '" modificada correctamente.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Borrado de una etiqueta por POST (las filas de transacciones_etiquetas se eliminan en cascada).
     *
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel((int) $id);
        $nombre = $model->nombre;
        $numUsos = (int) TransaccionEtiqueta::find()->where(['etiqueta_id' => $model->id])->count();

        if ($model->delete() !== false) {
            $this->registrar('Etiqueta eliminada: #' . (int) $id . ' "' . $nombre . '" (' . $numUsos . ' asociaciones retiradas).');
            Yii::$app->session->setFlash('success', 'Etiqueta "' . Html::encode($nombre) . '" eliminada.');
        } else {
            Yii::$app->session->setFlash('error', 'No se ha podido eliminar la etiqueta "' . Html::encode($nombre) . '".');
        }

        return $this->redirect(['index']);
    }

    /**
     * Unificación transaccional de etiquetas duplicadas (origen -> destino).
     *
     * Dentro de una transacción de base de datos:
     *  1. Impide unificar una etiqueta consigo misma y bloquea ambos registros.
     *  2. Elimina las relaciones duplicadas en transacciones_etiquetas cuando una transacción
     *     ya tenía la etiqueta destino, evitando conflictos con el índice único (transaccion_id, etiqueta_id).
     *  3. Reasigna las relaciones restantes de la etiqueta origen a la etiqueta destino.
     *  4. Elimina la etiqueta origen y confirma con commit() (rollBack() ante cualquier fallo).
     *
     * @return string|\yii\web\Response
     */
    public function actionUnificar()
    {
        $origenId = $this->request->isPost
            ? $this->request->post('origen_id')
            : $this->request->get('origen_id');
        $destinoId = $this->request->isPost
            ? $this->request->post('destino_id')
            : $this->request->get('destino_id');

        if ($this->request->isPost) {
            $origenInt = filter_var($origenId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $destinoInt = filter_var($destinoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $error = null;

            if ($origenInt === false || $destinoInt === false) {
                $error = 'Selecciona tanto la etiqueta duplicada (origen) como la etiqueta que se conserva (destino).';
            } elseif ((int) $origenInt === (int) $destinoInt) {
                $error = 'La etiqueta origen y la etiqueta destino no pueden ser la misma.';
            }

            if ($error === null) {
                $unificacionOk = false;
                $nombreOrigen = '';
                $nombreDestino = '';
                $destinoFinalId = 0;
                $reasignadas = 0;
                $duplicadas = 0;

                $transaction = Yii::$app->db->beginTransaction();
                try {
                    // Bloquear ambas filas en orden determinista para evitar bloqueos cruzados.
                    $idsBloqueo = [(int) $origenInt, (int) $destinoInt];
                    sort($idsBloqueo);
                    Yii::$app->db->createCommand(
                        'SELECT id FROM {{%etiquetas}} WHERE id IN (:id1, :id2) ORDER BY id ASC FOR UPDATE',
                        [':id1' => $idsBloqueo[0], ':id2' => $idsBloqueo[1]]
                    )->queryColumn();

                    $origen = Etiqueta::findOne((int) $origenInt);
                    $destino = Etiqueta::findOne((int) $destinoInt);

                    if ($origen === null || $destino === null) {
                        $transaction->rollBack();
                        $error = 'Alguna de las etiquetas seleccionadas ya no existe.';
                    } else {
                        // 1. Transacciones que ya tienen la etiqueta destino (evitar duplicados en índice único).
                        $transaccionesConDestino = TransaccionEtiqueta::find()
                            ->select('transaccion_id')
                            ->where(['etiqueta_id' => $destino->id])
                            ->column();

                        if ($transaccionesConDestino !== []) {
                            $duplicadas = TransaccionEtiqueta::deleteAll([
                                'etiqueta_id' => $origen->id,
                                'transaccion_id' => $transaccionesConDestino,
                            ]);
                        }

                        // 2. Reasignar el resto de filas de transacciones_etiquetas de origen a destino.
                        $reasignadas = TransaccionEtiqueta::updateAll(
                            ['etiqueta_id' => $destino->id],
                            ['etiqueta_id' => $origen->id]
                        );

                        // 3. Eliminar la etiqueta de origen.
                        $nombreOrigen = $origen->nombre;
                        $nombreDestino = $destino->nombre;
                        $destinoFinalId = (int) $destino->id;
                        if ($origen->delete() === false) {
                            throw new \RuntimeException('No se pudo eliminar la etiqueta de origen.');
                        }

                        $transaction->commit();
                        $unificacionOk = true;
                    }
                } catch (\Throwable $e) {
                    if ($transaction->isActive) {
                        $transaction->rollBack();
                    }
                    Yii::error('Error al unificar etiquetas: ' . $e->getMessage(), __METHOD__);
                    $error = 'No se ha podido completar la unificación. Se han revertido todos los cambios.';
                }

                if ($unificacionOk) {
                    $this->registrar(
                        'Etiqueta unificada: "' . $nombreOrigen . '" -> "' . $nombreDestino
                        . '" (' . $reasignadas . ' reasignadas, ' . $duplicadas . ' duplicadas descartadas).'
                    );

                    Yii::$app->session->setFlash(
                        'success',
                        'Etiqueta "' . Html::encode($nombreOrigen) . '" unificada en "' . Html::encode($nombreDestino) . '": '
                        . $reasignadas . ($reasignadas === 1 ? ' movimiento reasignado' : ' movimientos reasignados')
                        . ($duplicadas > 0
                            ? ' y ' . $duplicadas . ($duplicadas === 1 ? ' duplicado resuelto.' : ' duplicados resueltos.')
                            : '.')
                    );

                    return $this->redirect(['view', 'id' => $destinoFinalId]);
                }
            }

            if ($error !== null) {
                Yii::$app->session->setFlash('error', $error);
            }
        }

        return $this->render('unificar', [
            'listaEtiquetas' => $this->listaEtiquetasConUsos(),
            'origenId' => $origenId,
            'destinoId' => $destinoId,
        ]);
    }

    /**
     * Devuelve un mapa [etiqueta_id => num_transacciones] en una sola consulta agrupada.
     *
     * @param int[] $ids
     * @return array<int, int>
     */
    protected function contarUsosPorEtiqueta(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $filas = TransaccionEtiqueta::find()
            ->select(['etiqueta_id', 'total' => new Expression('COUNT(*)')])
            ->where(['etiqueta_id' => $ids])
            ->groupBy('etiqueta_id')
            ->asArray()
            ->all();

        $resultado = [];
        foreach ($filas as $fila) {
            $resultado[(int) $fila['etiqueta_id']] = (int) $fila['total'];
        }
        return $resultado;
    }

    /**
     * Lista de todas las etiquetas ordenadas alfabéticamente con su recuento de usos,
     * para los desplegables de la vista de unificación.
     *
     * @return array<int, string>
     */
    protected function listaEtiquetasConUsos(): array
    {
        $etiquetas = Etiqueta::find()->orderBy(['nombre' => SORT_ASC, 'id' => SORT_ASC])->all();
        $ids = array_map(static function (Etiqueta $e): int {
            return (int) $e->id;
        }, $etiquetas);
        $usos = $this->contarUsosPorEtiqueta($ids);

        $lista = [];
        foreach ($etiquetas as $etiqueta) {
            $n = $usos[(int) $etiqueta->id] ?? 0;
            $estado = $etiqueta->esRevisada() ? '' : ' · sin revisar';
            $lista[(int) $etiqueta->id] = $etiqueta->nombre
                . ' (' . $n . ($n === 1 ? ' movimiento' : ' movimientos') . $estado . ')';
        }
        return $lista;
    }

    /**
     * Busca una etiqueta por su ID o lanza 404.
     *
     * @param int $id
     * @return Etiqueta
     * @throws NotFoundHttpException
     */
    protected function findModel(int $id): Etiqueta
    {
        if (($model = Etiqueta::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('La etiqueta solicitada no existe.');
    }

    /** Registra un evento en el log del sistema sin interrumpir la operación si falla. */
    private function registrar(string $texto): void
    {
        try {
            if (Registro::registrar(Registro::CLASE_INFO, 'etiquetas', $texto)) {
                return;
            }
        } catch (\Throwable $e) {
            // Un fallo en el log no debe deshacer una operación ya confirmada.
        }
        Yii::error('No se pudo registrar en el log: ' . $texto, __METHOD__);
    }
}
