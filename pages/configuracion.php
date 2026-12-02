<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../controllers/ConfiguracionController.php';
require_once __DIR__ . '/../lib/Identidad.php';
Auth::checkRole(['SuperAdministrador']);
$modelo = new Configuracion();
$defaults = [
    'nombre_comercial'  => 'EL AHORRO',
    'razon_social'      => 'MINIMARKET EL AHORRO S.A.C.',
    'ruc'               => '20558877991',
    'telefono'          => '987654321',
    'direccion'         => '',
    'email_contacto'    => 'contacto@elahorro.com',
    'igv'               => '18',
    'moneda'            => 'S/',
    'color_principal'   => '#257aeb',
    'color_oscuro'      => '#0f172b',
    'ventas_limite'     => '200',
    'dias_anulacion'    => '0',
    'stock_minimo_def'  => '5',
    'hero_etiqueta'     => 'MINIMARKET',
    'hero_titulo'       => 'Tu compra diaria, bien resuelta.',
    'hero_descripcion'  => 'Encuentra productos de uso diario, precios visibles y una atención que te ayuda a salir rápido.',
    'horario'           => 'Todos los días · 8:00 a. m. a 10:00 p. m.',
    'descripcion_pie'   => 'Productos de uso diario, precios claros y una atención cercana para resolver tus compras del día.',
];
$valores = array_merge($defaults, array_map(static fn($campo) => $campo[1], ContenidoWeb::campos()), $modelo->todos());
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validar($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $error = 'No se pudo validar el formulario. Recargue la página y vuelva a intentarlo.';
    } else {
        $resultado = (new ConfiguracionController())->guardar($_POST, $_FILES);
        if ($resultado['ok']) {
            flash('exito', $resultado['mensaje']);
            redirigir('configuracion');
        }
        $error = $resultado['mensaje'];
        foreach ($valores as $clave => $valor) if (isset($_POST[$clave]) && is_string($_POST[$clave])) $valores[$clave] = $_POST[$clave];
    }
}
$titulo = 'Configuración';
$activo = 'configuracion';
require __DIR__ . '/../components/layout_inicio.php';
require __DIR__ . '/../components/flash.php';
?>
<div class="w-full">
    <p class="mb-6 text-sm text-slate-500">Actualiza los datos de contacto, la identidad visual y los parámetros operativos de tu negocio.</p>
    <?php if ($error): ?><p role="alert" class="mb-5 rounded-lg bg-red-50 p-4 text-red-700"><?= e($error) ?></p><?php endif; ?>
    <form id="config-form" method="post" enctype="multipart/form-data" class="space-y-6">
        <?= csrf_field() ?>

        <!-- ── Datos del minimarket ── -->
        <section class="tarjeta p-6 config-panel" data-config-tab="Negocio">
            <h3 class="mb-5 font-semibold">Datos del minimarket</h3>
            <div class="grid gap-5 sm:grid-cols-2">
                <?php foreach ([
                    'nombre_comercial' => ['Nombre comercial', 'text', 80],
                    'razon_social'     => ['Razón social', 'text', 150],
                    'ruc'              => ['RUC', 'text', 11],
                    'telefono'         => ['Teléfono', 'tel', 30],
                    'direccion'        => ['Dirección', 'text', 250],
                    'email_contacto'   => ['Correo de contacto', 'email', 150],
                ] as $clave => [$etiqueta, $tipo, $maximo]): ?>
                <div>
                    <label class="etiqueta" for="<?= $clave ?>"><?= $etiqueta ?></label>
                    <input class="campo" id="<?= $clave ?>" name="<?= $clave ?>" type="<?= $tipo ?>" maxlength="<?= $maximo ?>" value="<?= e($valores[$clave]) ?>" required>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="tarjeta p-6 config-panel" data-config-tab="Web pública">
            <div class="mb-5"><h3 class="font-semibold">Portada de la web</h3><p class="mt-1 text-sm text-slate-500">Personaliza el primer mensaje que ven los clientes y la imagen principal del sitio público.</p></div>
            <div class="grid gap-5 lg:grid-cols-2">
                <div class="space-y-5">
                    <?php foreach (['hero_etiqueta' => ['Etiqueta superior', 70], 'hero_titulo' => ['Título principal', 110]] as $clave => [$etiqueta, $maximo]): ?>
                    <div><label class="etiqueta" for="<?= $clave ?>"><?= $etiqueta ?></label><input class="campo" id="<?= $clave ?>" name="<?= $clave ?>" maxlength="<?= $maximo ?>" value="<?= e($valores[$clave]) ?>" required></div>
                    <?php endforeach; ?>
                    <div><label class="etiqueta" for="hero_descripcion">Descripción</label><textarea class="campo min-h-24" id="hero_descripcion" name="hero_descripcion" maxlength="240" required><?= e($valores['hero_descripcion']) ?></textarea></div>
                    <div><label class="etiqueta" for="horario">Horario de atención</label><input class="campo" id="horario" name="horario" maxlength="100" value="<?= e($valores['horario']) ?>" required></div>
                    <div><label class="etiqueta" for="descripcion_pie">Descripción del pie de página</label><textarea class="campo min-h-20" id="descripcion_pie" name="descripcion_pie" maxlength="240" required><?= e($valores['descripcion_pie']) ?></textarea></div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <label class="etiqueta" for="imagen_hero">Imagen de portada</label>
                    <img id="hero-preview" src="<?= e(asset_url(Identidad::hero())) ?>" alt="Vista previa de la portada" class="mt-2 h-48 w-full rounded-lg object-cover">
                    <label for="imagen_hero" class="config-subir mt-4 cursor-pointer"><svg class="h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><span>Cambiar imagen</span></label>
                    <input type="file" name="imagen_hero" id="imagen_hero" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    <p id="hero-nombre" class="mt-2 text-xs text-slate-500">Imagen actual</p><p class="mt-1 text-xs text-slate-500">PNG, JPG o WebP · Hasta 5 MB · Recomendado: imagen horizontal.</p>
                </div>
            </div>
        </section>

        <!-- ── Parámetros fiscales ── -->
        <section class="tarjeta p-6 config-panel" data-config-tab="Comprobantes">
            <h3 class="mb-1 font-semibold">Parámetros fiscales</h3>
            <p class="mb-5 text-sm text-slate-500">Estos valores afectan el cálculo de todos los comprobantes. Cámbielos solo si hay una modificación oficial.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="etiqueta" for="igv">IGV (%)</label>
                    <input class="campo" id="igv" name="igv" type="number" min="0" max="99" step="1" value="<?= e($valores['igv']) ?>" required>
                    <p class="mt-1 text-xs text-slate-500">Porcentaje de IGV vigente. Actualmente <?= e($valores['igv']) ?>%.</p>
                </div>
                <div>
                    <label class="etiqueta" for="moneda">Símbolo de moneda</label>
                    <input class="campo" id="moneda" name="moneda" type="text" maxlength="5" value="<?= e($valores['moneda']) ?>" required>
                    <p class="mt-1 text-xs text-slate-500">Ej: S/ (soles), $ (dólares), € (euros).</p>
                </div>
            </div>
        </section>

        <!-- ── Parámetros operativos ── -->
        <section class="tarjeta p-6 config-panel" data-config-tab="Negocio">
            <h3 class="mb-1 font-semibold">Parámetros operativos</h3>
            <p class="mb-5 text-sm text-slate-500">Controlan el comportamiento del sistema sin afectar los registros existentes.</p>
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label class="etiqueta" for="ventas_limite">Límite de ventas en historial</label>
                    <input class="campo" id="ventas_limite" name="ventas_limite" type="number" min="50" max="2000" step="50" value="<?= e($valores['ventas_limite']) ?>" required>
                    <p class="mt-1 text-xs text-slate-500">Máximo de ventas que muestra el historial por consulta. Entre 50 y 2 000.</p>
                </div>
                <div>
                    <label class="etiqueta" for="dias_anulacion">Días máximos para anular</label>
                    <input class="campo" id="dias_anulacion" name="dias_anulacion" type="number" min="0" max="365" step="1" value="<?= e($valores['dias_anulacion']) ?>" required>
                    <p class="mt-1 text-xs text-slate-500">Días desde la emisión en que se permite anular. <strong>0 = sin límite</strong>.</p>
                </div>
                <div>
                    <label class="etiqueta" for="stock_minimo_def">Stock mínimo por defecto</label>
                    <input class="campo" id="stock_minimo_def" name="stock_minimo_def" type="number" min="1" max="999" step="1" value="<?= e($valores['stock_minimo_def']) ?>" required>
                    <p class="mt-1 text-xs text-slate-500">Valor inicial del stock mínimo al crear un producto nuevo.</p>
                </div>
            </div>
        </section>

        <div class="config-identidad config-panel" data-config-tab="Apariencia">
        <!-- ── Logo del negocio ── -->
        <section class="tarjeta p-6 config-logo">
            <h3 class="font-semibold">Logo del negocio</h3>
            <p class="config-ayuda">La imagen que identifica tu minimarket.</p>
            <div class="config-logo-contenido">
                <img id="logo-preview" src="<?= e(asset_url(Identidad::logo())) ?>" alt="Logo actual del minimarket"
                     class="h-24 w-24 rounded-xl border border-slate-200 bg-white object-contain p-2">
                <div class="min-w-0 flex-1 space-y-3">
                    <!-- Input de archivo estilizado -->
                    <div>
                        <label for="logo"
                               class="config-subir cursor-pointer">
                            <svg class="h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span>Cambiar logo</span>
                        </label>
                        <input type="file" name="logo" id="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                        <p id="logo-nombre" class="config-archivo mt-2 text-xs text-slate-500" aria-live="polite">Logo actual</p>
                        <p class="mt-2 text-xs text-slate-500">PNG, JPG o WebP · Hasta 2 MB</p>
                    </div>
                    <label class="config-logo-reset">
                        <input type="checkbox" name="quitar_logo" value="1"> Usar el logo predeterminado
                    </label>
                </div>
            </div>
        </section>

        <!-- ── Colores de la marca ── -->
        <section class="tarjeta p-6 config-colores">
            <h3 class="font-semibold">Colores de la marca</h3>
            <p class="config-ayuda">Elige un color para editarlo. Conserva el contraste con el texto blanco.</p>
            <div class="config-paleta">
            <?php foreach (['color_principal' => 'Color principal', 'color_oscuro' => 'Color oscuro'] as $clave => $etiqueta): ?>
                <div class="config-color-tarjeta">
                    <label class="etiqueta" for="<?= $clave ?>"><?= $etiqueta ?></label>
                    <div class="config-color-control">
                        <input type="color" id="<?= $clave ?>" name="<?= $clave ?>"
                               value="<?= e(preg_match('/^#[a-f0-9]{6}$/iD', $valores[$clave]) ? $valores[$clave] : '#257aeb') ?>"
                               class="config-color-muestra">
                        <output for="<?= $clave ?>" class="text-sm font-mono"><?= e($valores[$clave]) ?></output>
                    </div>
                    <p class="mt-3 text-xs text-slate-500"><?= $clave === 'color_principal' ? 'Botones y navegación' : 'Barra lateral y textos' ?></p>
                </div>
            <?php endforeach; ?>
            </div>
            <button id="colores-originales" type="button" class="config-restablecer"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11a9 9 0 1 1 3 8M3 4v7h7"/></svg><span>Restablecer paleta original</span></button>
        </section>
        </div>

        <?php require __DIR__ . '/../components/configuracion_extra.php'; ?>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <button type="button" id="config-preview" class="btn-secundario"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><span>Vista previa de los cambios</span></button>
            <p class="text-sm text-slate-500">Los cambios se aplican al guardar.</p>
            <button class="btn-primario" type="submit">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h13l3 3v15H4ZM8 3v6h8V3M8 21v-8h8v8"/></svg>
                <span>Guardar configuración</span>
            </button>
        </div>
    </form>
</div>
<script src="<?= asset_url('assets/js/configuracion.js') ?>" defer></script>
<?php require __DIR__ . '/../components/layout_fin.php'; ?>
