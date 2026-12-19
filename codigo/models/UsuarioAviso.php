<?php

namespace app\models;

use Yii;

/**
 * Modelo ActiveRecord para la tabla "usuarios_avisos" (alertas, notificaciones, consultas e incidencias).
 *
 * @property int $id Identificador único del aviso o notificación.
 * @property string $fecha_aviso Fecha y hora de creación del aviso.
 * @property string $clase_aviso_id Código de clase: V=Vencimiento, P=Límite de presupuesto, M=Meta, I=Incidencia, C=Consulta, N=Notificación genérica.
 * @property string|null $titulo Título corto del aviso, o NULL.
 * @property string|null $texto Cuerpo o mensaje descriptivo del aviso.
 * @property int|null $destino_usuario_id Usuario destinatario, o NULL si va dirigido a los administradores.
 * @property int|null $origen_usuario_id Usuario que envía el aviso, o NULL si lo genera el sistema.
 * @property int|null $grupo_id Grupo relacionado con el aviso, o NULL.
 * @property int|null $presupuesto_id Presupuesto relacionado con la alerta, o NULL.
 * @property int|null $vencimiento_id Vencimiento relacionado con la alerta, o NULL.
 * @property int|null $meta_id Meta de ahorro relacionada con el aviso, o NULL.
 * @property string|null $fecha_lectura Fecha y hora de lectura por el destinatario, o NULL si está pendiente.
 * @property string|null $fecha_aceptado Fecha y hora en que un administrador acepta gestionar la consulta o incidencia, o NULL.
 *
 * @property-read string $claseAvisoNombre Descripción legible de la clase de aviso.
 *
 * @property Usuario $destinoUsuario Relación con el usuario destinatario del aviso.
 * @property Usuario $origenUsuario Relación con el usuario emisor del aviso.
 * @property Grupo $grupo Relación con el grupo compartido asociado.
 * @property Presupuesto $presupuesto Relación con el presupuesto asociado al aviso.
 * @property Vencimiento $vencimiento Relación con el vencimiento asociado al aviso.
 * @property Meta $meta Relación con la meta asociada al aviso.
 */
class UsuarioAviso extends \yii\db\ActiveRecord
{
    /**
     * Constantes de la lista fija de clases de aviso del sistema.
     */
    const CLASE_VENCIMIENTO = 'V';
    const CLASE_PRESUPUESTO = 'P';
    const CLASE_META = 'M';
    const CLASE_INCIDENCIA = 'I';
    const CLASE_CONSULTA = 'C';
    const CLASE_NOTIFICACION = 'N';

    /**
     * Devuelve el listado fijo de clases de aviso con su etiqueta legible
     * para desplegables, filtros y listados de notificaciones.
     *
     * @return array<string, string> Array asociativo [código => etiqueta].
     */
    public static function getClasesAviso()
    {
        return [
            self::CLASE_VENCIMIENTO => 'Vencimiento',
            self::CLASE_PRESUPUESTO => 'Límite de presupuesto',
            self::CLASE_META => 'Meta',
            self::CLASE_INCIDENCIA => 'Incidencia',
            self::CLASE_CONSULTA => 'Consulta',
            self::CLASE_NOTIFICACION => 'Notificación genérica',
        ];
    }

    /**
     * Devuelve el nombre legible de la clase de aviso asignada al registro actual.
     * Si el código no coincide con la lista fija, devuelve el propio código almacenado.
     *
     * @return string Nombre descriptivo de la clase de aviso.
     */
    public function getClaseAvisoNombre()
    {
        $clases = self::getClasesAviso();
        return $clases[$this->clase_aviso_id] ?? $this->clase_aviso_id;
    }

    /**
     * Indica el nombre de la tabla asociada en la base de datos.
     *
     * @return string
     */
    public static function tableName()
    {
        return 'usuarios_avisos';
    }

    /**
     * Reglas de validación de los atributos del modelo antes de guardar en la base de datos.
     *
     * @return array
     */
    public function rules()
    {
        return [
            [['titulo', 'texto', 'destino_usuario_id', 'origen_usuario_id', 'grupo_id', 'presupuesto_id', 'vencimiento_id', 'meta_id', 'fecha_lectura', 'fecha_aceptado'], 'default', 'value' => null],
            [['clase_aviso_id'], 'default', 'value' => self::CLASE_NOTIFICACION],
            [['fecha_aviso', 'fecha_lectura', 'fecha_aceptado'], 'safe'],
            [['texto'], 'string'],
            [['destino_usuario_id', 'origen_usuario_id', 'grupo_id', 'presupuesto_id', 'vencimiento_id', 'meta_id'], 'integer'],
            [['titulo'], 'string', 'max' => 100],
            [['clase_aviso_id'], 'string', 'max' => 1],
            [['clase_aviso_id'], 'in', 'range' => [
                self::CLASE_VENCIMIENTO,
                self::CLASE_PRESUPUESTO,
                self::CLASE_META,
                self::CLASE_INCIDENCIA,
                self::CLASE_CONSULTA,
                self::CLASE_NOTIFICACION,
            ]],
            [['destino_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['destino_usuario_id' => 'id']],
            [['origen_usuario_id'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['origen_usuario_id' => 'id']],
            [['grupo_id'], 'exist', 'skipOnError' => true, 'targetClass' => Grupo::class, 'targetAttribute' => ['grupo_id' => 'id']],
            [['presupuesto_id'], 'exist', 'skipOnError' => true, 'targetClass' => Presupuesto::class, 'targetAttribute' => ['presupuesto_id' => 'id']],
            [['vencimiento_id'], 'exist', 'skipOnError' => true, 'targetClass' => Vencimiento::class, 'targetAttribute' => ['vencimiento_id' => 'id']],
            [['meta_id'], 'exist', 'skipOnError' => true, 'targetClass' => Meta::class, 'targetAttribute' => ['meta_id' => 'id']],
        ];
    }

    /**
     * Etiquetas legibles en español para formularios, vistas de detalle y tablas GridView.
     *
     * @return array<string, string>
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'fecha_aviso' => 'Fecha del aviso',
            'clase_aviso_id' => 'Tipo de aviso',
            'titulo' => 'Título',
            'texto' => 'Mensaje',
            'destino_usuario_id' => 'Destinatario',
            'origen_usuario_id' => 'Remitente',
            'grupo_id' => 'Grupo',
            'presupuesto_id' => 'Presupuesto',
            'vencimiento_id' => 'Vencimiento',
            'meta_id' => 'Meta de ahorro',
            'fecha_lectura' => 'Fecha de lectura',
            'fecha_aceptado' => 'Fecha de aceptación',
        ];
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] destinatario del aviso.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getDestinoUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'destino_usuario_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Usuario]] emisor del aviso.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getOrigenUsuario()
    {
        return $this->hasOne(Usuario::class, ['id' => 'origen_usuario_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Grupo]] relacionado con el aviso.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getGrupo()
    {
        return $this->hasOne(Grupo::class, ['id' => 'grupo_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Presupuesto]] relacionado con el aviso.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getPresupuesto()
    {
        return $this->hasOne(Presupuesto::class, ['id' => 'presupuesto_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Vencimiento]] relacionado con el aviso.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getVencimiento()
    {
        return $this->hasOne(Vencimiento::class, ['id' => 'vencimiento_id']);
    }

    /**
     * Consulta relacional hacia el modelo [[Meta]] relacionada con el aviso.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getMeta()
    {
        return $this->hasOne(Meta::class, ['id' => 'meta_id']);
    }

    /**
     * Indica si el aviso ya ha sido marcado como leído.
     *
     * @return bool
     */
    public function esLeido()
    {
        return $this->fecha_lectura !== null;
    }

    /**
     * Indica si la consulta o incidencia ha sido aceptada por un administrador.
     *
     * @return bool
     */
    public function esAceptado()
    {
        return $this->fecha_aceptado !== null;
    }

    /**
     * Indica si el registro corresponde a una consulta o incidencia dirigida al equipo administrador.
     *
     * @return bool
     */
    public function esConsultaOIncidenciaAdmin()
    {
        return $this->destino_usuario_id === null
            && in_array($this->clase_aviso_id, [self::CLASE_CONSULTA, self::CLASE_INCIDENCIA], true);
    }

    /**
     * Devuelve el número de avisos personales pendientes de lectura de un usuario.
     *
     * @param int $usuarioId Identificador del usuario destinatario.
     * @return int Cantidad de avisos sin leer.
     */
    public static function contarNoLeidos($usuarioId)
    {
        return (int) static::find()
            ->where(['destino_usuario_id' => (int) $usuarioId])
            ->andWhere(['fecha_lectura' => null])
            ->count();
    }

    /**
     * Devuelve la etiqueta de clase CSS de Bootstrap para mostrar la insignia de la clase de aviso.
     *
     * @return string Clase de insignia Bootstrap 5.
     */
    public function getClaseBadge()
    {
        $mapa = [
            self::CLASE_VENCIMIENTO => 'bg-warning text-dark',
            self::CLASE_PRESUPUESTO => 'bg-danger',
            self::CLASE_META => 'bg-success',
            self::CLASE_INCIDENCIA => 'bg-danger',
            self::CLASE_CONSULTA => 'bg-info text-dark',
            self::CLASE_NOTIFICACION => 'bg-secondary',
        ];
        return $mapa[$this->clase_aviso_id] ?? 'bg-secondary';
    }

    /**
     * Elimina los avisos ya leídos cuya lectura sea anterior a los días configurados,
     * protegiendo las consultas/incidencias sin aceptar y los avisos vigentes cuya
     * eliminación provocaría regeneración duplicada en alertas de presupuesto o vencimiento.
     *
     * @param int|null $dias Días de retención; si es null se lee de Configuracion::DIAS_RETENCION_AVISOS.
     * @return array{eliminados: int, protegidos: int, dias: int, fechaCorte: string}
     */
    public static function purgarLeidos($dias = null)
    {
        $diasRetencion = $dias !== null
            ? max(1, (int) $dias)
            : max(1, Configuracion::getEntero(Configuracion::DIAS_RETENCION_AVISOS, 30));

        $fechaCorte = (new \DateTimeImmutable('-' . $diasRetencion . ' days'))->format('Y-m-d H:i:s');
        $hoy = date('Y-m-d');

        $candidatos = static::find()
            ->with(['vencimiento', 'presupuesto'])
            ->where(['not', ['fecha_lectura' => null]])
            ->andWhere(['<', 'fecha_lectura', $fechaCorte])
            ->all();

        $idsEliminar = [];
        $protegidos = 0;

        foreach ($candidatos as $aviso) {
            if (self::debeProtegerDePurga($aviso, $hoy)) {
                $protegidos++;
                continue;
            }
            $idsEliminar[] = (int) $aviso->id;
        }

        $eliminados = 0;
        if (!empty($idsEliminar)) {
            $tx = static::getDb()->beginTransaction();
            try {
                $eliminados = (int) static::deleteAll(['id' => $idsEliminar]);
                $tx->commit();
            } catch (\Throwable $e) {
                if ($tx->isActive) {
                    $tx->rollBack();
                }
                throw $e;
            }
        }

        return [
            'eliminados' => $eliminados,
            'protegidos' => $protegidos,
            'dias' => $diasRetencion,
            'fechaCorte' => $fechaCorte,
        ];
    }

    /**
     * Comprueba si un aviso leído debe conservarse para mantener la deduplicación vigente
     * o evitar la pérdida de incidencias pendientes de gestión.
     *
     * @param UsuarioAviso $aviso Registro candidato a purga.
     * @param string $hoy Fecha actual en formato Y-m-d.
     * @return bool True si el aviso sigue vigente y no debe borrarse.
     */
    protected static function debeProtegerDePurga(self $aviso, $hoy)
    {
        if ($aviso->destino_usuario_id === null && $aviso->fecha_aceptado === null) {
            return true;
        }

        if ($aviso->clase_aviso_id === self::CLASE_VENCIMIENTO && $aviso->vencimiento !== null) {
            if ((int) $aviso->vencimiento->pagado === 0) {
                return true;
            }
        }

        if ($aviso->clase_aviso_id === self::CLASE_PRESUPUESTO && $aviso->presupuesto !== null) {
            $presupuesto = $aviso->presupuesto;
            if ($presupuesto->estaVigente($hoy)) {
                $etiquetaPeriodo = self::clavePeriodoPresupuesto($presupuesto, $hoy);
                if (strpos((string) $aviso->titulo, '[' . $etiquetaPeriodo . ']') !== false) {
                    return true;
                }
                if ($aviso->titulo === 'Te acercas a tu límite') {
                    [$inicio, $fin] = $presupuesto->getRangoPeriodo($hoy);
                    $fechaAviso = substr((string) $aviso->fecha_aviso, 0, 10);
                    if ($fechaAviso >= $inicio && $fechaAviso <= $fin) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Calcula el identificador del periodo natural de un presupuesto en la fecha indicada.
     *
     * @param Presupuesto $presupuesto Presupuesto relacionado.
     * @param string $fecha Fecha de referencia Y-m-d.
     * @return string Etiqueta de periodo coherente con AlertaPresupuesto.
     */
    protected static function clavePeriodoPresupuesto(Presupuesto $presupuesto, $fecha)
    {
        $dt = new \DateTimeImmutable($fecha);
        switch ($presupuesto->clase_periodo_id) {
            case Presupuesto::PERIODO_SEMANAL:
                return $dt->format('o-\WW');
            case Presupuesto::PERIODO_ANUAL:
                return $dt->format('Y');
            default:
                return $dt->format('Y-m');
        }
    }
}
