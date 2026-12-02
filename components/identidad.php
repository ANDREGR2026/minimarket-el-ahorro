<?php
require_once __DIR__ . '/../lib/Identidad.php';
echo Identidad::css((new Configuracion())->todos());
?>
<link rel="icon" href="<?= e(asset_url(Identidad::logo())) ?>">
