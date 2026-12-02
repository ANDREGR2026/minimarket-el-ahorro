<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../controllers/ArchivoController.php';

Auth::checkRole(['Administrador', 'Almacenero']);

$controlador = new ArchivoController();

// ------------------------------------------------- consultar / descargar
// Los archivos viven en storage/ (bloqueado por .htaccess): solo se entregan
// por aquí, después de comprobar la sesión y el rol.
if (isset($_GET['ver']) || isset($_GET['descargar'])) {
    $id    = (int) ($_GET['ver'] ?? $_GET['descargar']);
    $datos = $controlador->datosParaEntrega($id);

    if (!$datos) {
        flash('error', 'El archivo solicitado no existe.');
        redirigir('archivos');
    }

    $registro = $datos['registro'];
    $mostrar  = isset($_GET['ver']) && in_array($registro['extension'], ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'], true);
    $nombre   = str_replace(['"', "\r", "\n"], '', $registro['nombre_original']);

    header('Content-Type: ' . ($mostrar ? $registro['tipo_mime'] : 'application/octet-stream'));
    header('Content-Disposition: ' . ($mostrar ? 'inline' : 'attachment') . '; filename="' . $nombre . '"; filename*=UTF-8\'\'' . rawurlencode($registro['nombre_original']));
    header('Content-Length: ' . filesize($datos['ruta']));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
    readfile($datos['ruta']);
    exit;
}

$titulo  = 'Archivos';
$activo  = 'archivos';
$scripts = ['assets/vendor/datatables/jquery.min.js', 'assets/js/archivos.js'];

require __DIR__ . '/../components/layout_inicio.php';
?>

<link rel="stylesheet" href="<?= asset_url('assets/css/archivos.css') ?>">

<?php require __DIR__ . '/../components/flash.php'; ?>

<p class="mb-5 text-sm text-slate-500">
    Fotografías de productos y documentos técnicos. Se pueden subir hasta 10 archivos a la vez
    (JPG, JPEG, PNG, GIF, WEBP, PDF y DOCX, de máximo 5 MB cada uno).
</p>

<div id="modulo-archivos" data-base="<?= BASE_URL ?>" data-token="<?= e(csrf_token()) ?>"
    data-max="<?= ArchivoController::MAX_ARCHIVOS ?>" data-bytes="<?= ArchivoController::MAX_BYTES ?>">

    <!-- ===================== Formulario de carga ===================== -->
    <div class="tarjeta mb-5">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-800">Subir archivos</h2>
            <p class="mt-0.5 text-xs text-slate-500">Elija los archivos, revise la lista y pulse «Subir archivos».</p>
        </div>

        <form id="form-archivos" class="px-5 py-5" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <label for="archivos" class="zona-carga">
                <svg class="h-9 w-9 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 8.5a4 4 0 0 1-.5 7.97"/><path d="M12 12v8"/><path d="m8.5 15.5 3.5-3.5 3.5 3.5"/></svg>
                <span class="mt-2 block text-sm font-medium text-slate-700">Haga clic para elegir archivos o arrástrelos aquí</span>
                <span class="mt-0.5 block text-xs text-slate-400">Imágenes JPG, PNG, GIF y WEBP · Documentos PDF y DOCX</span>
            </label>
            <input type="file" id="archivos" name="archivos[]" class="sr-only" multiple
                accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.docx">

            <div id="seleccion" class="mt-4 hidden">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-700">
                        Archivos seleccionados: <span id="seleccion-total">0</span>
                        <span class="font-normal text-slate-400">· <span id="seleccion-peso">0 KB</span> en total</span>
                    </p>
                </div>
                <ul id="seleccion-lista" class="lista-seleccion"></ul>
                <p id="seleccion-aviso" class="mt-2 hidden text-sm text-red-600"></p>
            </div>

            <div id="progreso" class="mt-4 hidden" aria-live="polite">
                <div class="mb-1 flex justify-between text-xs text-slate-500">
                    <span id="progreso-texto">Subiendo archivos…</span>
                    <span id="progreso-porcentaje">0%</span>
                </div>
                <div class="barra-progreso"><div id="progreso-barra" class="barra-progreso-relleno"></div></div>
            </div>

            <div id="resultado" class="mt-4 hidden"></div>

            <div class="mt-5 flex flex-wrap gap-2">
                <button type="submit" id="btn-subir" class="btn-primario" disabled>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 20h16"/></svg>
                    Subir archivos
                </button>
                <button type="button" id="btn-limpiar" class="btn-secundario" disabled>Limpiar</button>
            </div>
        </form>
    </div>

    <!-- ===================== Listado ===================== -->
    <div class="tarjeta overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="font-semibold text-slate-800">Archivos registrados</h2>
                <p class="mt-0.5 text-xs text-slate-500">Cada fila corresponde a un registro de la tabla archivos.</p>
            </div>
            <input type="search" id="buscar-archivo" class="campo w-56" placeholder="Buscar por nombre" aria-label="Buscar por nombre">
        </div>

        <div class="overflow-x-auto">
            <table class="tabla" id="tabla-archivos">
                <thead>
                    <tr>
                        <th>Archivo</th>
                        <th>Formato</th>
                        <th class="text-right">Tamaño</th>
                        <th>Fecha</th>
                        <th>Subido por</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Cargando archivos…</td></tr>
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">
            <span id="total-archivos">0</span> archivo(s) registrado(s)
        </div>
    </div>
</div>

<?php require __DIR__ . '/../components/layout_fin.php'; ?>
