<?php

namespace app\models;

use yii\base\Model;
use yii\web\UploadedFile;

/** Carga opcional de varios comprobantes de un gasto. */
class TransaccionRecibosForm extends Model
{
    public const MAX_ARCHIVOS = 5;
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MIME_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public $archivos = [];
    private $metadatos = [];

    public function rules()
    {
        return [[['archivos'], 'validarArchivos', 'skipOnEmpty' => false]];
    }

    public function attributeLabels()
    {
        return ['archivos' => 'Recibos y comprobantes digitales'];
    }

    public function cargar(): bool
    {
        $this->archivos = UploadedFile::getInstances($this, 'archivos');
        return $this->validate();
    }

    public function validarArchivos($attribute): void
    {
        $this->metadatos = [];
        if (!is_array($this->archivos) || count($this->archivos) > self::MAX_ARCHIVOS) {
            $this->addError($attribute, 'Puedes adjuntar hasta cinco archivos por operación.');
            return;
        }
        if (!$this->archivos) {
            return;
        }
        if (!class_exists(\finfo::class)) {
            $this->addError($attribute, 'No está disponible la comprobación MIME del servidor.');
            return;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($this->archivos as $archivo) {
            if (!$archivo instanceof UploadedFile || $archivo->error !== UPLOAD_ERR_OK
                || !is_uploaded_file($archivo->tempName)) {
                $this->addError($attribute, 'No se ha podido recibir correctamente uno de los archivos.');
                continue;
            }
            $bytes = filesize($archivo->tempName);
            if ($bytes === false || $bytes < 1 || $bytes > self::MAX_BYTES) {
                $this->addError($attribute, 'Cada recibo debe ocupar entre 1 byte y 5 MiB.');
                continue;
            }
            $mime = $finfo->file($archivo->tempName);
            if (!isset(self::MIME_EXTENSION[$mime])) {
                $this->addError($attribute, 'Solo se admiten archivos JPG, PNG o PDF reales.');
                continue;
            }
            if (strpos($mime, 'image/') === 0) {
                $imagen = @getimagesize($archivo->tempName);
                if ($imagen === false || ($imagen['mime'] ?? '') !== $mime) {
                    $this->addError($attribute, 'Uno de los archivos no es una imagen válida.');
                    continue;
                }
            }
            // El nombre original solo se usa como etiqueta visible, nunca como ruta.
            $original = basename(str_replace('\\', '/', (string) $archivo->name));
            if (!mb_check_encoding($original, 'UTF-8')) {
                $original = 'recibo.' . self::MIME_EXTENSION[$mime];
            }
            $original = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $original));
            $original = mb_substr($original, 0, 255);
            if ($original === '') {
                $original = 'recibo.' . self::MIME_EXTENSION[$mime];
            }
            $this->metadatos[] = [
                'archivo' => $archivo, 'mime' => $mime,
                'bytes' => $bytes, 'original' => $original,
            ];
        }
    }

    public function getMetadatos(): array
    {
        return $this->metadatos;
    }
}
