<?php

require_once __DIR__ . '/_plantilla.php';

mostrarPaginaError(
    405,
    'Método no permitido',
    'El método HTTP utilizado para esta solicitud no está permitido por el servidor.'
);
