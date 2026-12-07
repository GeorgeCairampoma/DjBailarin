<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class CalendarioControlador extends ControladorBase
{
    public function index(): void
    {
        $config = Configuracion::todas();

        $this->render('admin/calendario/index', [
            'titulo'     => 'Gestión de Calendario — Panel DJ Bailarín',
            'menuActivo' => 'calendario',
            'config'     => $config,
        ], 'admin');
    }

    public function datosMes(): void
    {
        $anioDefecto = (int) Configuracion::obtener('anio_calendario', '2027');
        $anio = isset($_GET['anio']) ? (int) $_GET['anio'] : $anioDefecto;
        $mes  = isset($_GET['mes']) ? (int) $_GET['mes'] : 1;

        if ($anio < 2025 || $anio > 2035) {
            $anio = $anioDefecto;
        }
        if ($mes < 1 || $mes > 12) {
            $mes = 1;
        }

        $bloqueadas = FechaBloqueada::porMes($anio, $mes);
        $eventos    = Contrato::activosPorMes($anio, $mes, false);

        $this->json([
            'ok'         => true,
            'anio'       => $anio,
            'mes'        => $mes,
            'bloqueadas' => $bloqueadas,
            'eventos'    => $eventos,
        ]);
    }

    public function bloquear(): void
    {
        Csrf::exigirValido(true);

        $fecha  = Validador::texto($_POST['fecha'] ?? '', 10);
        $motivo = Validador::texto($_POST['motivo'] ?? 'No trabajo / No disponible', 150);
        $notas  = Validador::texto($_POST['notas'] ?? '', 500);

        if (!Validador::fechaIso($fecha)) {
            $this->json(['ok' => false, 'error' => 'Fecha inválida.'], 400);
            return;
        }

        // Impedir bloquear si ya hay contratos activos ese día
        $eventos = Contrato::bloquesPublicosPorFecha($fecha);
        if (count($eventos) > 0) {
            $this->json([
                'ok'    => false,
                'error' => 'No puedes bloquear esta fecha porque tiene ' . count($eventos) . ' evento(s) reservado(s). Cancela o mueve los contratos primero.',
            ], 409);
            return;
        }

        FechaBloqueada::bloquear($fecha, $motivo, $notas, Auth::id());
        $this->json(['ok' => true, 'mensaje' => 'Fecha bloqueada correctamente.']);
    }

    public function liberar(): void
    {
        Csrf::exigirValido(true);

        $fecha = Validador::texto($_POST['fecha'] ?? '', 10);
        if (!Validador::fechaIso($fecha)) {
            $this->json(['ok' => false, 'error' => 'Fecha inválida.'], 400);
            return;
        }

        FechaBloqueada::liberarPorFecha($fecha);
        $this->json(['ok' => true, 'mensaje' => 'Fecha liberada y disponible nuevamente.']);
    }
}
