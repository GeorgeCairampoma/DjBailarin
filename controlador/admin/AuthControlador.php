<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class AuthControlador extends ControladorBase
{
    public function mostrarLogin(): void
    {
        if (Auth::autenticado()) {
            $this->redirigir('/admin/dashboard');
        }

        $this->render('admin/login', [
            'titulo' => 'Acceso Administrativo — DJ Bailarín',
            'config' => Configuracion::todas(),
        ], null);
    }

    public function autenticar(): void
    {
        Csrf::exigirValido();

        $email    = strtolower(Validador::texto($_POST['email'] ?? '', 150));
        $password = (string) ($_POST['password'] ?? '');
        $ip       = $this->ipCliente();

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $this->flash('error', 'Ingresa un correo electrónico y contraseña válidos.');
            $this->redirigir('/admin/login');
        }

        $bloqueadoHasta = IntentoLogin::estaBloqueado($ip, $email);
        if ($bloqueadoHasta !== null) {
            $this->flash('error', 'Demasiados intentos fallidos. Intenta nuevamente después de las ' . substr($bloqueadoHasta, 11, 5) . '.');
            $this->redirigir('/admin/login');
        }

        $usuario = Usuario::buscarPorEmail($email);

        if (!$usuario || (int) $usuario['activo'] !== 1 || !password_verify($password, (string) $usuario['password_hash'])) {
            IntentoLogin::registrarFallo($ip, $email);
            $this->flash('error', 'Credenciales incorrectas.');
            $this->redirigir('/admin/login');
        }

        IntentoLogin::limpiar($ip, $email);
        Usuario::registrarUltimoLogin((int) $usuario['id']);
        Auth::iniciar($usuario);

        $this->flash('exito', 'Bienvenido, ' . $usuario['nombre'] . '.');
        $this->redirigir('/admin/dashboard');
    }

    public function cerrarSesion(): void
    {
        Csrf::exigirValido();
        Auth::cerrar();
        $this->redirigir('/admin/login');
    }
}
