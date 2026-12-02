<?php

/**
 * Endpoint de la carga multiple de archivos (AJAX + FormData).
 *
 *   POST api/subir_archivos   campos: archivos[] (hasta 10) y csrf_token
 *
 * Respuesta: { ok, mensaje, resultados: [ { ok, nombre, mensaje }, ... ] }
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../controllers/ArchivoController.php';

Auth::checkRole(['Administrador', 'Almacenero']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_respuesta(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
}

// Si el envío supera post_max_size, PHP descarta $_POST y $_FILES por completo
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    json_respuesta([
        'ok'         => false,
        'mensaje'    => 'El envío es más grande de lo que acepta el servidor (' . ini_get('post_max_size') . ').',
        'resultados' => [],
    ], 413);
}

if (!csrf_validar($_POST['csrf_token'] ?? '')) {
    json_respuesta(['ok' => false, 'mensaje' => 'No se pudo validar el formulario. Recargue la página.', 'resultados' => []], 403);
}

$resultado = (new ArchivoController())->subir($_FILES, Auth::id());

json_respuesta($resultado);
