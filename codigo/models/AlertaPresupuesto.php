<?php

declare(strict_types=1);

namespace app\models;

use yii\db\Transaction;

/**
 * Disparador común C1. Invocar exclusivamente desde código de servidor
 * después de confirmar el alta o modificación de una transacción autorizada.
 * No exponer como acción pública ni aceptar atributos anteriores desde POST.
 */
class AlertaPresupuesto
{
    /**
     * @param Transaccion $movimiento Transacción guardada y confirmada.
     * @param array|null $anteriores Atributos originales de BD antes de editar.
     * @return int Número de avisos nuevos guardados.
     * @throws \Throwable Si falla la evaluación; el movimiento ya está confirmado.
     */
    public static function evaluar(Transaccion $movimiento, ?array $anteriores = null): int
    {
        $db = Presupuesto::getDb();
        if ($db->getTransaction() !== null) {
            throw new \LogicException('Evaluar alertas después del commit financiero.');
        }
        if ($movimiento->getIsNewRecord() || !$movimiento->id) {
            throw new \InvalidArgumentException('La transacción debe estar guardada.');
        }

        // READ COMMITTED permite ver los avisos escritos por otra evaluación
        // que haya terminado mientras esperábamos el bloqueo del presupuesto.
        $tx = $db->beginTransaction(Transaction::READ_COMMITTED);
        try {
            $actual = Transaccion::findOne($movimiento->id);
            if ($actual === null) {
                throw new \RuntimeException('La transacción ya no existe.');
            }
            $afectados = [];
            foreach ([$actual->getAttributes(), $anteriores] as $datos) {
                if ($datos === null || ($datos['clase_movimiento_id'] ?? null) !== Categoria::CLASE_GASTO) {
                    continue;
                }
                $fecha = (string) $datos['fecha'];
                $categoria = Categoria::findOne((int) $datos['categoria_id']);
                if ($categoria === null) {
                    continue;
                }
                $categorias = [(int) $categoria->id];
                if ($categoria->categoria_id !== null) {
                    $categorias[] = (int) $categoria->categoria_id;
                }
                $q = Presupuesto::find()->select('id')->where([
                    'activo' => 1, 'categoria_id' => $categorias,
                ])->andWhere(['<=', 'fecha_inicio', $fecha])
                    ->andWhere(['or', ['fecha_fin' => null], ['>=', 'fecha_fin', $fecha]]);
                $q->andWhere($datos['grupo_id'] === null
                    ? ['usuario_id' => (int) $datos['usuario_id'], 'grupo_id' => null]
                    : ['grupo_id' => (int) $datos['grupo_id']]);
                foreach ($q->column() as $id) {
                    $afectados[(int) $id][] = $datos;
                }
            }

            // Orden estable para reducir interbloqueos entre evaluaciones.
            ksort($afectados, SORT_NUMERIC);
            $creados = 0;
            foreach ($afectados as $id => $movimientos) {
                $bloqueado = $db->createCommand(
                    'SELECT id FROM {{%presupuestos}} WHERE id = :id FOR UPDATE',
                    [':id' => $id]
                )->queryScalar();
                if ($bloqueado === false) {
                    continue;
                }
                foreach ($movimientos as $datos) {
                    // Instancia nueva: no reutilizar la caché de consumo de C2.
                    $p = Presupuesto::findOne($id);
                    $fecha = (string) $datos['fecha'];
                    if ($p === null || !$p->estaVigente($fecha)
                        || !in_array((int) $datos['categoria_id'], $p->getIdsCategorias(), true)
                        || !self::mismoAmbito($p, $datos)) {
                        continue;
                    }
                    $estado = $p->getEstadoConsumo($fecha);
                    if (!in_array($estado, ['aviso', 'superado'], true)) {
                        continue;
                    }
                    $creados += self::notificar($p, $fecha, $estado);
                }
            }
            $tx->commit();
            return $creados;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            throw $e;
        }
    }

    private static function mismoAmbito(Presupuesto $p, array $datos): bool
    {
        if ($p->grupo_id === null) {
            return $datos['grupo_id'] === null
                && (int) $p->usuario_id === (int) $datos['usuario_id'];
        }
        return $datos['grupo_id'] !== null && (int) $p->grupo_id === (int) $datos['grupo_id'];
    }

    /** Identificador estable del periodo natural, aunque cambie la vigencia. */
    private static function periodo(Presupuesto $p, string $fecha): string
    {
        $d = new \DateTimeImmutable($fecha);
        switch ($p->clase_periodo_id) {
            case Presupuesto::PERIODO_SEMANAL:
                return $d->format('o-\\WW');
            case Presupuesto::PERIODO_ANUAL:
                return $d->format('Y');
            default:
                return $d->format('Y-m');
        }
    }

    private static function destinatarios(Presupuesto $p): array
    {
        $q = Usuario::find()->alias('u')->select('u.id')
            ->where(['u.confirmado' => 1, 'u.bloqueado' => 0]);
        if ($p->grupo_id === null) {
            $q->andWhere(['u.id' => $p->usuario_id]);
        } else {
            $q->innerJoin(['gm' => GrupoMiembro::tableName()], 'gm.usuario_id = u.id')
                ->andWhere([
                    'gm.grupo_id' => $p->grupo_id,
                    'gm.clase_estado_id' => GrupoMiembro::ESTADO_ACTIVO,
                    'gm.clase_permiso_id' => [GrupoMiembro::PERMISO_LECTURA,
                        GrupoMiembro::PERMISO_COLABORADOR, GrupoMiembro::PERMISO_GESTOR],
                ]);
        }
        return array_map('intval', $q->distinct()->column());
    }

    private static function notificar(Presupuesto $p, string $fecha, string $estado): int
    {
        $periodo = self::periodo($p, $fecha);
        $titulo = ($estado === 'superado' ? 'Límite de presupuesto alcanzado' : 'Aviso de presupuesto')
            . ' [' . $periodo . ']';
        [$desde, $hasta] = $p->getRangoPeriodo($fecha);
        $texto = sprintf(
            'Presupuesto #%d. Periodo: %s a %s. Consumo: %s EUR de %s EUR (%s%%).',
            $p->id, $desde, $hasta,
            number_format($p->getGastado($fecha), 2, ',', '.'),
            number_format((float) $p->importe_limite, 2, ',', '.'),
            number_format($p->getPorcentajeExacto($fecha), 2, ',', '.')
        );
        $creados = 0;
        foreach (self::destinatarios($p) as $uid) {
            $clave = [
                'clase_aviso_id' => UsuarioAviso::CLASE_PRESUPUESTO,
                'presupuesto_id' => $p->id,
                'destino_usuario_id' => $uid,
                'titulo' => $titulo,
            ];
            if (UsuarioAviso::find()->where($clave)->exists()) {
                continue;
            }
            // Compatibilidad con el aviso inicial de advertencia. Su fecha
            // de creación es la única referencia temporal disponible.
            if ($estado === 'aviso') {
                $legado = $clave;
                $legado['titulo'] = 'Te acercas a tu límite';
                $d = new \DateTimeImmutable($fecha);
                switch ($p->clase_periodo_id) {
                    case Presupuesto::PERIODO_SEMANAL:
                        $inicio = $d->modify('monday this week');
                        $fin = $inicio->modify('+7 days');
                        break;
                    case Presupuesto::PERIODO_ANUAL:
                        $inicio = $d->setDate((int) $d->format('Y'), 1, 1);
                        $fin = $inicio->modify('+1 year');
                        break;
                    default:
                        $inicio = $d->modify('first day of this month');
                        $fin = $inicio->modify('+1 month');
                }
                if (UsuarioAviso::find()->where($legado)
                    ->andWhere(['grupo_id' => $p->grupo_id, 'origen_usuario_id' => null])
                    ->andWhere(['>=', 'fecha_aviso', $inicio->format('Y-m-d 00:00:00')])
                    ->andWhere(['<', 'fecha_aviso', $fin->format('Y-m-d 00:00:00')])
                    ->exists()) {
                    continue;
                }
            }
            $aviso = new UsuarioAviso($clave + [
                'texto' => $texto,
                'grupo_id' => $p->grupo_id,
                'origen_usuario_id' => null,
                'fecha_aviso' => date('Y-m-d H:i:s'),
                'fecha_lectura' => null,
            ]);
            if (!$aviso->save()) {
                throw new \RuntimeException('No se pudo guardar el aviso del presupuesto ' . $p->id . '.');
            }
            ++$creados;
        }
        return $creados;
    }
}
