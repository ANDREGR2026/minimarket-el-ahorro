<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/SeguridadCuenta.php';
$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$mensaje = '';
$ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validar($_POST['csrf_token'] ?? '')) $mensaje = 'Recargue la página y vuelva a intentarlo.';
    else {
        $ok = SeguridadCuenta::confirmarCorreo($token);
        $mensaje = $ok ? 'Correo actualizado correctamente.' : 'Este enlace no es válido, venció o ya fue utilizado.';
    }
}
header('Referrer-Policy: no-referrer');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Confirmar correo</title><link rel="stylesheet" href="<?= asset_url('assets/css/tailwind.css') ?>"></head>
<body class="bg-slate-50"><main class="mx-auto max-w-lg p-6"><h1 class="text-2xl font-bold">Confirmar correo electrónico</h1>
<?php if ($mensaje): ?><p role="status" class="my-5"><?= e($mensaje) ?></p><?php endif; ?>
<?php if (!$ok && preg_match('/^[a-f0-9]{64}$/D', $token)): ?>
<p class="my-5">Confirme que desea usar esta dirección para recibir los avisos de su cuenta.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><button class="btn-primario"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18v14H3ZM3 5l9 7 9-7"/></svg><span>Confirmar mi correo</span></button></form>
<?php endif; ?><p class="mt-5"><a href="<?= BASE_URL ?>login">Volver al inicio de sesión</a></p></main></body></html>
