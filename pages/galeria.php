<?php require_once __DIR__ . '/../components/public/header.php'; ?>
<?php require_once __DIR__ . '/../components/public/navbar.php'; ?>
<main class="bg-slate-50 py-16 sm:py-20"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl"><span class="text-sm font-bold uppercase tracking-[0.18em] text-marca-600">Galería</span><h1 class="mt-3 text-4xl font-extrabold tracking-tight text-slate-900"><?= e(ContenidoWeb::valor('galeria_titulo')) ?></h1><p class="mt-4 text-lg text-slate-600"><?= e(ContenidoWeb::valor('galeria_descripcion')) ?></p></div>
    <section class="mt-10 grid gap-5 md:grid-cols-3" aria-label="Recorrido visual por la tienda">
        <?php foreach (ContenidoWeb::galeria() as $foto): if (!$foto['visible'] || !$foto['imagen']) continue; $posicion = $foto['imagen'] === 'assets/img/galeria-minimarket.png' ? ([1=>'left',2=>'center',3=>'right'][$foto['id']] ?? 'center') : 'center'; ?>
        <figure class="overflow-hidden rounded-2xl bg-white shadow-sm"><img src="<?= e(asset_url($foto['imagen'])) ?>" alt="<?= e($foto['titulo']) ?>" class="h-72 w-full object-cover" style="object-position: <?= e($posicion) ?> center"><figcaption class="px-5 py-5"><p class="font-bold text-slate-800"><?= e($foto['titulo']) ?></p><p class="mt-1 text-sm leading-relaxed text-slate-500"><?= e($foto['descripcion']) ?></p></figcaption></figure>
        <?php endforeach; ?>
    </section>
    <section class="mt-12 grid gap-6 rounded-2xl bg-slate-900 p-7 text-white sm:p-9 lg:grid-cols-[1fr_auto] lg:items-center"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-marca-300">Visítanos</p><h2 class="mt-2 text-2xl font-bold">¿Quieres conocer la tienda?</h2><p class="mt-3 max-w-2xl text-slate-300">Estamos en <?= e($direccionComercial) ?>. <?= e($horarioComercial) ?></p></div><a href="<?= BASE_URL ?>contacto" class="inline-flex w-fit items-center justify-center rounded-lg bg-white px-5 py-3 text-sm font-bold text-slate-900 transition hover:bg-slate-100">Ver cómo llegar</a></section>
</div></main>
<?php require_once __DIR__ . '/../components/public/footer.php'; ?>
