<?php
require_once __DIR__ . '/../models/Configuracion.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../lib/ContenidoWeb.php';

class ConfiguracionController
{
    public static function validar(array $datos): array
    {
        $valores = [];

        // Campos de texto simples
        $predeterminados = [
            'hero_titulo' => 'Tu compra diaria, bien resuelta.',
            'hero_descripcion' => 'Encuentra productos de uso diario, precios visibles y una atención que te ayuda a salir rápido.',
            'hero_etiqueta' => 'MINIMARKET',
            'horario' => 'Todos los días · 8:00 a. m. a 10:00 p. m.',
            'descripcion_pie' => 'Productos de uso diario, precios claros y una atención cercana para resolver tus compras del día.',
        ];
        foreach ([
            'nombre_comercial' => 80,
            'razon_social'     => 150,
            'telefono'         => 30,
            'direccion'        => 250,
            'email_contacto'   => 150,
            'moneda'           => 5,
            'color_principal'  => 7,
            'color_oscuro'     => 7,
            'hero_titulo'      => 110,
            'hero_descripcion' => 240,
            'hero_etiqueta'    => 70,
            'horario'          => 100,
            'descripcion_pie'  => 240,
        ] as $clave => $maximo) {
            if (!isset($datos[$clave]) && isset($predeterminados[$clave])) $datos[$clave] = $predeterminados[$clave];
            if (!is_string($datos[$clave] ?? null)) {
                throw new InvalidArgumentException('Complete todos los campos.');
            }
            $valor = trim($datos[$clave]);
            if ($valor === '' || mb_strlen($valor) > $maximo || preg_match('/[\x00-\x1f]/', $valor)) {
                throw new InvalidArgumentException('Revise los campos vacíos o demasiado largos.');
            }
            $valores[$clave] = $valor;
        }

        // RUC: 11 dígitos numéricos
        $ruc = trim($datos['ruc'] ?? '');
        if (!preg_match('/^\d{11}$/', $ruc)) {
            throw new InvalidArgumentException('El RUC debe tener exactamente 11 dígitos numéricos.');
        }
        $valores['ruc'] = $ruc;

        if (!preg_match('/^[+0-9 ()-]{6,30}$/D', $valores['telefono'])) {
            throw new InvalidArgumentException('Ingrese un teléfono válido.');
        }
        if (!filter_var($valores['email_contacto'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Ingrese un correo de contacto válido.');
        }
        foreach (['color_principal', 'color_oscuro'] as $clave) {
            if (!preg_match('/^#[a-f0-9]{6}$/iD', $valores[$clave])) {
                throw new InvalidArgumentException('Seleccione colores válidos.');
            }
            $valores[$clave] = strtolower($valores[$clave]);
        }

        // IGV: entero entre 0 y 99
        $igv = (int) ($datos['igv'] ?? 18);
        if ($igv < 0 || $igv > 99) {
            throw new InvalidArgumentException('El IGV debe estar entre 0% y 99%.');
        }
        $valores['igv'] = (string) $igv;

        // Límite de ventas: 50-2000
        $lim = (int) ($datos['ventas_limite'] ?? 200);
        if ($lim < 50 || $lim > 2000) {
            throw new InvalidArgumentException('El límite del historial debe estar entre 50 y 2 000.');
        }
        $valores['ventas_limite'] = (string) $lim;

        // Días de anulación: 0-365
        $dias = (int) ($datos['dias_anulacion'] ?? 0);
        if ($dias < 0 || $dias > 365) {
            throw new InvalidArgumentException('Los días para anular deben estar entre 0 y 365.');
        }
        $valores['dias_anulacion'] = (string) $dias;

        // Stock mínimo por defecto: 1-999
        $stock = (int) ($datos['stock_minimo_def'] ?? 5);
        if ($stock < 1 || $stock > 999) {
            throw new InvalidArgumentException('El stock mínimo por defecto debe estar entre 1 y 999.');
        }
        $valores['stock_minimo_def'] = (string) $stock;

        foreach (ContenidoWeb::campos() as $clave => [$etiqueta, $defecto, $maximo]) {
            $valor = $datos[$clave] ?? $defecto;
            if (!is_string($valor) || mb_strlen($valor) > $maximo || preg_match('/[\x00-\x08\x0b-\x1f]/', $valor)) throw new InvalidArgumentException('Revise el campo: ' . $etiqueta);
            $valor = trim($valor);
            if (in_array($clave, ['facebook', 'instagram', 'tiktok', 'mapa_enlace']) && $valor !== '' && (!filter_var($valor, FILTER_VALIDATE_URL) || parse_url($valor, PHP_URL_SCHEME) !== 'https' || parse_url($valor, PHP_URL_USER) !== null)) throw new InvalidArgumentException('Use una URL https válida en ' . $etiqueta);
            if ($clave === 'correo_soporte' && $valor !== '' && !filter_var($valor, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Ingrese un correo de soporte válido.');
            if ($clave === 'correo_remitente' && preg_match('/[\r\n]/', $valor)) throw new InvalidArgumentException('Nombre de remitente inválido.');
            if ($clave === 'whatsapp' && $valor !== '' && !preg_match('/^[0-9]{8,15}$/D', $valor)) throw new InvalidArgumentException('WhatsApp debe incluir código de país y solo dígitos.');
            $valores[$clave] = $valor;
        }
        foreach (['inicio_categorias', 'inicio_destacados', 'inicio_visitanos', 'pie_inicio', 'pie_nosotros', 'pie_tienda', 'pie_contacto', 'comprobante_logo'] as $clave) $valores[$clave] = ($datos[$clave] ?? '0') === '1' ? '1' : '0';
        $destacados = $datos['productos_destacados'] ?? [];
        if (!is_array($destacados) || count($destacados) > 4) throw new InvalidArgumentException('Seleccione hasta 4 productos destacados.');
        foreach ($destacados as $id) if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) throw new InvalidArgumentException('Producto destacado inválido.');
        $valores['productos_destacados'] = implode(',', array_unique(array_map('intval', $destacados)));
        for ($i = 1; $i <= 6; $i++) {
            foreach (['titulo' => 100, 'descripcion' => 240] as $campo => $max) {
                $clave = 'galeria_' . $campo . '_' . $i; $valor = $datos[$clave] ?? '';
                if (!is_string($valor) || mb_strlen($valor) > $max || preg_match('/[\x00-\x1f]/', $valor)) throw new InvalidArgumentException('Revise los textos de la galería.');
                $valores[$clave] = trim($valor);
            }
            $orden = filter_var($datos['galeria_orden_' . $i] ?? $i, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 6]]);
            if ($orden === false) throw new InvalidArgumentException('El orden de las fotos debe estar entre 1 y 6.');
            $valores['galeria_orden_' . $i] = (string)$orden;
            $valores['galeria_visible_' . $i] = ($datos['galeria_visible_' . $i] ?? '0') === '1' ? '1' : '0';
            if (!empty($datos['galeria_eliminar_' . $i])) { $valores['galeria_imagen_' . $i] = '__removed__'; $valores['galeria_visible_' . $i] = '0'; }
        }
        return $valores;
    }

    public function guardar(array $datos, array $archivos): array
    {
        if (!Auth::esSuperAdministrador()) {
            return ['ok' => false, 'mensaje' => 'No tiene permiso para cambiar la configuración.'];
        }
        $nuevos = [];
        try {
            $valores = self::validar($datos);
            if (!empty($datos['quitar_logo'])) $valores['logo'] = '';
            $reglas = ['logo' => ['maximo' => 2 * 1024 * 1024, 'ancho' => 4096, 'alto' => 4096, 'mensaje' => 'Use un logo de hasta 2 MB.']];
            foreach (array_merge(['imagen_hero', 'imagen_nosotros', 'favicon', 'logo_comprobante'], array_map(static fn($i) => 'galeria_imagen_' . $i, range(1, 6))) as $campo) $reglas[$campo] = ['maximo' => 5 * 1024 * 1024, 'ancho' => 6000, 'alto' => 6000, 'mensaje' => 'Use imágenes de hasta 5 MB.'];
            foreach ($reglas as $campo => $regla) {
                $archivo = $archivos[$campo] ?? [];
                $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
                if ($error === UPLOAD_ERR_NO_FILE) continue;
                if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'] ?? '') || filesize($archivo['tmp_name']) > $regla['maximo']) {
                    throw new InvalidArgumentException($regla['mensaje']);
                }
                $info = @getimagesize($archivo['tmp_name']);
                $tipos = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
                if (!$info || !isset($tipos[$mime]) || $info[0] > $regla['ancho'] || $info[1] > $regla['alto'] || $info['mime'] !== $mime) {
                    throw new InvalidArgumentException('Use una imagen PNG, JPG o WebP con dimensiones permitidas.');
                }
                $carpeta = ROOT_PATH . '/assets/img/marca';
                if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true)) throw new RuntimeException('No se pudo crear la carpeta.');
                $ruta = 'assets/img/marca/' . bin2hex(random_bytes(16)) . '.' . $tipos[$mime];
                $nuevo = ROOT_PATH . '/' . $ruta;
                if (!move_uploaded_file($archivo['tmp_name'], $nuevo)) throw new RuntimeException('No se pudo guardar la imagen.');
                $nuevos[] = $nuevo;
                $valores[$campo] = $ruta;
            }
            (new Configuracion())->guardarVarios($valores);
            return ['ok' => true, 'mensaje' => 'Configuración guardada. Los cambios ya están disponibles en la web y el sistema.'];
        } catch (Throwable $error) {
            foreach ($nuevos as $nuevo) if (is_file($nuevo)) unlink($nuevo);
            return ['ok' => false, 'mensaje' => $error instanceof InvalidArgumentException ? $error->getMessage() : 'No se pudo guardar la configuración. Inténtelo nuevamente.'];
        }
    }
}
