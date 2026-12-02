<?php require_once __DIR__ . '/../components/public/header.php'; ?>
<?php require_once __DIR__ . '/../components/public/navbar.php'; ?>
<main class="min-h-screen bg-slate-50 py-16 sm:py-20"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl"><span class="text-sm font-bold uppercase tracking-[0.18em] text-marca-600">Contacto</span><h1 class="mt-3 text-4xl font-extrabold tracking-tight text-slate-900">Estamos para ayudarte.</h1><p class="mt-4 text-lg text-slate-600">Visítanos o comunícate con nosotros. Será un gusto atenderte.</p></div>
    <?php if (ContenidoWeb::valor('whatsapp')): ?><a class="btn-primario mt-6" href="https://wa.me/<?= e(ContenidoWeb::valor('whatsapp')) ?>" target="_blank" rel="noopener noreferrer">Escribir por WhatsApp</a><?php endif; ?>
    <div class="mt-10 grid gap-6 lg:grid-cols-5">
        <section class="space-y-4 lg:col-span-2">
            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $telefonoComercial)) ?>" class="tarjeta flex items-start gap-4 p-5 transition hover:border-marca-200 hover:shadow-md"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-marca-100 text-marca-700"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg></span><span><span class="block text-sm font-semibold text-slate-400">Teléfono</span><span class="mt-1 block font-bold text-slate-800"><?= e($telefonoComercial) ?></span></span></a>
            <div class="tarjeta flex items-start gap-4 p-5"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg></span><span><span class="block text-sm font-semibold text-slate-400">Dirección</span><span class="mt-1 block font-bold text-slate-800"><?= e($direccionComercial) ?></span></span></div>
            <div class="rounded-2xl bg-marca-700 p-6 text-white"><p class="font-bold">Horario de atención</p><p class="mt-2 text-marca-100"><?= e($horarioComercial) ?></p></div>
        </section>
        <section class="tarjeta p-6 sm:p-8 lg:col-span-3"><h2 class="text-xl font-bold text-slate-900">Información de atención</h2><p class="mt-2 leading-relaxed text-slate-600">Para consultas sobre productos, precios o disponibilidad, comunícate directamente con nuestra tienda.</p><div class="mt-7 divide-y divide-slate-100 rounded-xl border border-slate-200"><div class="flex items-center justify-between gap-4 p-5"><div><p class="text-sm font-semibold text-slate-400">Llámanos</p><p class="mt-1 font-bold text-slate-800"><?= e($telefonoComercial) ?></p></div><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $telefonoComercial)) ?>" class="btn-primario"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2C9 21 3 15 3 5Z"/></svg><span>Llamar</span></a></div><div class="p-5"><p class="text-sm font-semibold text-slate-400">Visítanos</p><p class="mt-1 font-bold text-slate-800"><?= e($direccionComercial) ?></p><p class="mt-2 text-sm text-slate-500"><?= e($horarioComercial) ?></p></div></div><p class="mt-6 text-sm text-slate-500">Estamos encantados de atenderte personalmente.</p></section>
    </div>
    <?php
    $consultaMapa = ContenidoWeb::valor('mapa_consulta') ?: $direccionComercial;
    $urlMapa = 'https://www.google.com/maps?q=' . rawurlencode($consultaMapa) . '&output=embed';
    $urlIndicaciones = ContenidoWeb::valor('mapa_enlace') ?: 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($consultaMapa);
    ?>
    <section class="tarjeta mt-10 overflow-hidden" aria-labelledby="titulo-ubicacion">
        <div class="flex flex-wrap items-center justify-between gap-4 p-6">
            <div>
                <h2 id="titulo-ubicacion" class="text-xl font-bold text-slate-900">Encuéntranos aquí</h2>
                <p class="mt-2 text-sm text-slate-600"><?= e($direccionComercial) ?></p>
            </div>
            <a href="<?= e($urlIndicaciones) ?>" target="_blank" rel="noopener noreferrer" class="btn-primario"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 7-8 3-3 8Z"/></svg><span>Cómo llegar</span></a>
        </div>
        <iframe
            title="Ubicación de <?= e($nombreComercial) ?> en Google Maps"
            src="<?= e($urlMapa) ?>"
            class="block h-80 w-full border-0 sm:h-96"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen></iframe>
    </section>
</div></main>
<?php require_once __DIR__ . '/../components/public/footer.php'; ?>
