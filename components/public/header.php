<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../models/Configuracion.php';

require_once __DIR__ . '/../../lib/ContenidoWeb.php';
require_once __DIR__ . '/../../lib/Identidad.php';
$config = new Configuracion();
$nombreComercial = $config->obtener('nombre_comercial', 'EL AHORRO');
$telefonoComercial = $config->obtener('telefono', '987654321');
$direccionComercial = $config->obtener('direccion', 'Av. Principal 123, Lima');
$monedaComercial = $config->obtener('moneda', 'S/');
$horarioComercial = $config->obtener('horario', 'Todos los días · 8:00 a. m. a 10:00 p. m.');
$heroEtiqueta = $config->obtener('hero_etiqueta', 'MINIMARKET');
$heroTitulo = $config->obtener('hero_titulo', 'Tu compra diaria, bien resuelta.');
$heroDescripcion = $config->obtener('hero_descripcion', 'Encuentra productos de uso diario, precios visibles y una atención que te ayuda a salir rápido.');
$descripcionPie = $config->obtener('descripcion_pie', 'Productos de uso diario, precios claros y una atención cercana para resolver tus compras del día.');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($nombreComercial) ?> - <?= e(ContenidoWeb::valor('sitio_titulo')) ?></title>
    <link rel="icon" href="<?= e(asset_url(ContenidoWeb::imagen('favicon', Identidad::logo()))) ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/tailwind.css') ?>">
<?php require __DIR__ . '/../identidad.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900 antialiased flex flex-col min-h-screen">
