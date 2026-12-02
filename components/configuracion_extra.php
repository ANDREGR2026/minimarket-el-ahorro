<?php
require_once __DIR__ . '/../lib/ContenidoWeb.php';
require_once __DIR__ . '/../models/Producto.php';
$galeriaConfig = ContenidoWeb::galeria();
?>
<?php foreach (['Negocio', 'Apariencia', 'Web pública', 'Comprobantes', 'Notificaciones'] as $grupo): ?>
<section class="tarjeta p-6 config-panel" data-config-tab="<?= e($grupo) ?>">
    <h3 class="mb-5 font-semibold"><?= e($grupo === 'Web pública' ? 'Textos de la web' : $grupo . ' · opciones adicionales') ?></h3>
    <div class="grid gap-5 sm:grid-cols-2">
    <?php foreach (ContenidoWeb::campos() as $clave => [$etiqueta, $defecto, $maximo, $seccion]): if ($seccion !== $grupo) continue; $valor = $valores[$clave] ?? $defecto; ?>
        <div><label class="etiqueta" for="<?= $clave ?>"><?= e($etiqueta) ?></label>
        <?php if ($maximo > 500): ?><textarea class="campo min-h-24" id="<?= $clave ?>" name="<?= $clave ?>" maxlength="<?= $maximo ?>"><?= e($valor) ?></textarea>
        <?php else: ?><input class="campo" id="<?= $clave ?>" name="<?= $clave ?>" maxlength="<?= $maximo ?>" value="<?= e($valor) ?>" type="<?= $clave === 'correo_soporte' ? 'email' : (in_array($clave, ['facebook','instagram','tiktok','mapa_enlace']) ? 'url' : 'text') ?>"><?php endif; ?></div>
    <?php endforeach; ?>
    </div>
    <?php foreach (['Apariencia' => ['favicon' => 'Icono de la pestaña'], 'Web pública' => ['imagen_nosotros' => 'Imagen de Nosotros'], 'Comprobantes' => ['logo_comprobante' => 'Logo del comprobante']] [$grupo] ?? [] as $clave => $etiqueta): ?>
    <div class="mt-5"><label class="etiqueta" for="<?= $clave ?>"><?= e($etiqueta) ?></label><input class="campo" id="<?= $clave ?>" type="file" name="<?= $clave ?>" accept="image/png,image/jpeg,image/webp"><p class="mt-2 text-xs text-slate-500">PNG, JPG o WebP · Hasta 5 MB. Si no eliges un archivo, se conserva la imagen actual.</p></div>
    <?php endforeach; ?>
    <?php if ($grupo === 'Negocio'): ?><p class="mt-4 text-sm text-slate-500">Deja la ubicación vacía para usar la dirección del negocio. WhatsApp y redes solo se muestran si tienen un valor.</p><?php endif; ?>
    <?php if ($grupo === 'Notificaciones'): ?><p class="mt-4 text-sm text-slate-500">Los correos usan el nombre, logo y color principal del negocio. El envío SMTP permanece configurado en el servidor; aquí puedes cambiar el nombre visible y la dirección de soporte.</p><?php endif; ?>
    <?php if ($grupo === 'Comprobantes'): ?><label class="mt-5 flex items-center gap-2"><input type="checkbox" name="comprobante_logo" value="1" <?= ($valores['comprobante_logo'] ?? '1') === '1' ? 'checked' : '' ?>> Mostrar logo en comprobantes</label><p class="mt-3 text-sm text-slate-500">Razón social, RUC, dirección y teléfono se toman de Negocio.</p><?php endif; ?>
</section>
<?php endforeach; ?>
<section class="tarjeta p-6 config-panel" data-config-tab="Web pública">
<h3 class="mb-5 font-semibold">Secciones y enlaces visibles</h3><div class="grid gap-4 sm:grid-cols-2">
<?php foreach (['inicio_categorias'=>'Inicio: categorías','inicio_destacados'=>'Inicio: productos destacados','inicio_visitanos'=>'Inicio: Visítanos','pie_inicio'=>'Footer: Inicio','pie_nosotros'=>'Footer: Nosotros','pie_tienda'=>'Footer: Productos','pie_contacto'=>'Footer: Contacto'] as $clave=>$etiqueta): ?><label class="flex items-center gap-2"><input type="checkbox" name="<?= $clave ?>" value="1" <?= ($valores[$clave] ?? '1') === '1' ? 'checked' : '' ?>><?= e($etiqueta) ?></label><?php endforeach; ?></div>
<h3 class="mt-6 mb-3 font-semibold">Productos destacados</h3><p class="mb-4 text-sm text-slate-500">Elige hasta cuatro. Sin selección, se muestran los primeros productos activos.</p>
<div class="config-productos grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
<?php $seleccionados = explode(',', $valores['productos_destacados'] ?? ''); foreach ((new Producto())->listar(['solo_activos'=>true]) as $producto): ?><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="productos_destacados[]" value="<?= (int)$producto['id_producto'] ?>" <?= in_array((string)$producto['id_producto'], $seleccionados, true) ? 'checked' : '' ?>><?= e($producto['nombre']) ?></label><?php endforeach; ?>
</div></section>
<section class="tarjeta p-6 config-panel" data-config-tab="Web pública"><h3 class="font-semibold">Galería de fotos</h3><p class="mt-1 mb-5 text-sm text-slate-500">Hasta seis fotos. Cambia el orden, el texto o la imagen y marca las que quieres publicar. Eliminar retira la foto de la galería al guardar.</p><div class="grid gap-5 lg:grid-cols-2">
<?php foreach ($galeriaConfig as $foto): $i=$foto['id']; ?>
<fieldset class="rounded-lg border border-slate-200 p-4 space-y-3"><legend class="px-2 font-medium">Foto <?= $i ?></legend>
<?php if ($foto['imagen']): ?><img src="<?= e(asset_url($foto['imagen'])) ?>" alt="Vista previa foto <?= $i ?>" class="h-32 w-full rounded-lg object-cover"><?php endif; ?>
<label class="etiqueta" for="galeria_imagen_<?= $i ?>">Imagen</label><input class="campo" type="file" id="galeria_imagen_<?= $i ?>" name="galeria_imagen_<?= $i ?>" accept="image/png,image/jpeg,image/webp">
<?php foreach (['titulo'=>'Título','descripcion'=>'Descripción','orden'=>'Orden'] as $campo=>$etiqueta): ?><div><label class="etiqueta" for="galeria_<?= $campo ?>_<?= $i ?>"><?= $etiqueta ?></label><input class="campo" id="galeria_<?= $campo ?>_<?= $i ?>" name="galeria_<?= $campo ?>_<?= $i ?>" type="<?= $campo==='orden'?'number':'text' ?>" <?= $campo==='orden'?'min="1" max="6"':'maxlength="'.($campo==='titulo'?100:240).'"' ?> value="<?= e($valores['galeria_'.$campo.'_'.$i] ?? $foto[$campo]) ?>"></div><?php endforeach; ?>
<div class="flex flex-wrap gap-5"><label><input type="checkbox" name="galeria_visible_<?= $i ?>" value="1" <?= ($valores['galeria_visible_'.$i] ?? ($foto['visible']?'1':'0'))==='1'?'checked':'' ?>> Publicar</label><label class="text-red-600"><input type="checkbox" name="galeria_eliminar_<?= $i ?>" value="1"> Eliminar foto</label></div>
</fieldset><?php endforeach; ?></div></section>
