<footer class="bg-slate-900 text-white pt-12 pb-8 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-lg" aria-hidden="true"><img src="<?= e(asset_url(Identidad::logo())) ?>" alt="" class="h-full w-full object-contain"></span>
                    <span class="text-xl font-bold"><?= e($nombreComercial) ?></span>
                </div>
                <p class="text-slate-400 text-sm leading-relaxed">
                    <?= e($descripcionPie) ?>
                </p>
            </div>
            <div>
                <h3 class="text-lg font-semibold mb-4 text-white">Enlaces</h3>
                <ul class="space-y-2 text-sm text-slate-400">
                    <?php if (ContenidoWeb::visible('pie_inicio')): ?><li><a href="<?= BASE_URL ?>" class="hover:text-marca-400 transition-colors">Inicio</a></li><?php endif; ?>
                    <?php if (ContenidoWeb::visible('pie_nosotros')): ?><li><a href="<?= BASE_URL ?>nosotros" class="hover:text-marca-400 transition-colors">Acerca de Nosotros</a></li><?php endif; ?>
                    <?php if (ContenidoWeb::visible('pie_tienda')): ?><li><a href="<?= BASE_URL ?>tienda" class="hover:text-marca-400 transition-colors">Catálogo de Productos</a></li><?php endif; ?>
                    <?php if (ContenidoWeb::visible('pie_contacto')): ?><li><a href="<?= BASE_URL ?>contacto" class="hover:text-marca-400 transition-colors">Contacto</a></li><?php endif; ?>
                </ul>
            </div>
            <div>
                <h3 class="text-lg font-semibold mb-4 text-white">Contáctanos</h3>
                <ul class="space-y-3 text-sm text-slate-400">
                    <li class="flex items-start gap-3">
                        <svg class="h-5 w-5 text-marca-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span><?= e($direccionComercial) ?></span>
                    </li>
                    <li class="flex items-center gap-3">
                        <svg class="h-5 w-5 text-marca-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <span><?= e($telefonoComercial) ?></span>
                    </li>
                    <li class="flex items-center gap-3">
                        <svg class="h-5 w-5 text-marca-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span><?= e($config->obtener('email_contacto', 'contacto@elahorro.com')) ?></span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="border-t border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-slate-500 text-sm">
                &copy; <?= date('Y') ?> <?= e($nombreComercial) ?>. Todos los derechos reservados.
            </p>
<div class="flex flex-wrap gap-4"><?php foreach (['facebook'=>'Facebook','instagram'=>'Instagram','tiktok'=>'TikTok'] as $clave=>$etiqueta): if (!ContenidoWeb::valor($clave)) continue; ?><a class="text-slate-300 hover:text-white" href="<?= e(ContenidoWeb::valor($clave)) ?>" target="_blank" rel="noopener noreferrer"><?= e($etiqueta) ?></a><?php endforeach; ?><?php if (ContenidoWeb::valor('whatsapp')): ?><a href="https://wa.me/<?= e(ContenidoWeb::valor('whatsapp')) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a><?php endif; ?></div>
        </div>
    </div>
</footer>
<script src="<?= asset_url('assets/js/select.js') ?>"></script>
</body>
</html>
