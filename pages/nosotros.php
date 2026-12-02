<?php require_once __DIR__ . '/../components/public/header.php'; ?>
<?php require_once __DIR__ . '/../components/public/navbar.php'; ?>

<main class="bg-slate-50">
    <section class="border-b border-slate-200 bg-white py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-10 lg:grid-cols-2 lg:items-center">
            <div>
                <span class="text-sm font-bold uppercase tracking-[0.18em] text-marca-600">Sobre nosotros</span>
                <h1 class="mt-4 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl"><?= e(ContenidoWeb::valor('nosotros_titulo')) ?></h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600"><?= e(ContenidoWeb::valor('nosotros_presentacion')) ?></p>
                <p class="mt-5 max-w-xl leading-relaxed text-slate-600"><?= e(ContenidoWeb::valor('nosotros_descripcion')) ?></p>
            </div>
            <div><img src="<?= e(asset_url(ContenidoWeb::imagen('imagen_nosotros', Identidad::hero()))) ?>" alt="Interior de <?= e($nombreComercial) ?>" class="h-80 w-full rounded-2xl object-cover shadow-xl sm:h-96"><p class="mt-4 text-sm text-slate-500"><?= e(ContenidoWeb::valor('nosotros_pie')) ?></p></div>
        </div>
    </section>
    <section class="py-20"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 md:grid-cols-3">
        <article class="tarjeta p-7"><h2 class="text-xl font-bold text-slate-900">Nuestra historia</h2><p class="mt-3 leading-relaxed text-slate-600"><?= e(ContenidoWeb::valor('nosotros_historia')) ?></p></article>
        <article class="tarjeta p-7"><h2 class="text-xl font-bold text-slate-900">Nuestra misión</h2><p class="mt-3 leading-relaxed text-slate-600"><?= e(ContenidoWeb::valor('nosotros_mision')) ?></p></article>
        <article class="tarjeta p-7"><h2 class="text-xl font-bold text-slate-900">Nuestro compromiso</h2><p class="mt-3 leading-relaxed text-slate-600"><?= e(ContenidoWeb::valor('nosotros_compromiso')) ?></p></article>
    </div></section>
</main>
<?php require_once __DIR__ . '/../components/public/footer.php'; ?>
