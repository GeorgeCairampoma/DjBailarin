<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class InicioControlador extends ControladorBase
{
    public function index(): void
    {
        $config = Configuracion::todas();

        $this->render('publico/inicio', [
            'titulo' => ($config['nombre_marca'] ?? 'DJ Bailarín') . ' — Disponibilidad 2027 & Reservas',
            'config' => $config,
        ], 'publico');
    }
}
