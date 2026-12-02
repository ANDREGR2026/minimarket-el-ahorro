<?php
/** Imagen compartida por las tarjetas públicas del catálogo. Recibe $productoImagen. */
$nombreImagen = basename((string) ($productoImagen['imagen'] ?? ''));
$tieneImagen = $nombreImagen !== '' && is_file(BASE_PATH . '/assets/img/productos/' . $nombreImagen);
?>
<div class="product-photo">
    <?php if ($tieneImagen): ?>
        <img src="<?= BASE_URL ?>assets/img/productos/<?= e(rawurlencode($nombreImagen)) ?>"
             alt="<?= e($productoImagen['nombre']) ?>"
             width="800" height="800" loading="lazy" decoding="async">
    <?php else: ?>
        <span class="text-sm text-slate-400">Imagen no disponible</span>
    <?php endif; ?>
</div>
