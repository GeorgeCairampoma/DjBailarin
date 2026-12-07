<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class DashboardControlador extends ControladorBase
{
    public function index(): void
    {
        $resumen = Contrato::resumenDashboard();
        $config  = Configuracion::todas();

        $this->render('admin/dashboard', [
            'titulo'           => 'Dashboard — Panel DJ Bailarín',
            'menuActivo'       => 'dashboard',
            'config'           => $config,
            'totales'          => $resumen['totales'],
            'proximos'         => $resumen['proximos'],
            'saldosPendientes' => $resumen['saldos_pendientes'],
        ], 'admin');
    }
}
