<?php
require_once __DIR__ . '/components/public/header.php';
require_once __DIR__ . '/components/public/navbar.php';
require_once __DIR__ . '/models/Producto.php';
require_once __DIR__ . '/models/Categoria.php';

$productosActivos = (new Producto())->listar(['solo_activos' => true]);
$idsDestacados = array_filter(array_map('intval', explode(',', $config->obtener('productos_destacados', ''))));
$productosDestacados = $idsDestacados ? array_values(array_filter($productosActivos, static fn($p) => in_array((int)$p['id_producto'], $idsDestacados, true))) : array_slice($productosActivos, 0, 4);
$categoriasPublicas = array_filter((new Categoria())->listar('', true), static fn($categoria) => (int) $categoria['total_productos'] > 0);
?>

<main class="bg-white">
    <section class="border-b border-slate-200 bg-slate-950">
        <div class="grid min-h-[500px] lg:grid-cols-2">
            <div class="flex items-center bg-slate-950 px-6 py-16 sm:px-12 lg:justify-end lg:px-16">
                <div class="max-w-xl">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-marca-300"><?= e($nombreComercial) ?> · <?= e($heroEtiqueta) ?></p>
                    <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-white sm:text-5xl"><?= e($heroTitulo) ?></h1>
                    <p class="mt-5 max-w-lg text-lg leading-relaxed text-slate-300"><?= e($heroDescripcion) ?></p>
                    <div class="mt-8 flex flex-wrap gap-3"><a href="<?= BASE_URL ?>tienda" class="rounded-lg bg-marca-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-marca-400"><?= e(ContenidoWeb::valor('boton_catalogo')) ?></a><a href="<?= BASE_URL ?>contacto" class="rounded-lg border border-slate-600 px-5 py-3 text-sm font-bold text-slate-100 transition hover:border-slate-400 hover:bg-slate-900"><?= e(ContenidoWeb::valor('boton_contacto')) ?></a></div>
                    <dl class="mt-12 grid max-w-md grid-cols-2 gap-6 border-t border-slate-800 pt-6"><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Horario</dt><dd class="mt-2 text-sm font-semibold text-white"><?= e($horarioComercial) ?></dd></div><div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Teléfono</dt><dd class="mt-2 text-sm font-semibold text-white"><?= e($telefonoComercial) ?></dd></div></dl>
                </div>
            </div>
            <div class="relative min-h-[320px] overflow-hidden"><img src="<?= e(asset_url(Identidad::hero())) ?>" alt="Interior de <?= e($nombreComercial) ?>" class="absolute inset-0 h-full w-full object-cover"><div class="absolute inset-0 bg-marca-900/15"></div><div class="absolute bottom-0 left-0 right-0 bg-slate-950/85 px-6 py-5 text-sm text-white sm:px-8"><span class="font-bold">Cerca de ti.</span> <?= e($direccionComercial) ?></div></div>
        </div>
    </section>

    <?php if (ContenidoWeb::visible('inicio_categorias') && !empty($categoriasPublicas)): ?>
    <section class="border-b border-slate-200 bg-slate-50"><div class="max-w-7xl mx-auto px-4 py-6 sm:px-6 lg:px-8"><div class="public-categories flex gap-3 overflow-x-auto pb-1"><a href="<?= BASE_URL ?>tienda" class="shrink-0 rounded-md bg-slate-900 px-4 py-2 text-sm font-bold text-white">Todo el catálogo</a><?php foreach ($categoriasPublicas as $categoria): ?><a href="<?= BASE_URL ?>tienda?categoria=<?= (int) $categoria['id_categoria'] ?>" class="shrink-0 rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-marca-400 hover:text-marca-700"><?= e($categoria['nombre']) ?> <span class="ml-1 text-slate-400"><?= (int) $categoria['total_productos'] ?></span></a><?php endforeach; ?></div></div></section>
    <?php endif; ?>

    <?php if (ContenidoWeb::visible('inicio_destacados')): ?><section id="catalogo" class="py-16 sm:py-20"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"><div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-6"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-marca-600">Selección de hoy</p><h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900"><?= e(ContenidoWeb::valor('destacados_titulo')) ?></h2></div><a href="<?= BASE_URL ?>tienda" class="text-sm font-bold text-marca-700 hover:text-marca-900">Buscar en el catálogo →</a></div>
        <?php if (!empty($productosDestacados)): ?><div class="mt-8 grid divide-y divide-slate-200 border-y border-slate-200 sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4"><?php foreach ($productosDestacados as $producto): ?><article class="p-5 first:pl-0 sm:first:pl-5 lg:first:pl-0"><p class="text-xs font-bold uppercase tracking-wide text-marca-600"><?= e($producto['categoria']) ?></p><?php $productoImagen = $producto; require __DIR__ . '/components/public/product-image.php'; ?><h3 class="mt-3 min-h-11 font-bold leading-snug text-slate-800"><?= e($producto['nombre']) ?></h3><p class="mt-5 text-xl font-extrabold text-slate-900"><?= e($monedaComercial) ?> <?= number_format($producto['precio_venta'], 2) ?></p><p class="mt-1 text-xs text-slate-500">Por <?= strtolower(e($producto['unidad_medida'])) ?></p></article><?php endforeach; ?></div><?php else: ?><p class="py-10 text-slate-500">El catálogo se está actualizando.</p><?php endif; ?>
    </div></section>

    <?php endif; ?>
    <?php if (ContenidoWeb::visible('inicio_visitanos')): ?><section class="bg-slate-100 py-16"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-8 lg:grid-cols-[1fr_auto] lg:items-center"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-marca-600">Visítanos</p><h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900"><?= e(ContenidoWeb::valor('visitanos_titulo')) ?></h2><p class="mt-3 max-w-2xl text-slate-600">Estamos en <?= e($direccionComercial) ?>. <?= e(ContenidoWeb::valor('visitanos_descripcion')) ?></p></div><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $telefonoComercial)) ?>" class="inline-flex w-fit items-center justify-center rounded-lg bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-700">Llamar: <?= e($telefonoComercial) ?></a></div></section>
<?php endif; ?></main>

<?php require_once __DIR__ . '/components/public/footer.php'; ?>
