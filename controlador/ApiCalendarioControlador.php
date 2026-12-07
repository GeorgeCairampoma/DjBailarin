<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * API pública del calendario de disponibilidad (sin exponer datos privados de clientes).
 */
final class ApiCalendarioControlador extends ControladorBase
{
    public function mes(): void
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
        $eventos    = Contrato::activosPorMes($anio, $mes, true);

        $totalDias = (int) date('t', strtotime(sprintf('%04d-%02d-01', $anio, $mes)));
        $hoy = date('Y-m-d');
        $dias = [];

        for ($d = 1; $d <= $totalDias; $d++) {
            $fecha = sprintf('%04d-%02d-%02d', $anio, $mes, $d);

            if ($fecha < $hoy) {
                $dias[$fecha] = [
                    'estado'   => 'pasado',
                    'etiqueta' => 'Fecha pasada',
                    'bloques'  => [],
                ];
                continue;
            }

            if (isset($bloqueadas[$fecha])) {
                $dias[$fecha] = [
                    'estado'  => 'bloqueado',
                    'etiqueta' => 'No disponible',
                    'bloques' => [],
                ];
                continue;
            }

            if (isset($eventos[$fecha])) {
                $esDiaCompleto = false;
                foreach ($eventos[$fecha] as $ev) {
                    if (!empty($ev['dia_completo'])) {
                        $esDiaCompleto = true;
                        break;
                    }
                }

                $dias[$fecha] = [
                    'estado'       => $esDiaCompleto ? 'reservado' : 'parcial',
                    'etiqueta'     => $esDiaCompleto ? 'Reservado (Día completo)' : 'Horario reservado (otros turnos posibles)',
                    'dia_completo' => $esDiaCompleto,
                    'bloques'      => $eventos[$fecha],
                ];
                continue;
            }

            $dias[$fecha] = [
                'estado'   => 'disponible',
                'etiqueta' => 'Disponible',
                'bloques'  => [],
            ];
        }

        $this->json([
            'ok'           => true,
            'anio'         => $anio,
            'mes'          => $mes,
            'margen_horas' => (int) Configuracion::obtener('margen_horas', '2'),
            'dias'         => $dias,
        ]);
    }

    public function detalleDia(): void
    {
        $fecha = Validador::texto($_GET['fecha'] ?? '', 10);
        if (!Validador::fechaIso($fecha)) {
            $this->json(['ok' => false, 'error' => 'Fecha inválida.'], 400);
            return;
        }

        $bloqueo = FechaBloqueada::buscarPorFecha($fecha);
        if ($bloqueo !== null) {
            $this->json([
                'ok'     => true,
                'fecha'  => $fecha,
                'estado' => 'bloqueado',
                'motivo' => 'Fecha no disponible',
                'bloques' => [],
            ]);
            return;
        }

        $bloques = Contrato::bloquesPublicosPorFecha($fecha);
        $diaCompleto = false;
        foreach ($bloques as $b) {
            if (!empty($b['dia_completo'])) {
                $diaCompleto = true;
                break;
            }
        }

        $estado = count($bloques) === 0
            ? 'disponible'
            : ($diaCompleto ? 'reservado' : 'parcial');

        $this->json([
            'ok'           => true,
            'fecha'        => $fecha,
            'estado'       => $estado,
            'dia_completo' => $diaCompleto,
            'margen_horas' => (int) Configuracion::obtener('margen_horas', '2'),
            'bloques'      => $bloques,
        ]);
    }
}
