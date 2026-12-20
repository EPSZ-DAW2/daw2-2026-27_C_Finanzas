<?php

namespace app\commands;

use Yii;
use app\models\Registro;
use app\models\UsuarioAviso;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Comandos de consola para el mantenimiento y limpieza automática de avisos leídos.
 */
class AvisoController extends Controller
{
    /**
     * Purga los avisos leídos cuya antigüedad supere los días de retención configurados,
     * conservando automáticamente solicitudes sin aceptar, vencimientos pendientes y alertas
     * presupuestarias de periodos vigentes (semanales, mensuales y anuales).
     *
     * Uso:
     *   php yii aviso/purgar
     *   php yii aviso/purgar 30
     *
     * @param int|null $dias Días de retención opcionales; si se omite se usa Configuracion::DIAS_RETENCION_AVISOS.
     * @return int Código de salida de consola.
     */
    public function actionPurgar($dias = null)
    {
        $resultado = UsuarioAviso::purgarLeidos($dias);
        $mensaje = sprintf(
            'Purga de avisos leídos (> %d días): eliminados=%d, protegidos=%d (corte: %s).',
            $resultado['dias'],
            $resultado['eliminados'],
            $resultado['protegidos'],
            $resultado['fechaCorte']
        );

        try {
            if (!Registro::registrar(Registro::CLASE_INFO, 'avisos', $mensaje)) {
                Yii::warning('No se pudo guardar el registro de actividad de purga en CLI.', __METHOD__);
            }
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), __METHOD__);
        }

        $this->stdout($mensaje . PHP_EOL);
        return ExitCode::OK;
    }
}
