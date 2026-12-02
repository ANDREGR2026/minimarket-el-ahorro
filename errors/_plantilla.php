<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Configuracion.php';
require_once __DIR__ . '/../lib/Identidad.php';
require_once __DIR__ . '/../middleware/Auth.php';

/**
 * Plantilla comun para las paginas de error HTTP (403, 404 y 405).
 * No depende de que haya sesion iniciada: funciona tanto para un
 * visitante del sitio publico como para un administrador logueado.
 */
function mostrarPaginaError(int $codigo, string $titulo, string $mensaje): void
{
    http_response_code($codigo);

    $nombreComercial = (new Configuracion())->obtener('nombre_comercial', 'EL AHORRO');
    $logueado   = !Auth::invitado();
    $urlBoton   = $logueado ? BASE_URL . Auth::destinoInicial() : BASE_URL . 'login';
    $textoBoton = $logueado ? 'Volver al panel' : 'Ir a iniciar sesión';
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($codigo) ?> · <?= e($titulo) ?> · <?= e($nombreComercial) ?></title>
        <link rel="icon" href="<?= e(asset_url(Identidad::logo())) ?>">
        <link rel="stylesheet" href="<?= asset_url('assets/css/tailwind.css') ?>">
    </head>
    <body class="flex min-h-screen flex-col items-center justify-center bg-slate-100 px-6 text-center font-sans">
        <div class="max-w-md">
            <img src="<?= e(asset_url(Identidad::logo())) ?>" alt="<?= e($nombreComercial) ?>"
                 class="mx-auto mb-6 h-14 w-14 rounded-lg object-contain">
            <p class="text-6xl font-extrabold text-marca-600"><?= e($codigo) ?></p>
            <h1 class="mt-3 text-xl font-semibold text-slate-800"><?= e($titulo) ?></h1>
            <p class="mt-2 text-sm text-slate-500"><?= e($mensaje) ?></p>
            <a href="<?= e($urlBoton) ?>"
               class="mt-6 inline-flex items-center justify-center rounded-lg bg-marca-500 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-marca-400">
                <?= e($textoBoton) ?>
            </a>
        </div>
    </body>
    </html>
    <?php
}
