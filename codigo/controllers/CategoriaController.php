<?php

namespace app\controllers;

use Yii;
use app\models\Categoria;
use app\models\CategoriaSearch;
use app\models\Presupuesto;
use app\models\Transaccion;
use app\models\Vencimiento;
use yii\db\IntegrityException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Mantenimiento de Categorías financieras (G2 · C2).
 * Solo para administradores del portal (admin) y del sistema (sysadmin, que hereda admin).
 */
class CategoriaController extends Controller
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
     * Listado de categorías con filtros.
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new CategoriaSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        // Números para las tarjetas de resumen de arriba.
        $resumen = [
            'gasto' => Categoria::find()->where(['clase_movimiento_id' => Categoria::CLASE_GASTO, 'categoria_id' => null])->count(),
            'ingreso' => Categoria::find()->where(['clase_movimiento_id' => Categoria::CLASE_INGRESO, 'categoria_id' => null])->count(),
            'subcategorias' => Categoria::find()->where(['not', ['categoria_id' => null]])->count(),
            'pendientes' => Categoria::find()->where(['revisada' => 0])->count(),
        ];

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'listaPadres' => self::listaPadres(),
            'resumen' => $resumen,
        ]);
    }

    /**
     * Detalle de una categoría.
     * @param int $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        return $this->render('view', [
            'model' => $model,
            // Cuántas cosas usan la categoría (se enseñan en tarjetas).
            'usos' => [
                'movimientos' => $model->getTransacciones()->count(),
                'presupuestos' => $model->getPresupuestos()->count(),
                'vencimientos' => $model->getVencimientos()->count(),
                'subcategorias' => $model->getHijas()->count(),
            ],
        ]);
    }

    /**
     * Alta de una categoría.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Categoria();
        $model->loadDefaultValues();

        if ($this->request->isPost && $model->load($this->request->post()) && $this->validarPadre($model) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Categoría creada correctamente.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
            'listaPadres' => self::listaPadres(),
        ]);
    }

    /**
     * Modificación de una categoría.
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post())
            && $this->validarPadre($model) && $this->validarCambioClase($model)) {
            $seDesactiva = $model->getOldAttribute('activa') && !$model->activa;
            if ($model->save()) {
                $mensaje = 'Categoría modificada correctamente.';
                if ($seDesactiva) {
                    // Sus presupuestos dejan de contar (y de generar alertas) hasta que se cambien de categoría.
                    $n = Presupuesto::updateAll(['activo' => 0], ['categoria_id' => $model->id, 'activo' => 1]);
                    if ($n > 0) {
                        $mensaje .= " Se han desactivado $n presupuesto(s) de esta categoría.";
                    }
                }
                Yii::$app->session->setFlash('success', $mensaje);
                return $this->redirect(['view', 'id' => $model->id]);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'listaPadres' => self::listaPadres($model->id),
        ]);
    }

    /**
     * Borrado de una categoría. Solo se puede borrar si no se usa en ningún sitio.
     * Se comprueba antes de borrar porque los vencimientos tienen la FK con SET NULL
     * y se quedarían sin categoría sin avisar (el resto son RESTRICT).
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $nombre = Html::encode($model->nombre);
        $usos = $this->usosDeCategoria($model);

        if (!empty($usos)) {
            Yii::$app->session->setFlash('error', 'No se puede eliminar "' . $nombre . '" porque tiene '
                . implode(', ', $usos) . '. Puedes desactivarla o unificarla con otra categoría.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        try {
            $model->delete();
            Yii::$app->session->setFlash('success', 'Categoría "' . $nombre . '" eliminada.');
        } catch (IntegrityException $e) {
            // Por si otro usuario la ha usado justo entre la comprobación y el borrado.
            Yii::$app->session->setFlash('error', 'No se puede eliminar "' . $nombre . '" porque está en uso.');
        }

        return $this->redirect(['index']);
    }

    /**
     * Proceso de unificación de categorías duplicadas:
     * pasa todo lo de la categoría "origen" a la categoría "destino" y borra la de origen.
     * @return string|\yii\web\Response
     */
    public function actionUnificar()
    {
        // Desde la ficha de una categoría se llega con ?origen=id para dejarla ya elegida.
        $origenId = $this->request->post('origen_id', $this->request->get('origen'));
        $destinoId = $this->request->post('destino_id');

        if ($this->request->isPost) {
            $origen = Categoria::findOne($origenId);
            $destino = Categoria::findOne($destinoId);
            $error = null;

            if ($origen === null || $destino === null) {
                $error = 'Selecciona las dos categorías.';
            } elseif ($origen->id == $destino->id) {
                $error = 'La categoría duplicada y la que se conserva no pueden ser la misma.';
            } elseif (!$destino->activa) {
                $error = 'La categoría que se conserva tiene que estar activa.';
            } elseif ($origen->clase_movimiento_id !== $destino->clase_movimiento_id) {
                $error = 'Solo se pueden unificar categorías del mismo tipo (las dos de ingreso o las dos de gasto).';
            } elseif ($destino->categoria_id !== null && $destino->categoria_id != $origen->id
                && $origen->getHijas()->andWhere(['<>', 'id', $destino->id])->exists()) {
                // Las hijas de la duplicada pasarían a colgar de una subcategoría: tercer nivel, no permitido.
                $error = 'La categoría duplicada tiene subcategorías, así que solo se puede unificar con una categoría principal.';
            }

            if ($error === null) {
                $transaction = Yii::$app->db->beginTransaction();
                try {
                    // Si la de destino era hija de la de origen, pasa a colgar del padre de la de origen.
                    if ($destino->categoria_id == $origen->id) {
                        $destino->categoria_id = $origen->categoria_id;
                        $destino->save(false, ['categoria_id']);
                    }

                    $nMov = Transaccion::updateAll(['categoria_id' => $destino->id], ['categoria_id' => $origen->id]);
                    $nPres = Presupuesto::updateAll(['categoria_id' => $destino->id], ['categoria_id' => $origen->id]);
                    $nVenc = Vencimiento::updateAll(['categoria_id' => $destino->id], ['categoria_id' => $origen->id]);
                    $nHijas = Categoria::updateAll(['categoria_id' => $destino->id], ['categoria_id' => $origen->id]);

                    $nombreOrigen = $origen->nombre;
                    $origen->delete();
                    $transaction->commit();

                    Yii::$app->session->setFlash('success', 'Categoría "' . Html::encode($nombreOrigen) . '" unificada en "'
                        . Html::encode($destino->nombre) . "\": "
                        . "$nMov movimientos, $nPres presupuestos, $nVenc vencimientos y $nHijas subcategorías trasladados.");
                    return $this->redirect(['view', 'id' => $destino->id]);
                } catch (\Throwable $e) {
                    $transaction->rollBack();
                    Yii::error($e->getMessage(), __METHOD__);
                    $error = 'No se ha podido unificar. No se ha cambiado nada.';
                }
            }

            Yii::$app->session->setFlash('error', $error);
        }

        return $this->render('unificar', [
            'listaCategorias' => ArrayHelper::map(
                Categoria::find()->orderBy(['clase_movimiento_id' => SORT_ASC, 'nombre' => SORT_ASC])->all(),
                'id',
                function ($c) {
                    return $c->nombre . ' (' . (Categoria::getClasesMovimiento()[$c->clase_movimiento_id] ?? $c->clase_movimiento_id) . ')'
                        . ($c->activa ? '' : ' - inactiva');
                }
            ),
            'origenId' => $origenId,
            'destinoId' => $destinoId,
        ]);
    }

    /**
     * Categorías que pueden ser padre: solo las principales (dos niveles como máximo).
     * @param int|null $excluirId categoría que se está editando (no puede ser su propia madre)
     * @return array id => nombre
     */
    public static function listaPadres($excluirId = null)
    {
        $query = Categoria::find()->where(['categoria_id' => null])->orderBy(['nombre' => SORT_ASC]);
        if ($excluirId !== null) {
            $query->andWhere(['<>', 'id', $excluirId]);
        }
        return ArrayHelper::map($query->all(), 'id', 'nombre');
    }

    /**
     * Comprueba que la jerarquía tenga como máximo dos niveles y que padre e hija sean del mismo tipo.
     * @param Categoria $model
     * @return bool
     */
    protected function validarPadre(Categoria $model)
    {
        if (empty($model->categoria_id)) {
            return true;
        }
        $padre = Categoria::findOne($model->categoria_id);
        if ($padre !== null && $padre->categoria_id !== null) {
            $model->addError('categoria_id', 'La categoría padre debe ser una categoría principal.');
        }
        if (!$model->isNewRecord && $model->getHijas()->exists()) {
            $model->addError('categoria_id', 'Esta categoría tiene subcategorías, así que no puede tener categoría padre.');
        }
        if ($padre !== null && $padre->clase_movimiento_id !== $model->clase_movimiento_id) {
            $model->addError('categoria_id', 'La categoría padre debe ser del mismo tipo (ingreso o gasto).');
        }
        return !$model->hasErrors();
    }

    /**
     * No deja cambiar una categoría de ingreso a gasto (o al revés) si ya se usa:
     * los movimientos, presupuestos y subcategorías que tiene quedarían con el tipo equivocado.
     * @param Categoria $model
     * @return bool
     */
    protected function validarCambioClase(Categoria $model)
    {
        if ($model->isNewRecord || !$model->isAttributeChanged('clase_movimiento_id', false)) {
            return true;
        }
        $usos = $this->usosDeCategoria($model);
        if (!empty($usos)) {
            $model->addError('clase_movimiento_id', 'No se puede cambiar el tipo porque la categoría ya tiene '
                . implode(', ', $usos) . '.');
        }
        return !$model->hasErrors();
    }

    /**
     * Lista de cosas que usan la categoría (para los mensajes de error).
     * @param Categoria $model
     * @return string[] vacío si no se usa en ningún sitio
     */
    protected function usosDeCategoria(Categoria $model)
    {
        $usos = [];
        $cuentas = [
            ['subcategoría', 'subcategorías', $model->getHijas()->count()],
            ['movimiento', 'movimientos', $model->getTransacciones()->count()],
            ['presupuesto', 'presupuestos', $model->getPresupuestos()->count()],
            ['vencimiento', 'vencimientos', $model->getVencimientos()->count()],
        ];
        foreach ($cuentas as [$singular, $plural, $n]) {
            if ($n > 0) {
                $usos[] = $n . ' ' . ($n == 1 ? $singular : $plural);
            }
        }
        return $usos;
    }

    /**
     * Busca una categoría por su id.
     * @param int $id
     * @return Categoria
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        if (($model = Categoria::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('La categoría solicitada no existe.');
    }
}
