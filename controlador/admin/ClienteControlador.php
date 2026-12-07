<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class ClienteControlador extends ControladorBase
{
    public function index(): void
    {
        $q = Validador::texto($_GET['q'] ?? '', 100);
        $clientes = Cliente::listar($q);

        $this->render('admin/clientes/index', [
            'titulo'     => 'Clientes — Panel DJ Bailarín',
            'menuActivo' => 'clientes',
            'config'     => Configuracion::todas(),
            'clientes'   => $clientes,
            'busqueda'   => $q,
        ], 'admin');
    }

    public function guardar(): void
    {
        Csrf::exigirValido();

        $datos = [
            'nombre_completo'     => Validador::texto($_POST['nombre_completo'] ?? '', 150),
            'documento_identidad' => Validador::texto($_POST['documento_identidad'] ?? '', 30),
            'telefono'            => Validador::texto($_POST['telefono'] ?? '', 30),
            'email'               => Validador::texto($_POST['email'] ?? '', 150),
            'domicilio'           => Validador::texto($_POST['domicilio'] ?? '', 255),
            'representante_firma' => Validador::texto($_POST['representante_firma'] ?? '', 150),
            'notas'               => Validador::texto($_POST['notas'] ?? '', 1000),
        ];

        if ($datos['nombre_completo'] === '' || $datos['telefono'] === '') {
            $this->flash('error', 'Nombre completo y teléfono son obligatorios.');
            $this->redirigir('/admin/clientes');
        }

        if (!Validador::email($datos['email'])) {
            $this->flash('error', 'El correo electrónico no es válido.');
            $this->redirigir('/admin/clientes');
        }

        Cliente::crear($datos);
        $this->flash('exito', 'Cliente registrado correctamente.');
        $this->redirigir('/admin/clientes');
    }

    /** @param array<string, mixed> $params */
    public function actualizar(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        if (!Cliente::buscarPorId($id)) {
            $this->flash('error', 'Cliente no encontrado.');
            $this->redirigir('/admin/clientes');
        }

        $datos = [
            'nombre_completo'     => Validador::texto($_POST['nombre_completo'] ?? '', 150),
            'documento_identidad' => Validador::texto($_POST['documento_identidad'] ?? '', 30),
            'telefono'            => Validador::texto($_POST['telefono'] ?? '', 30),
            'email'               => Validador::texto($_POST['email'] ?? '', 150),
            'domicilio'           => Validador::texto($_POST['domicilio'] ?? '', 255),
            'representante_firma' => Validador::texto($_POST['representante_firma'] ?? '', 150),
            'notas'               => Validador::texto($_POST['notas'] ?? '', 1000),
        ];

        if ($datos['nombre_completo'] === '' || $datos['telefono'] === '') {
            $this->flash('error', 'Nombre completo y teléfono son obligatorios.');
            $this->redirigir('/admin/clientes');
        }

        Cliente::actualizar($id, $datos);
        $this->flash('exito', 'Datos del cliente actualizados.');
        $this->redirigir('/admin/clientes');
    }

    /** @param array<string, mixed> $params */
    public function eliminar(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        if (Cliente::eliminar($id)) {
            $this->flash('exito', 'Cliente eliminado.');
        } else {
            $this->flash('error', 'No se puede eliminar un cliente que tiene contratos asociados.');
        }
        $this->redirigir('/admin/clientes');
    }
}
