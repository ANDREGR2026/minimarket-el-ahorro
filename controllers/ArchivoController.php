<?php

require_once __DIR__ . '/../models/Archivo.php';

/**
 * Carga multiple de imagenes y documentos.
 *
 * La validacion se hace siempre en el servidor (lo que valide el navegador
 * es solo una ayuda): error de transferencia, tamaño, extension, tipo MIME
 * real con finfo y, segun el formato, el contenido del archivo.
 */
class ArchivoController
{
    const MAX_ARCHIVOS = 10;
    const MAX_BYTES    = 5 * 1024 * 1024; // 5 MB por archivo

    /** extension => [MIMEs reales aceptados, carpeta de destino] */
    const FORMATOS = [
        'jpg'  => [['image/jpeg'], 'imagenes'],
        'jpeg' => [['image/jpeg'], 'imagenes'],
        'png'  => [['image/png'], 'imagenes'],
        'gif'  => [['image/gif'], 'imagenes'],
        'webp' => [['image/webp'], 'imagenes'],
        'pdf'  => [['application/pdf'], 'documentos'],
        // finfo reconoce un .docx como zip cuando no ve su estructura completa
        'docx' => [[
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
        ], 'documentos'],
    ];

    const ERRORES_UPLOAD = [
        UPLOAD_ERR_INI_SIZE   => 'supera el límite de tamaño del servidor',
        UPLOAD_ERR_FORM_SIZE  => 'supera el límite de tamaño del formulario',
        UPLOAD_ERR_PARTIAL    => 'se subió solo en parte; inténtelo de nuevo',
        UPLOAD_ERR_NO_FILE    => 'no se recibió el archivo',
        UPLOAD_ERR_NO_TMP_DIR => 'el servidor no tiene carpeta temporal',
        UPLOAD_ERR_CANT_WRITE => 'el servidor no pudo escribir el archivo',
        UPLOAD_ERR_EXTENSION  => 'una extensión del servidor detuvo la carga',
    ];

    private $modelo;

    public function __construct()
    {
        $this->modelo = new Archivo();
    }

    public static function carpetaBase()
    {
        return ROOT_PATH . '/storage/archivos/';
    }

    /**
     * Procesa los archivos recibidos en $_FILES['archivos'].
     *
     * @return array ['ok' => bool, 'mensaje' => string, 'resultados' => [...]]
     */
    public function subir($files, $idUsuario)
    {
        $lista = $this->normalizar($files['archivos'] ?? null);

        if (empty($lista)) {
            return ['ok' => false, 'mensaje' => 'No se recibió ningún archivo.', 'resultados' => []];
        }

        if (count($lista) > self::MAX_ARCHIVOS) {
            return [
                'ok'         => false,
                'mensaje'    => 'Solo se pueden subir ' . self::MAX_ARCHIVOS . ' archivos por operación y se enviaron ' . count($lista) . '.',
                'resultados' => [],
            ];
        }

        $resultados = [];
        $guardados  = 0;

        foreach ($lista as $archivo) {
            $resultado = $this->procesar($archivo, $idUsuario);
            $guardados += $resultado['ok'] ? 1 : 0;
            $resultados[] = $resultado;
        }

        $rechazados = count($lista) - $guardados;
        $mensaje = $guardados . ' archivo(s) guardado(s)';
        $mensaje .= $rechazados > 0 ? ' y ' . $rechazados . ' rechazado(s).' : '.';

        return ['ok' => $guardados > 0, 'mensaje' => $mensaje, 'resultados' => $resultados];
    }

    /**
     * Valida un archivo, lo mueve a su carpeta definitiva y registra sus datos.
     */
    private function procesar($archivo, $idUsuario)
    {
        $nombre   = $this->limpiarNombre($archivo['name']);
        $rechazar = function ($motivo) use ($nombre) {
            return ['ok' => false, 'nombre' => $nombre, 'mensaje' => $motivo];
        };

        // 1. Estado de la transferencia
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return $rechazar('Error de carga: ' . (self::ERRORES_UPLOAD[$archivo['error']] ?? 'error desconocido') . '.');
        }

        if (!is_uploaded_file($archivo['tmp_name'])) {
            return $rechazar('El archivo no llegó por una carga válida.');
        }

        // 2. Tamaño
        if ($archivo['size'] <= 0) {
            return $rechazar('El archivo está vacío.');
        }

        if ($archivo['size'] > self::MAX_BYTES) {
            return $rechazar('Supera los 5 MB permitidos (' . tamano_legible($archivo['size']) . ').');
        }

        // 3. Extension
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

        if (!isset(self::FORMATOS[$extension])) {
            return $rechazar('Formato no permitido (.' . ($extension !== '' ? $extension : 'sin extensión') . '). Se aceptan JPG, JPEG, PNG, GIF, WEBP, PDF y DOCX.');
        }

        // 4. Tipo MIME real, leido del contenido y no del nombre
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($archivo['tmp_name']);

        if (!in_array($mime, self::FORMATOS[$extension][0], true)) {
            return $rechazar('El contenido no corresponde a un .' . $extension . ' (se detectó ' . $mime . ').');
        }

        // 5. Contenido segun el formato
        $errorContenido = $this->validarContenido($extension, $archivo['tmp_name']);
        if ($errorContenido !== null) {
            return $rechazar($errorContenido);
        }

        // 6. Nombre interno aleatorio y almacenamiento
        $carpeta = self::FORMATOS[$extension][1];
        $interno = bin2hex(random_bytes(16)) . '.' . $extension;
        $destino = self::carpetaBase() . $carpeta . '/' . $interno;

        if (!is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            return $rechazar('No se pudo guardar el archivo en el servidor.');
        }

        // 7. Metadatos en MySQL; si falla, no queda el archivo huerfano
        try {
            $id = $this->modelo->registrar([
                'nombre_original' => $nombre,
                'nombre_servidor' => $interno,
                'tipo_mime'       => $mime,
                'extension'       => $extension,
                'ruta_archivo'    => $carpeta . '/' . $interno,
                'tamanio'         => (int) $archivo['size'],
                'id_usuario'      => $idUsuario,
            ]);
        } catch (\Throwable $e) {
            @unlink($destino);
            return $rechazar('No se pudo registrar el archivo en la base de datos.');
        }

        return [
            'ok'      => true,
            'id'      => $id,
            'nombre'  => $nombre,
            'mensaje' => 'Guardado (' . tamano_legible($archivo['size']) . ').',
        ];
    }

    /**
     * Comprobaciones extra segun el formato. Devuelve el motivo o null.
     */
    private function validarContenido($extension, $ruta)
    {
        if ($extension === 'pdf') {
            $cabecera = (string) file_get_contents($ruta, false, null, 0, 5);
            return $cabecera === '%PDF-' ? null : 'El archivo no tiene la estructura de un PDF.';
        }

        if ($extension === 'docx') {
            // Un .docx es un zip que contiene word/document.xml (sin depender de la extension zip de PHP)
            $contenido = (string) file_get_contents($ruta);
            $esZip = substr($contenido, 0, 2) === "PK";
            return ($esZip && strpos($contenido, 'word/document.xml') !== false)
                ? null
                : 'El archivo no es un documento Word válido.';
        }

        // Imagenes: el contenido debe poder leerse como imagen
        $info = @getimagesize($ruta);
        return ($info === false || empty($info[0]) || empty($info[1]))
            ? 'El contenido no es una imagen válida.'
            : null;
    }

    /**
     * Pasa la estructura rara de $_FILES (un arreglo por propiedad) a una
     * lista simple con un elemento por archivo.
     */
    private function normalizar($campo)
    {
        if (!$campo || !isset($campo['name'])) {
            return [];
        }

        if (!is_array($campo['name'])) {
            $campo = array_map(function ($v) { return [$v]; }, $campo);
        }

        $lista = [];
        foreach ($campo['name'] as $i => $nombre) {
            // Un control vacio envia un elemento con error 4: no cuenta como archivo
            if ($campo['error'][$i] === UPLOAD_ERR_NO_FILE && $nombre === '') {
                continue;
            }
            $lista[] = [
                'name'     => (string) $nombre,
                'tmp_name' => $campo['tmp_name'][$i],
                'size'     => (int) $campo['size'][$i],
                'error'    => (int) $campo['error'][$i],
            ];
        }

        return $lista;
    }

    private function limpiarNombre($nombre)
    {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombre);

        return mb_substr($nombre === '' ? 'archivo' : $nombre, 0, 255);
    }

    public function listar($busqueda = '')
    {
        return $this->modelo->listar($busqueda);
    }

    /**
     * Ruta fisica de un archivo registrado, o null si no existe.
     */
    public function datosParaEntrega($id)
    {
        $registro = $this->modelo->obtener($id);
        if (!$registro) {
            return null;
        }

        $ruta = self::carpetaBase() . $registro['ruta_archivo'];

        return is_file($ruta) ? ['registro' => $registro, 'ruta' => $ruta] : null;
    }

    /**
     * Elimina el registro y el archivo fisico.
     */
    public function eliminar($id)
    {
        $registro = $this->modelo->obtener($id);
        if (!$registro) {
            return ['ok' => false, 'mensaje' => 'El archivo no existe.'];
        }

        $this->modelo->eliminar($id);

        $ruta = self::carpetaBase() . $registro['ruta_archivo'];
        if (is_file($ruta)) {
            @unlink($ruta);
        }

        return ['ok' => true, 'mensaje' => 'Se eliminó «' . $registro['nombre_original'] . '».'];
    }
}
