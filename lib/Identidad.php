<?php
require_once __DIR__ . '/../models/Configuracion.php';

class Identidad
{
    public static function logo(): string
    {
        $ruta = (new Configuracion())->obtener('logo', '');
        return preg_match('~^assets/img/marca/[a-f0-9]{32}\.(png|jpg|webp)$~D', $ruta)
            && is_file(ROOT_PATH . '/' . $ruta) ? $ruta : 'assets/img/favicon.svg';
    }

    public static function hero(): string
    {
        $ruta = (new Configuracion())->obtener('imagen_hero', '');
        return preg_match('~^assets/img/marca/[a-f0-9]{32}\.(png|jpg|webp)$~D', $ruta)
            && is_file(ROOT_PATH . '/' . $ruta) ? $ruta : 'assets/img/login-hero.jpg';
    }

    public static function css(array $datos): string
    {
        $css = '';
        $marca = $datos['color_principal'] ?? '#257aeb';
        if (preg_match('/^#[a-f0-9]{6}$/iD', $marca) && strtolower($marca) !== '#257aeb') {
            $rgb = array_map('hexdec', str_split(substr($marca, 1), 2));
            foreach ([50 => .94, 100 => .86, 200 => .72, 300 => .52, 400 => .32, 500 => .14, 600 => 0, 700 => -.15, 800 => -.3, 900 => -.45, 950 => -.65] as $tono => $mezcla) {
                $partes = array_map(static fn($v) => (int) round($mezcla >= 0 ? $v + (255 - $v) * $mezcla : $v * (1 + $mezcla)), $rgb);
                $css .= '--color-marca-' . $tono . ':rgb(' . implode(' ', $partes) . ');';
            }
        }
        $oscuro = $datos['color_oscuro'] ?? '#0f172b';
        if (preg_match('/^#[a-f0-9]{6}$/iD', $oscuro) && strtolower($oscuro) !== '#0f172b') {
            $css .= '--color-slate-900:' . $oscuro . ';--color-slate-950:' . $oscuro . ';';
        }
        return $css === '' ? '' : '<style>:root{' . $css . '}</style>';
    }
}
