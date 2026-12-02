<?php

/**
 * Elimina un archivo: borra el registro de MySQL y el archivo fisico.
 *
 *   POST api/eliminar_archivo   campos: id y csrf_token
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../controllers/ArchivoController.php';

Auth::checkRole(['Administrador', 'Almacenero']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_respuesta(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
}

if (!csrf_validar($_POST['csrf_token'] ?? '')) {
    json_respuesta(['ok' => false, 'mensaje' => 'No se pudo validar el formulario. Recargue la página.'], 403);
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_respuesta(['ok' => false, 'mensaje' => 'Archivo no válido.'], 422);
}

$resultado = (new ArchivoController())->eliminar($id);

json_respuesta($resultado, $resultado['ok'] ? 200 : 404);
