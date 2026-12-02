<?php $productoMiniatura = $productoVista; ?>
<div class="flex items-center gap-3">
    <?php require __DIR__ . '/producto_miniatura.php'; ?>
    <div class="min-w-0">
        <p class="font-medium text-slate-800"><?= e($productoVista['nombre'] ?? $productoVista['producto'] ?? '') ?></p>
        <?php if (!empty($productoVista['codigo_barras'])): ?>
            <p class="text-xs text-slate-400"><?= e($productoVista['codigo_barras']) ?></p>
        <?php elseif (!empty($productoVista['categoria'])): ?>
            <p class="text-xs text-slate-400"><?= e($productoVista['categoria']) ?></p>
        <?php endif; ?>
    </div>
</div>
<?php unset($productoVista); ?>
