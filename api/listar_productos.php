<?php

/**
 * Endpoint JSON que alimenta la tabla de Productos (jQuery DataTables).
 *
 *   GET api/listar_productos
 *   GET api/listar_productos?q=arroz&categoria=3&stock_bajo=1
 *
 * Respuesta: { "ok": true, "data": [ { ...producto }, ... ] }
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../controllers/ProductoController.php';

// Mismos roles que la pantalla de Productos
Auth::checkRole(['Administrador', 'Cajero', 'Almacenero']);

$filtros = [
    'busqueda'     => trim($_GET['q'] ?? ''),
    'id_categoria' => (int) ($_GET['categoria'] ?? 0),
    'stock_bajo'   => !empty($_GET['stock_bajo']),
];

$productos = (new ProductoController())->listar($filtros);

foreach ($productos as &$producto) {
    // Importes ya formateados con la moneda configurada
    $producto['precio_compra_fmt'] = money($producto['precio_compra']);
    $producto['precio_venta_fmt']  = money($producto['precio_venta']);
}
unset($producto);

json_respuesta(['ok' => true, 'data' => $productos]);
