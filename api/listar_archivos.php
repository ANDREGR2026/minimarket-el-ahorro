<?php

/**
 * Endpoint JSON con los archivos registrados.
 *
 *   GET api/listar_archivos
 *   GET api/listar_archivos?q=manual
 *
 * Respuesta: { ok, data: [ { id_archivo, nombre_original, ... }, ... ] }
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../controllers/ArchivoController.php';

Auth::checkRole(['Administrador', 'Almacenero']);

$archivos = (new ArchivoController())->listar(trim($_GET['q'] ?? ''));

foreach ($archivos as &$archivo) {
    $archivo['tamanio_fmt'] = tamano_legible($archivo['tamanio']);
    $archivo['fecha_fmt']   = fecha_hora($archivo['fecha_registro']);
    $archivo['es_imagen']   = strpos($archivo['tipo_mime'], 'image/') === 0;
}
unset($archivo);

json_respuesta(['ok' => true, 'data' => $archivos]);
