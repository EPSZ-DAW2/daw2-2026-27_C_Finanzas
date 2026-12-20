<?php

namespace app\models;

use Yii;
use yii\helpers\FileHelper;

/** Custodia de comprobantes. No publica URLs ni acepta rutas del cliente. */
class ReciboAlmacen
{
    private const PROTECCION = "Require all denied\n";

    private static function directorio(bool $crear = false): string
    {
        $directorio = Yii::getAlias('@recibosTransacciones', false);
        if ($directorio === false) {
            // Nunca utilizar la carpeta real desde la entrada o la BD local de pruebas.
            $bd = (string) Yii::$app->db->createCommand('SELECT DATABASE()')->queryScalar();
            if (preg_match('/_pruebas$/i', $bd)
                || (Yii::$app instanceof \yii\web\Application
                    && basename(Yii::$app->request->scriptFile) === 'index-pruebas.php')) {
                throw new \RuntimeException('Falta el alias independiente de recibos de pruebas.');
            }
            $directorio = Yii::getAlias('@app/uploads/recibos');
        }
        $directorio = rtrim($directorio, '/\\');
        if ($crear && !is_dir($directorio)) {
            if (!FileHelper::createDirectory($directorio, 0700, true)) {
                throw new \RuntimeException('No se pudo crear el almacén de recibos.');
            }
        }
        if (is_link($directorio)) {
            throw new \RuntimeException('El almacén no puede ser un enlace simbólico.');
        }
        if (is_dir($directorio)) {
            $real = realpath($directorio);
            $web = realpath(Yii::getAlias('@app/web'));
            if ($real === false || $web === false) {
                throw new \RuntimeException('No se pudo verificar el almacén.');
            }
            $normalizar = static function ($ruta) {
                $ruta = str_replace('\\', '/', $ruta);
                return DIRECTORY_SEPARATOR === '\\' ? strtolower($ruta) : $ruta;
            };
            if (strpos($normalizar($real) . '/', $normalizar($web) . '/') === 0) {
                throw new \RuntimeException('Los recibos no pueden estar dentro de web/.');
            }
            $directorio = $real;
            // En XAMPP puede estar expuesto todo htdocs, no solo codigo/web.
            $proteccion = $directorio . DIRECTORY_SEPARATOR . '.htaccess';
            if ($crear && !file_exists($proteccion)) {
                if (file_put_contents($proteccion, self::PROTECCION, LOCK_EX) === false) {
                    throw new \RuntimeException('No se pudo proteger el almacén de recibos.');
                }
            }
            if (is_link($proteccion) || !is_file($proteccion)
                || trim((string) file_get_contents($proteccion)) !== trim(self::PROTECCION)) {
                throw new \RuntimeException('El almacén de recibos no tiene la protección esperada.');
            }
        }
        return $directorio;
    }

    public static function ruta(string $nombre, bool $crear = false): string
    {
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,254}\z/', $nombre)
            || substr($nombre, -1) === '.'
            || preg_match('/\A(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(?:\.|\z)/i', $nombre)) {
            throw new \RuntimeException('Nombre interno de recibo no válido.');
        }
        return self::directorio($crear) . DIRECTORY_SEPARATOR . $nombre;
    }

    /** Copia exclusivamente un fichero HTTP recibido y previamente validado. */
    public static function guardar(array $datos, array &$rutasNuevas): string
    {
        $archivo = $datos['archivo'];
        if (!is_uploaded_file($archivo->tempName)) {
            throw new \RuntimeException('El fichero no procede de una subida HTTP.');
        }
        $nombre = bin2hex(random_bytes(24)) . '.'
            . TransaccionRecibosForm::MIME_EXTENSION[$datos['mime']];
        $ruta = self::ruta($nombre, true);
        // Creación exclusiva: no sobrescribir un fichero existente.
        $destino = @fopen($ruta, 'xb');
        if ($destino === false) {
            throw new \RuntimeException('No se pudo crear el fichero de recibo.');
        }
        $rutasNuevas[] = $ruta;
        $origen = null;
        try {
            $origen = fopen($archivo->tempName, 'rb');
            if ($origen === false || stream_copy_to_stream($origen, $destino) !== $datos['bytes']) {
                throw new \RuntimeException('No se pudo copiar el recibo completo.');
            }
        } finally {
            if (is_resource($origen)) {
                fclose($origen);
            }
            fclose($destino);
        }
        return $nombre;
    }

    public static function eliminarRuta(string $ruta): void
    {
        if (is_link($ruta) || (file_exists($ruta) && (!is_file($ruta) || !unlink($ruta)))) {
            throw new \RuntimeException('No se pudo eliminar de forma segura un recibo.');
        }
    }
}
