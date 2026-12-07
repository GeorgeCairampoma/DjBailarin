<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class ConfiguracionControlador extends ControladorBase
{
    public function index(): void
    {
        $this->render('admin/configuracion/index', [
            'titulo'     => 'Configuración — Panel DJ Bailarín',
            'menuActivo' => 'configuracion',
            'config'     => Configuracion::todas(),
        ], 'admin');
    }

    public function guardar(): void
    {
        Csrf::exigirValido();

        $whatsapp = preg_replace('/[^0-9]/', '', (string) ($_POST['whatsapp_numero'] ?? ''));
        $margen   = max(0, min(12, (int) ($_POST['margen_horas'] ?? 2)));
        $anio     = (int) ($_POST['anio_calendario'] ?? 2027);
        if ($anio < 2026 || $anio > 2035) {
            $anio = 2027;
        }

        Configuracion::guardarVarias([
            'nombre_marca'               => Validador::texto($_POST['nombre_marca'] ?? 'DJ George "El DJ Bailarín"', 100),
            'subtitulo_marca'            => Validador::texto($_POST['subtitulo_marca'] ?? '', 180),
            'whatsapp_numero'            => $whatsapp !== '' ? $whatsapp : '51993384626',
            'whatsapp_mensaje'           => Validador::texto($_POST['whatsapp_mensaje'] ?? '', 500),
            'moneda_simbolo'             => Validador::texto($_POST['moneda_simbolo'] ?? 'S/', 10),
            'anio_calendario'            => (string) $anio,
            'margen_horas'               => (string) $margen,
            'prestador_nombre'           => Validador::texto($_POST['prestador_nombre'] ?? '', 150),
            'prestador_artistico'        => Validador::texto($_POST['prestador_artistico'] ?? '', 150),
            'prestador_empresa_alquiler' => Validador::texto($_POST['prestador_empresa_alquiler'] ?? '', 150),
            'prestador_dni'              => Validador::texto($_POST['prestador_dni'] ?? '', 30),
            'prestador_telefono'         => Validador::texto($_POST['prestador_telefono'] ?? '', 40),
            'prestador_email'            => Validador::texto($_POST['prestador_email'] ?? '', 150),
            'pago_yape_plin'             => Validador::texto($_POST['pago_yape_plin'] ?? '', 255),
            'pago_banco'                 => Validador::texto($_POST['pago_banco'] ?? '', 255),
        ]);

        $this->flash('exito', 'Configuración guardada correctamente.');
        $this->redirigir('/admin/configuracion');
    }

    public function actualizarAcceso(): void
    {
        Csrf::exigirValido();

        $usuarioId = Auth::id();
        if ($usuarioId === null) {
            $this->redirigir('/admin/login');
        }

        $actual = Usuario::buscarPorId($usuarioId);
        if (!$actual) {
            $this->flash('error', 'No se encontró tu cuenta de usuario.');
            $this->redirigir('/admin/configuracion');
        }

        $nombre         = Validador::texto($_POST['admin_nombre'] ?? $actual['nombre'], 100);
        $email          = strtolower(Validador::texto($_POST['admin_email'] ?? $actual['email'], 150));
        $passwordActual = (string) ($_POST['password_actual'] ?? '');
        $passwordNueva  = (string) ($_POST['password_nueva'] ?? '');
        $passwordConf   = (string) ($_POST['password_confirmar'] ?? '');

        if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Ingresa un nombre y correo electrónico válidos.');
            $this->redirigir('/admin/configuracion');
        }

        if ($passwordActual === '' || !password_verify($passwordActual, (string) $actual['password_hash'])) {
            $this->flash('error', 'La contraseña actual es incorrecta.');
            $this->redirigir('/admin/configuracion');
        }

        $nuevoHash = null;
        if ($passwordNueva !== '' || $passwordConf !== '') {
            if (strlen($passwordNueva) < 8) {
                $this->flash('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
                $this->redirigir('/admin/configuracion');
            }
            if ($passwordNueva !== $passwordConf) {
                $this->flash('error', 'La nueva contraseña y su confirmación no coinciden.');
                $this->redirigir('/admin/configuracion');
            }
            $nuevoHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
        }

        $ok = Usuario::actualizarAcceso($usuarioId, $nombre, $email, $nuevoHash);
        if (!$ok) {
            $this->flash('error', 'Ese correo electrónico ya está en uso por otro usuario.');
            $this->redirigir('/admin/configuracion');
        }

        // Actualizar datos en sesión activa
        $_SESSION['usuario_admin']['nombre'] = $nombre;
        $_SESSION['usuario_admin']['email']  = $email;

        $this->flash('exito', $nuevoHash !== null
            ? 'Contraseña y datos de acceso actualizados correctamente.'
            : 'Datos de acceso actualizados correctamente.');
        $this->redirigir('/admin/configuracion');
    }
}
