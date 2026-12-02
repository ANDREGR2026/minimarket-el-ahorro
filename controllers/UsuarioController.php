<?php

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../lib/SeguridadCuenta.php';

/**
 * Mantenimiento de los usuarios del sistema. Accesible a Administrador y
 * SuperAdministrador; solo este último puede conceder el rol Administrador.
 * Administrador y SuperAdministrador pueden conceder Cajero o Almacenero.
 */
class UsuarioController
{
    private $modelo;

    public function __construct()
    {
        $this->modelo = new Usuario();
    }

    public function listar($busqueda = '', $rol = '')
    {
        return $this->modelo->listar($busqueda, $rol);
    }

    public function obtener($id)
    {
        return $this->modelo->obtenerPorId($id);
    }

    /**
     * @param array  $datos     datos del formulario
     * @param string $rolActor  rol de quien realiza la operación; solo un
     *                          SuperAdministrador puede conceder el rol Administrador.
     *                          Nadie puede conceder SuperAdministrador desde aquí.
     */
    public function guardar($datos, $rolActor = 'SuperAdministrador')
    {
        $id       = !empty($datos['id_usuario']) ? (int) $datos['id_usuario'] : null;
        $nombre   = trim($datos['nombre'] ?? '');
        $usuario  = trim($datos['usuario'] ?? '');
        $password = $datos['password'] ?? '';
        $rolSolicitado = $datos['rol'] ?? 'Cajero';
        $estado   = isset($datos['estado']) ? (int) $datos['estado'] : 1;
        $email = trim($datos['email'] ?? '');
        if ($email !== '' && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            return ['ok' => false, 'mensaje' => 'Ingrese un correo electrónico válido de hasta 100 caracteres.'];
        }
        if ($email !== '' && $this->modelo->emailEnUso($email, $id)) {
            return ['ok' => false, 'mensaje' => 'Ese correo ya está asociado a otro usuario.'];
        }

        $existente = null;

        if ($id !== null) {
            $existente = $this->modelo->obtenerPorId($id);
            if (!$existente) return ['ok' => false, 'mensaje' => 'El usuario solicitado no existe.'];
            if ((int)($_SESSION['usuario']['id_usuario'] ?? 0) === $id && $estado === 0) {
                return ['ok' => false, 'mensaje' => 'No puede desactivar su propio usuario.'];
            }

            if ($existente && $existente['rol'] === 'SuperAdministrador') {
                return ['ok' => false, 'mensaje' => 'No se puede modificar la cuenta SuperAdministrador.'];
            }
        }

        // Solo un SuperAdministrador puede conceder el rol Administrador; el resto
        // de roles asignables (Cajero, Almacenero) los concede cualquier Administrador.
        $rolesAsignables = $rolActor === 'SuperAdministrador'
            ? ['Cajero', 'Almacenero', 'Administrador']
            : ['Cajero', 'Almacenero'];

        if ($existente && $existente['rol'] === 'Administrador' && $rolActor !== 'SuperAdministrador') {
            // Un Administrador no puede ascender ni degradar a otro Administrador:
            // solo puede tocar sus demas datos (nombre, usuario, contrasena, estado).
            $rol = 'Administrador';
        } else {
            $rol = in_array($rolSolicitado, $rolesAsignables, true) ? $rolSolicitado : 'Cajero';
        }

        if ($nombre === '') {
            return ['ok' => false, 'mensaje' => 'El nombre completo es obligatorio.'];
        }

        if ($usuario === '') {
            return ['ok' => false, 'mensaje' => 'El nombre de usuario es obligatorio.'];
        }

        if (!preg_match('/^[a-zA-Z0-9._]{4,50}$/', $usuario)) {
            return [
                'ok'      => false,
                'mensaje' => 'El usuario debe tener entre 4 y 50 caracteres y solo letras, números, punto o guión bajo.',
            ];
        }

        if ($this->modelo->usuarioExiste($usuario, $id)) {
            return ['ok' => false, 'mensaje' => 'Ese nombre de usuario ya está en uso.'];
        }

        // Al crear siempre se pide contrasena; al editar solo si se quiere cambiar
        if ($id === null && $password === '' && $email === '') {
            return ['ok' => false, 'mensaje' => 'Ingrese una contraseña para el nuevo usuario.'];
        }

        if ($password !== '' && strlen($password) < 6) {
            return ['ok' => false, 'mensaje' => 'La contraseña debe tener al menos 6 caracteres.'];
        }

        if ($id === null) {
            // Con correo, la contraseña inicial solo la establece el destinatario.
            $idNuevo = $this->modelo->crear($nombre, $usuario, $email !== '' ? bin2hex(random_bytes(32)) : $password, $rol, $email ?: null);
            $enviado = true;
            if ($email !== '') {
                $token = bin2hex(random_bytes(32));
                $this->modelo->guardarTokenReset($idNuevo, hash('sha256', $token), date('Y-m-d H:i:s', time()+86400));
                $enviado = CorreoSeguridad::enviar('invitacion', ['id_usuario' => $idNuevo, 'nombre' => $nombre, 'email' => $email], ['rol' => $rol, 'enlace' => CorreoSeguridad::url('restablecer?token='.$token), 'boton' => 'Establecer mi contraseña']);
            }
            return ['ok' => true, 'mensaje' => 'Usuario registrado correctamente.'.($email === '' ? '' : ($enviado ? ' Se envió la invitación a su correo.' : ' No se pudo enviar la invitación; el usuario puede solicitar un enlace desde Recuperar contraseña.'))];
        }

        // El sistema no puede quedarse sin ningun administrador activo
        $perderiaAdmin = ($rol !== 'Administrador' || $estado === 0);

        if ($perderiaAdmin && $this->modelo->contarAdministradoresActivos($id) === 0) {
            return [
                'ok'      => false,
                'mensaje' => 'Debe existir al menos un administrador activo en el sistema.',
            ];
        }

        $guardado = $this->modelo->actualizar($id, $nombre, $usuario, $rol, $estado, $password);
        if (!$guardado) return ['ok' => false, 'mensaje' => 'No se pudo actualizar el usuario.'];
        $avisos = [];
        if ($password !== '') {
            $this->modelo->limpiarTokenReset($id);
            $evento = (int)($_SESSION['usuario']['id_usuario'] ?? 0) === $id ? 'password' : 'password_admin';
            $avisos[] = CorreoSeguridad::enviar($evento, $existente, ['enlace' => CorreoSeguridad::url('recuperar'), 'boton' => 'Recuperar mi acceso']);
        }
        if ((int)$existente['estado'] !== $estado) $avisos[] = CorreoSeguridad::enviar($estado === 1 ? 'reactivada' : 'desactivada', $existente);
        if ($existente['rol'] !== $rol) $avisos[] = CorreoSeguridad::enviar('rol', $existente, ['rol_anterior' => $existente['rol'], 'rol' => $rol]);
        $correoPendiente = $email !== '' && strcasecmp($email, $existente['email'] ?? '') !== 0;
        if ($correoPendiente) $avisos[] = SeguridadCuenta::solicitarCorreo($existente, $email);
        $nota = $correoPendiente ? ' El nuevo correo debe confirmarse; el anterior se conserva hasta entonces.' : '';
        if (in_array(false, $avisos, true)) $nota .= ' Algún aviso no pudo enviarse. Revise el correo del usuario y la configuración SMTP.';

        return ['ok' => true, 'mensaje' => ($password !== ''
            ? 'Usuario y contraseña actualizados correctamente. La próxima vez que inicie sesión deberá usar la nueva contraseña.'
            : 'Usuario actualizado correctamente. Se conservó la contraseña actual.') . $nota];
    }

    public function cambiarEstado($id, $estado, $idUsuarioActual)
    {
        $id     = (int) $id;
        $estado = (int) $estado;

        if ($id === (int) $idUsuarioActual && $estado === 0) {
            return ['ok' => false, 'mensaje' => 'No puede desactivar su propio usuario.'];
        }

        $existente = $this->modelo->obtenerPorId($id);
        if (!$existente || !in_array($estado, [0, 1], true)) return ['ok' => false, 'mensaje' => 'Usuario o estado no válido.'];

        if ($existente && $existente['rol'] === 'SuperAdministrador') {
            return ['ok' => false, 'mensaje' => 'No se puede modificar la cuenta SuperAdministrador.'];
        }

        if ($estado === 0 && $this->modelo->contarAdministradoresActivos($id) === 0) {
            return [
                'ok'      => false,
                'mensaje' => 'Debe existir al menos un administrador activo en el sistema.',
            ];
        }

        if (!$this->modelo->cambiarEstado($id, $estado)) return ['ok' => false, 'mensaje' => 'No se pudo cambiar el estado.'];
        $aviso = true;
        if ((int)$existente['estado'] !== $estado) $aviso = CorreoSeguridad::enviar($estado === 1 ? 'reactivada' : 'desactivada', $existente);

        return [
            'ok'      => true,
            'mensaje' => ($estado === 1 ? 'Usuario activado.' : 'Usuario desactivado.') . ($aviso ? '' : ' No se pudo enviar el aviso al correo registrado.'),
        ];
    }
}
