<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../middleware/Auth.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../lib/SeguridadCuenta.php';
Auth::check();
$modelo = new Usuario();
$usuario = $modelo->obtenerPorId(Auth::id());
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actual = $modelo->estadoSesion(Auth::id());
    $nueva = (string)($_POST['password'] ?? '');
    if (!csrf_validar($_POST['csrf_token'] ?? '')) $error = 'Recargue la página y vuelva a intentarlo.';
    elseif (!password_verify((string)($_POST['actual'] ?? ''), $actual['password'])) $error = 'La contraseña actual no es correcta.';
    elseif (strlen($nueva) < 6) $error = 'La contraseña nueva debe tener al menos 6 caracteres.';
    elseif ($nueva !== ($_POST['confirmacion'] ?? '')) $error = 'Las contraseñas nuevas no coinciden.';
    elseif (!$modelo->actualizarPassword(Auth::id(), $nueva)) $error = 'No se pudo actualizar la contraseña.';
    else {
        $enviado = CorreoSeguridad::enviar('password', $usuario, ['enlace' => CorreoSeguridad::url('recuperar'), 'boton' => 'Recuperar mi acceso']);
        // Cierra las demás sesiones; conserva la sesión que confirmó la contraseña actual.
        session_regenerate_id(true);
        $_SESSION['usuario']['firma'] = SeguridadCuenta::firma($modelo->estadoSesion(Auth::id()));
        flash($enviado ? 'exito' : 'aviso', 'Contraseña actualizada. Las demás sesiones se han cerrado.' . ($enviado ? ' Se envió un aviso a su correo.' : ' No se pudo enviar el aviso a su correo registrado.'));
        redirigir('mi-cuenta');
    }
}
$titulo = 'Seguridad de mi cuenta';
$activo = '';
require __DIR__ . '/../components/layout_inicio.php';
require __DIR__ . '/../components/flash.php';
?>
<div class="cuenta-seguridad">
<p class="mb-6 text-sm text-slate-500">Gestiona tu contraseña y los avisos de seguridad de tu acceso.</p>
<div class="cuenta-grid">
<section class="tarjeta p-6">
<div class="mb-6"><h3 class="text-lg font-semibold">Cambiar contraseña</h3><p class="mt-1 text-sm text-slate-500">Elige una contraseña que no uses en otros servicios.</p></div>
<?php if ($error): ?><p class="alerta-error mb-5" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" id="cuenta-password" class="space-y-5"><?= csrf_field() ?>
<div class="cuenta-campos">
<?php foreach (['actual' => 'Contraseña actual', 'password' => 'Nueva contraseña', 'confirmacion' => 'Confirmar contraseña'] as $id => $etiqueta): ?>
<div><label for="<?= $id ?>" class="etiqueta"><?= $etiqueta ?></label><div class="cuenta-password"><input class="campo" type="password" id="<?= $id ?>" name="<?= $id ?>" autocomplete="<?= $id === 'actual' ? 'current-password' : 'new-password' ?>" <?= $id !== 'actual' ? 'minlength="6"' : '' ?> <?= $id === 'password' ? 'aria-describedby="password-ayuda"' : '' ?> required><button type="button" class="cuenta-ver" data-password="<?= $id ?>" aria-controls="<?= $id ?>" aria-label="Mostrar <?= strtolower($etiqueta) ?>" aria-pressed="false"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
<?php endforeach; ?>
</div>
<p id="password-ayuda" class="text-xs text-slate-500">Mínimo 6 caracteres. Combina palabras, números y símbolos para reforzarla.</p>
<div class="cuenta-aviso"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6ZM8 12l3 3 5-6"/></svg><div><p class="font-medium">Tu sesión actual seguirá abierta</p><p>Al guardar, se cerrarán las demás sesiones y se enviará un aviso a tu correo.</p></div></div>
<div class="flex justify-end border-t border-slate-100 pt-5"><button class="btn-primario" type="submit"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 3h13l3 3v15H4ZM8 3v6h8V3M8 21v-8h8v8"/></svg><span>Actualizar contraseña</span></button></div>
</form></section>
<aside class="tarjeta p-6 cuenta-correo"><h3 class="text-lg font-semibold">Avisos de seguridad</h3><p class="mt-1 text-sm text-slate-500">Enviaremos las notificaciones a:</p><p class="cuenta-email"><?= e($usuario['email'] ?: 'Correo aún no configurado') ?></p><div class="border-t border-slate-100 pt-4"><p class="text-sm font-medium">¿Necesitas cambiar tu correo?</p><p class="mt-2 text-sm text-slate-500">Solicita la actualización al administrador responsable de los usuarios.</p></div></aside>
</div></div>
<?php $scripts = ['assets/js/mi-cuenta.js']; require __DIR__ . '/../components/layout_fin.php'; ?>
