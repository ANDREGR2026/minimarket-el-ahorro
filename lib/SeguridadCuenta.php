<?php
require_once __DIR__ . '/CorreoSeguridad.php';
require_once __DIR__ . '/../database/Conexion.php';

class SeguridadCuenta
{
    public static function firma(array $usuario): string
    {
        return hash('sha256', ($usuario['password'] ?? '').'|'.($usuario['rol'] ?? '').'|'.($usuario['estado'] ?? '').'|'.($usuario['session_version'] ?? 0));
    }

    public static function navegador(string $ua): string
    {
        $browser = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Firefox/') ? 'Firefox' : (str_contains($ua, 'Chrome/') ? 'Chrome' : (str_contains($ua, 'Safari/') ? 'Safari' : 'Otro navegador')));
        $os = str_contains($ua, 'Android') ? 'Android' : (preg_match('/iPhone|iPad/', $ua) ? 'iOS' : (str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Macintosh') ? 'macOS' : (str_contains($ua, 'Linux') ? 'Linux' : 'Otro sistema'))));
        return $browser.' / '.$os;
    }

    public static function registrarDispositivo(array $usuario): void
    {
        // Solo accesos web; CLI no representa un navegador.
        if (PHP_SAPI === 'cli') return;
        $db = Conexion::conectar();
        $raw = $_COOKIE['minimarket_dispositivo'] ?? '';
        if (!is_string($raw) || !preg_match('/^[a-f0-9]{64}$/D', $raw)) $raw = bin2hex(random_bytes(32));
        $hash = hash('sha256', $raw);
        $ua = self::navegador($_SERVER['HTTP_USER_AGENT'] ?? '');
        $uaHash = hash('sha256', $ua);
        $stmt = $db->prepare('SELECT navegador_hash FROM dispositivos_usuario WHERE id_usuario=? AND token_hash=? AND ultimo_acceso > DATE_SUB(NOW(), INTERVAL 180 DAY)');
        $stmt->execute([$usuario['id_usuario'], $hash]);
        $conocido = $stmt->fetchColumn();
        if (!$conocido || !hash_equals($conocido, $uaHash)) {
            CorreoSeguridad::enviar('dispositivo', $usuario, ['actor' => 'Titular de la cuenta', 'dispositivo' => $ua, 'ip' => $_SERVER['REMOTE_ADDR'] ?? 'No disponible', 'enlace' => CorreoSeguridad::url('recuperar'), 'boton' => 'Recuperar mi acceso']);
        }
        $stmt = $db->prepare('INSERT INTO dispositivos_usuario (id_usuario,token_hash,navegador_hash,creado,ultimo_acceso) VALUES (?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE navegador_hash=VALUES(navegador_hash),ultimo_acceso=NOW()');
        $stmt->execute([$usuario['id_usuario'], $hash, $uaHash]);
        setcookie('minimarket_dispositivo', $raw, ['expires' => time()+180*86400, 'path' => BASE_URL, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
    }

    public static function solicitarCorreo(array $usuario, string $nuevo): bool
    {
        $token = bin2hex(random_bytes(32));
        $stmt = Conexion::conectar()->prepare('INSERT INTO cambios_correo (id_usuario,email_anterior,email_nuevo,token_hash,expira) VALUES (?,?,?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE)) ON DUPLICATE KEY UPDATE email_anterior=VALUES(email_anterior),email_nuevo=VALUES(email_nuevo),token_hash=VALUES(token_hash),expira=VALUES(expira)');
        $stmt->execute([$usuario['id_usuario'], $usuario['email'] ?? null, $nuevo, hash('sha256', $token)]);
        $usuario['email'] = $nuevo;
        return CorreoSeguridad::enviar('verificar_email', $usuario, ['enlace' => CorreoSeguridad::url('confirmar-correo?token='.$token), 'boton' => 'Confirmar correo']);
    }

    public static function confirmarCorreo(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
        $db = Conexion::conectar();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT c.*,u.nombre,u.email,u.estado FROM cambios_correo c JOIN usuarios u ON u.id_usuario=c.id_usuario WHERE c.token_hash=? AND c.expira>NOW() FOR UPDATE');
            $stmt->execute([hash('sha256', $token)]);
            $registro = $stmt->fetch();
            if (!$registro || (int)$registro['estado'] !== 1 || ($registro['email'] ?? '') !== ($registro['email_anterior'] ?? '')) { $db->rollBack(); return false; }
            $ocupado = $db->prepare('SELECT id_usuario FROM usuarios WHERE email=? AND id_usuario<>? LIMIT 1 FOR UPDATE');
            $ocupado->execute([$registro['email_nuevo'], $registro['id_usuario']]);
            if ($ocupado->fetch()) { $db->rollBack(); return false; }
            $stmt = $db->prepare('UPDATE usuarios SET email=?,reset_token_hash=NULL,reset_token_expira=NULL WHERE id_usuario=?');
            $stmt->execute([$registro['email_nuevo'], $registro['id_usuario']]);
            $db->prepare('DELETE FROM cambios_correo WHERE id_usuario=?')->execute([$registro['id_usuario']]);
            $db->commit();
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        CorreoSeguridad::enviar('email', $registro, ['actor' => 'Titular del nuevo correo']);
        $registro['email'] = $registro['email_nuevo'];
        CorreoSeguridad::enviar('email', $registro, ['actor' => 'Titular del nuevo correo']);
        return true;
    }
}
