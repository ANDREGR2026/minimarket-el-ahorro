<?php
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/../models/Configuracion.php';

/** Plantillas compartidas. Nunca recibe ni incorpora contraseñas. */
class CorreoSeguridad
{
    public const EVENTOS = [
        'recuperacion' => 'Restablezca su contraseña',
        'password' => 'Su contraseña fue actualizada',
        'password_admin' => 'Un administrador cambió su contraseña',
        'dispositivo' => 'Inicio de sesión en un navegador nuevo',
        'invitacion' => 'Su cuenta está lista: establezca su contraseña',
        'desactivada' => 'Su cuenta fue desactivada',
        'reactivada' => 'Su cuenta fue reactivada',
        'rol' => 'Los permisos de su cuenta cambiaron',
        'verificar_email' => 'Confirme su nuevo correo electrónico',
        'email' => 'El correo de su cuenta fue actualizado',
    ];

    public static function url(string $ruta): string
    {
        // No confiar en HTTP_HOST para enlaces enviados por correo.
        $base = rtrim(getenv('APP_URL') ?: 'http://localhost/MINIMARKET', '/');
        return $base . '/' . ltrim($ruta, '/');
    }

    public static function plantilla(string $evento, array $datos, array $marca = []): string
    {
        if (!isset(self::EVENTOS[$evento])) throw new InvalidArgumentException('Evento desconocido.');
        $e = static fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $nombre = $marca['nombre_comercial'] ?? 'EL AHORRO';
        $color = $marca['color_principal'] ?? '#257aeb';
        if (!preg_match('/^#[a-f0-9]{6}$/iD', $color)) $color = '#257aeb';
        $mensajes = [
            'recuperacion' => 'Recibimos una solicitud para restablecer su contraseña. El enlace vence en 30 minutos y solo puede utilizarse una vez. Si no solicitó este cambio, ignore este mensaje: su contraseña no cambiará.',
            'password' => 'Su contraseña se actualizó correctamente. Use la nueva contraseña la próxima vez que inicie sesión. Las sesiones anteriores han quedado invalidadas.',
            'password_admin' => 'Un administrador actualizó la contraseña de su cuenta. Las sesiones anteriores han quedado invalidadas. Puede usar la recuperación de acceso para establecer una contraseña propia.',
            'dispositivo' => 'Detectamos un acceso correcto desde un navegador que no estaba reconocido. Si fue usted, no necesita hacer nada. Borrar las cookies o usar navegación privada también puede generar este aviso.',
            'invitacion' => 'Se creó una cuenta para usted. Establezca su contraseña con el siguiente enlace, válido durante 24 horas y para un solo uso. Nunca enviamos contraseñas por correo.',
            'desactivada' => 'Un administrador desactivó su cuenta. Ya no puede iniciar sesión y sus sesiones anteriores han quedado invalidadas. Sus registros e historial se conservan. Contacte al administrador si necesita revisar esta decisión.',
            'reactivada' => 'Su cuenta está activa nuevamente. Ya puede iniciar sesión. Si no recuerda su contraseña, utilice la recuperación de acceso.',
            'rol' => 'Un administrador modificó su rol. Sus sesiones anteriores han quedado invalidadas; inicie sesión nuevamente para aplicar los permisos actualizados.',
            'verificar_email' => 'Se solicitó usar esta dirección como correo de su cuenta. Confirme la solicitud con el enlace de un solo uso, válido durante 30 minutos. El correo anterior se mantiene hasta la confirmación.',
            'email' => 'Se confirmó el cambio de correo de su cuenta. A partir de ahora, los avisos se enviarán a la nueva dirección. Si no reconoce el cambio, contacte al administrador inmediatamente.',
        ];
        $filas = '';
        foreach (['nombre' => 'Usuario', 'fecha' => 'Fecha y hora (Lima)', 'actor' => 'Realizado por', 'dispositivo' => 'Navegador / sistema', 'ip' => 'Dirección IP', 'rol_anterior' => 'Rol anterior', 'rol' => 'Rol actual', 'motivo' => 'Motivo'] as $key => $label) {
            if (!empty($datos[$key])) $filas .= '<tr><td style="padding:8px;color:#64748b">'.$e($label).'</td><td style="padding:8px">'.$e($datos[$key]).'</td></tr>';
        }
        $accion = '';
        if (!empty($datos['enlace']) && preg_match('~^https?://~i', $datos['enlace'])) {
            $url = $e($datos['enlace']);
            $accion = '<p style="margin:28px 0"><a style="background:'.$color.';color:white;padding:12px 20px;border-radius:8px;text-decoration:none;display:inline-block" href="'.$url.'">'.$e($datos['boton'] ?? 'Revisar mi cuenta').'</a></p><p style="font-size:12px;overflow-wrap:anywhere">Si el botón no funciona, copie este enlace: <a href="'.$url.'">'.$url.'</a></p>';
        }
        $soporte = $marca['correo_soporte'] ?? '';
        $contacto = filter_var($soporte, FILTER_VALIDATE_EMAIL) ? '<p>Soporte: <a href="mailto:'.$e($soporte).'">'.$e($soporte).'</a></p>' : '';
        $logo = '';
        $rutaLogo = $marca['logo'] ?? '';
        if (preg_match('~^assets/img/marca/[a-f0-9]{32}\.(png|jpg|webp)$~D', $rutaLogo)) $logo = '<img src="'.$e(self::url($rutaLogo)).'" width="40" height="40" alt="" style="vertical-align:middle;margin-right:12px">';
        $prueba = !empty($datos['prueba']) ? '<p style="padding:12px;background:#fff7ed;color:#9a3412"><strong>DEMOSTRACIÓN.</strong> Datos ficticios. No se modificó ninguna cuenta. Los enlaces no realizan cambios.</p>' : '';
        return '<!doctype html><html lang="es"><body style="margin:0;background:#f1f5f9;font-family:Arial,sans-serif;color:#0f172b"><table role="presentation" width="100%"><tr><td align="center" style="padding:24px 12px"><table role="presentation" width="560" style="width:100%;max-width:560px;background:white;border:1px solid #e2e8f0;border-radius:12px"><tr><td style="padding:24px;background:'.$color.';color:white;font-size:20px;font-weight:bold">'.$logo.$e($nombre).'</td></tr><tr><td style="padding:28px">'.$prueba.'<p style="font-size:12px;color:#64748b">SEGURIDAD DE SU CUENTA</p><h1 style="font-size:23px;line-height:1.3">'.$e(self::EVENTOS[$evento]).'</h1><p style="line-height:1.7">'.$e($mensajes[$evento]).'</p><table width="100%" style="font-size:14px;background:#f8fafc;border-radius:8px">'.$filas.'</table>'.$accion.$contacto.'<p style="font-size:13px;line-height:1.6;color:#475569">Si no reconoce esta actividad, contacte al administrador del minimarket. No comparta contraseñas ni enlaces de recuperación.</p></td></tr><tr><td style="padding:20px 28px;border-top:1px solid #e2e8f0;color:#64748b;font-size:12px">Mensaje automático de '.$e($nombre).'. No responda a este correo.</td></tr></table></td></tr></table></body></html>';
    }

    public static function enviar(string $evento, array $usuario, array $datos = []): bool
    {
        if (!filter_var($usuario['email'] ?? '', FILTER_VALIDATE_EMAIL)) return false;
        try {
            $marca = (new Configuracion())->todos();
            $datos += ['nombre' => $usuario['nombre'] ?? '', 'fecha' => date('d/m/Y H:i:s'), 'actor' => $_SESSION['usuario']['nombre'] ?? 'Titular de la cuenta'];
            $ok = Mailer::enviar($usuario['email'], self::EVENTOS[$evento].' — '.($marca['nombre_comercial'] ?? 'Minimarket'), self::plantilla($evento, $datos, $marca));
            if (!$ok) error_log('Aviso de seguridad no enviado: '.$evento.' usuario '.($usuario['id_usuario'] ?? 0));
            return $ok;
        } catch (Throwable $e) {
            error_log('Fallo de notificación de seguridad: '.$evento);
            return false; // Un fallo SMTP no revierte una operación ya confirmada.
        }
    }
}
