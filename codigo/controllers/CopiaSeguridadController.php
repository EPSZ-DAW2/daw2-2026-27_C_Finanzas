<?php

namespace app\controllers;

use Yii;
use app\models\Registro;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Copias de seguridad de la base de datos (solo sysadmin).
 *  - Crear: ejecuta mysqldump y guarda un .sql en runtime/copias-seguridad.
 *    La copia no incluye el nombre de la base de datos: para recuperarla hay que elegir la BD destino.
 *  - Listar, descargar y borrar copias.
 * La ruta de mysqldump se puede cambiar en config/params.php con la clave 'mysqldump'.
 * Por defecto se usa la de XAMPP en Mac y, si no existe, "mysqldump" del sistema.
 */
class CopiaSeguridadController extends Controller
{
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['sysadmin'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'crear' => ['POST'],
                    'borrar' => ['POST'],
                ],
            ],
        ]);
    }

    /**
     * Carpeta donde se guardan las copias (fuera de web/, así no se pueden descargar sin permiso).
     */
    protected function carpeta()
    {
        $ruta = Yii::getAlias('@runtime/copias-seguridad');
        FileHelper::createDirectory($ruta, 0775, true);

        // Seguridad: si el servidor publica toda la carpeta del proyecto (XAMPP),
        // Apache no debe servir las copias. Solo se descargan con actionDescargar (sysadmin).
        $htaccess = $ruta . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            file_put_contents($htaccess, "Require all denied\n");
        }
        $indice = $ruta . DIRECTORY_SEPARATOR . 'index.html';
        if (!is_file($indice)) {
            file_put_contents($indice, '');
        }
        return $ruta;
    }

    public function actionIndex()
    {
        $copias = [];
        foreach (glob($this->carpeta() . '/*.sql') ?: [] as $fichero) {
            $copias[] = [
                'nombre' => basename($fichero),
                'fecha' => date('Y-m-d H:i:s', filemtime($fichero)),
                'tamano' => filesize($fichero),
            ];
        }
        usort($copias, function ($a, $b) {
            return strcmp($b['fecha'], $a['fecha']);
        });

        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider([
                'allModels' => $copias,
                'pagination' => false,
            ]),
        ]);
    }

    /**
     * Crea una copia nueva con mysqldump.
     */
    public function actionCrear()
    {
        $db = Yii::$app->db;
        $host = $this->datoDsn($db->dsn, 'host') ?: 'localhost';
        $puerto = $this->datoDsn($db->dsn, 'port');
        $nombreBd = $this->datoDsn($db->dsn, 'dbname');

        $nombre = 'copia_' . $nombreBd . '_' . date('Y-m-d_H-i-s') . '.sql';
        $destino = $this->carpeta() . '/' . $nombre;

        $comando = [
            $this->rutaMysqldump(),
            '--host=' . $host,
            '--user=' . $db->username,
            '--single-transaction',
            '--skip-routines',
            '--skip-events',
            '--default-character-set=utf8mb4',
        ];
        if ($puerto) {
            $comando[] = '--port=' . $puerto;
        }
        // Sin --databases: el .sql no lleva CREATE DATABASE ni USE, así que se puede
        // recuperar en cualquier base de datos (por ejemplo, una de pruebas) sin pisar la de trabajo.
        $comando[] = $nombreBd;

        // La contraseña va por variable de entorno, no en el comando.
        $entorno = array_merge(getenv(), ['MYSQL_PWD' => (string)$db->password]);
        $proceso = proc_open($comando, [
            1 => ['file', $destino, 'w'],
            2 => ['pipe', 'w'],
        ], $tuberias, null, $entorno);

        if (!is_resource($proceso)) {
            Yii::$app->session->setFlash('error', 'No se ha podido ejecutar mysqldump.');
            return $this->redirect(['index']);
        }

        $errores = stream_get_contents($tuberias[2]);
        fclose($tuberias[2]);
        $codigo = proc_close($proceso);

        if ($codigo !== 0 || !is_file($destino) || filesize($destino) === 0) {
            @unlink($destino);
            Registro::registrar(Registro::CLASE_ERROR, 'copias', 'Error al crear copia de seguridad: ' . trim($errores));
            Yii::$app->session->setFlash('error', 'No se ha podido crear la copia. ' . Html::encode(mb_strimwidth(trim($errores), 0, 300, '…')));
            return $this->redirect(['index']);
        }

        Registro::registrar(Registro::CLASE_SEGURIDAD, 'copias', 'Copia de seguridad creada: ' . $nombre);
        Yii::$app->session->setFlash('success', 'Copia creada: ' . Html::encode($nombre));
        return $this->redirect(['index']);
    }

    public function actionDescargar($archivo)
    {
        $ruta = $this->rutaCopia($archivo);
        Registro::registrar(Registro::CLASE_SEGURIDAD, 'copias', 'Copia de seguridad descargada: ' . basename($ruta));
        return Yii::$app->response->sendFile($ruta, basename($ruta), ['mimeType' => 'application/sql']);
    }

    public function actionBorrar($archivo)
    {
        $ruta = $this->rutaCopia($archivo);
        unlink($ruta);
        Registro::registrar(Registro::CLASE_SEGURIDAD, 'copias', 'Copia de seguridad borrada: ' . basename($ruta));
        Yii::$app->session->setFlash('success', 'Copia borrada.');
        return $this->redirect(['index']);
    }

    /**
     * Devuelve la ruta de una copia existente. Solo acepta nombres de fichero .sql
     * (sin carpetas), para que no se pueda pedir otro fichero del servidor.
     */
    protected function rutaCopia($archivo)
    {
        if (!preg_match('/^[A-Za-z0-9_\-]+\.sql$/', (string)$archivo)) {
            throw new NotFoundHttpException('La copia no existe.');
        }
        $ruta = $this->carpeta() . '/' . $archivo;
        if (!is_file($ruta)) {
            throw new NotFoundHttpException('La copia no existe.');
        }
        return $ruta;
    }

    /**
     * Ruta de mysqldump. Orden:
     *  1. config/params.php → 'mysqldump' (para cualquier instalación especial).
     *  2. Junto al PHP que se está usando: en XAMPP, PHP y MySQL van en la misma instalación
     *     (Windows: C:\xampp\php → C:\xampp\mysql\bin\mysqldump.exe; Mac: .../xamppfiles/bin/mysqldump).
     *  3. Rutas típicas de XAMPP en Windows y en Mac.
     *  4. "mysqldump" del sistema (en el PATH).
     */
    protected function rutaMysqldump()
    {
        if (!empty(Yii::$app->params['mysqldump'])) {
            return Yii::$app->params['mysqldump'];
        }

        $windows = DIRECTORY_SEPARATOR === '\\' || stripos(PHP_OS, 'WIN') === 0;
        $ejecutable = $windows ? 'mysqldump.exe' : 'mysqldump';
        $baseXampp = dirname(PHP_BINDIR);

        $candidatos = [
            PHP_BINDIR . DIRECTORY_SEPARATOR . $ejecutable,
            $baseXampp . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $ejecutable,
            $baseXampp . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $ejecutable,
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            '/Applications/XAMPP/xamppfiles/bin/mysqldump',
            '/opt/lampp/bin/mysqldump',
        ];
        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }
        return $ejecutable;
    }

    /**
     * Saca un dato (host, port, dbname) del DSN, por ejemplo "mysql:host=localhost;dbname=bd".
     */
    protected function datoDsn($dsn, $clave)
    {
        if (preg_match('/[:;]' . preg_quote($clave, '/') . '=([^;]+)/', $dsn, $m)) {
            return $m[1];
        }
        return null;
    }
}

