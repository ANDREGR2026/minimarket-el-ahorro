<?php
/** Campos públicos compartidos por el formulario, validación y renderizado. */
class ContenidoWeb
{
    public static function campos(): array
    {
        return [
            'sitio_titulo' => ['Título de la pestaña', 'Tu minimarket de confianza', 100, 'Apariencia'],
            'nosotros_titulo' => ['Título de Nosotros', 'Un negocio local, hecho para su comunidad.', 110, 'Web pública'],
            'nosotros_presentacion' => ['Presentación', 'Una tienda práctica, con productos necesarios y atención de confianza.', 800, 'Web pública'],
            'nosotros_descripcion' => ['Descripción del negocio', 'Cuidamos la variedad, la frescura y el precio para que cada visita sea útil, rápida y agradable.', 800, 'Web pública'],
            'nosotros_historia' => ['Historia', 'Empezamos con una idea clara: tener cerca una tienda donde encontrar lo necesario sin complicaciones.', 1000, 'Web pública'],
            'nosotros_mision' => ['Misión', 'Ofrecer productos frescos, variedad y precios competitivos con una atención ágil y amable.', 1000, 'Web pública'],
            'nosotros_compromiso' => ['Compromiso', 'Escuchar a nuestros clientes y mejorar cada día para seguir siendo una tienda en la que puedes confiar.', 1000, 'Web pública'],
            'nosotros_pie' => ['Texto bajo la foto del local', 'Un lugar cercano para resolver las compras del hogar.', 200, 'Web pública'],
            'galeria_titulo' => ['Título de la galería', 'Conoce nuestro espacio.', 110, 'Web pública'],
            'galeria_descripcion' => ['Descripción de la galería', 'Un recorrido por las zonas que hacen más fácil tu compra diaria.', 240, 'Web pública'],
            'whatsapp' => ['WhatsApp con código de país', '', 15, 'Negocio'],
            'facebook' => ['Facebook (URL https)', '', 400, 'Negocio'],
            'instagram' => ['Instagram (URL https)', '', 400, 'Negocio'],
            'tiktok' => ['TikTok (URL https)', '', 400, 'Negocio'],
            'mapa_consulta' => ['Ubicación del mapa (dirección o coordenadas)', '', 250, 'Negocio'],
            'mapa_enlace' => ['Enlace para llegar (URL https)', '', 500, 'Negocio'],
            'boton_catalogo' => ['Texto del botón de productos', 'Ver productos', 40, 'Web pública'],
            'boton_contacto' => ['Texto del botón de ubicación', 'Cómo llegar', 40, 'Web pública'],
            'destacados_titulo' => ['Título de productos destacados', 'Productos disponibles', 100, 'Web pública'],
            'visitanos_titulo' => ['Título de la sección Visítanos', 'Todo lo esencial, a pocos pasos.', 110, 'Web pública'],
            'visitanos_descripcion' => ['Texto de la sección Visítanos', 'Si necesitas confirmar la disponibilidad de un producto, llámanos antes de venir.', 240, 'Web pública'],
            'comprobante_mensaje' => ['Mensaje de agradecimiento', '¡Gracias por su compra!', 200, 'Comprobantes'],
            'correo_remitente' => ['Nombre del remitente (vacío: nombre comercial)', '', 80, 'Notificaciones'],
            'correo_soporte' => ['Correo de soporte', '', 150, 'Notificaciones'],
        ];
    }

    public static function valor(string $clave): string
    {
        return (new Configuracion())->obtener($clave, self::campos()[$clave][1] ?? '');
    }

    public static function visible(string $clave): bool
    {
        return (new Configuracion())->obtener($clave, '1') === '1';
    }

    public static function imagen(string $clave, string $defecto): string
    {
        $ruta = (new Configuracion())->obtener($clave, '');
        if ($ruta === '__removed__') return '';
        return preg_match('~^assets/img/marca/[a-f0-9]{32}\.(png|jpg|webp)$~D', $ruta) && is_file(ROOT_PATH . '/' . $ruta) ? $ruta : $defecto;
    }

    public static function galeria(): array
    {
        $cfg = new Configuracion(); $items = [];
        $titulos = ['Ingreso y atención', 'Productos del día', 'Hogar y bebidas'];
        $descripciones = ['Una entrada clara para ubicarte y resolver tu compra sin demoras.', 'Abarrotes y esenciales organizados para encontrarlos con facilidad.', 'Opciones para completar lo que necesitas llevar a casa.'];
        for ($i = 1; $i <= 6; $i++) {
            $imagen = self::imagen('galeria_imagen_' . $i, $i <= 3 ? 'assets/img/galeria-minimarket.png' : '');
            $items[] = ['id' => $i, 'imagen' => $imagen, 'titulo' => $cfg->obtener('galeria_titulo_' . $i, $titulos[$i - 1] ?? ''), 'descripcion' => $cfg->obtener('galeria_descripcion_' . $i, $descripciones[$i - 1] ?? ''), 'orden' => (int)$cfg->obtener('galeria_orden_' . $i, (string)$i), 'visible' => $cfg->obtener('galeria_visible_' . $i, $i <= 3 ? '1' : '0') === '1'];
        }
        usort($items, static fn($a, $b) => [$a['orden'], $a['id']] <=> [$b['orden'], $b['id']]);
        return $items;
    }
}
