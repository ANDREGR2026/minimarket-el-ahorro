<?php
$archivoMiniatura = basename((string) (($productoMiniatura ?? $producto)['imagen'] ?? ''));
$hayMiniatura = $archivoMiniatura !== '' && is_file(ROOT_PATH . '/assets/img/productos/' . $archivoMiniatura);
?>
<span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-white p-1">
    <?php if ($hayMiniatura): ?>
        <img src="<?= e(BASE_URL . 'assets/img/productos/' . rawurlencode($archivoMiniatura)) ?>" alt="" width="44" height="44" loading="lazy" class="h-full w-full object-contain">
    <?php else: ?>
        <svg class="h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-label="Sin imagen"><path d="m12 3 9 5v8l-9 5-9-5V8zM3 8l9 5 9-5M12 13v8"/></svg>
    <?php endif; ?>
</span>
<?php unset($productoMiniatura); ?>
