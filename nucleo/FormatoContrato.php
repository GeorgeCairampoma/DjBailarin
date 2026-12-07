<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Formateador legal en español (Perú) para los contratos de DJ George:
 * - Conversión exacta de montos a letras en Soles (ej. "Doscientos veinte con 00/100 Soles")
 * - Fechas largas en español ("Domingo 6 de Diciembre de 2026")
 * - Duración en horas y horarios 12h/24h
 * - Textos por defecto por tipo de contrato ('servicios_dj' | 'alquiler')
 */
final class FormatoContrato
{
    private const DIAS = [
        'Sunday'    => 'Domingo',
        'Monday'    => 'Lunes',
        'Tuesday'   => 'Martes',
        'Wednesday' => 'Miércoles',
        'Thursday'  => 'Jueves',
        'Friday'    => 'Viernes',
        'Saturday'  => 'Sábado',
    ];

    private const MESES = [
        1  => 'enero',
        2  => 'febrero',
        3  => 'marzo',
        4  => 'abril',
        5  => 'mayo',
        6  => 'junio',
        7  => 'julio',
        8  => 'agosto',
        9  => 'septiembre',
        10 => 'octubre',
        11 => 'noviembre',
        12 => 'diciembre',
    ];

    public static function etiquetaTipo(string $tipo): string
    {
        return $tipo === 'alquiler'
            ? 'Alquiler de Equipos'
            : 'Servicios Musicales (DJ)';
    }

    public static function equipamientoPorDefecto(string $tipo): string
    {
        if ($tipo === 'alquiler') {
            return implode("\n", [
                'Sistema de sonido profesional con cableado completo y soportes.',
                'Consola de mezcla y micrófonos inalámbricos.',
            ]);
        }

        return implode("\n", [
            'Controladora DJ profesional y laptop de respaldo musical.',
            'Cableado de audio y conexión hacia el sistema de sonido.',
        ]);
    }

    /** @return array<int, string> */
    public static function lineasEquipamiento(?string $texto, string $tipoContrato): array
    {
        $fuente = trim((string) $texto);
        if ($fuente === '') {
            $fuente = self::equipamientoPorDefecto($tipoContrato);
        }

        $lineas = preg_split('/\r\n|\r|\n/', $fuente) ?: [];
        $resultado = [];
        foreach ($lineas as $linea) {
            $limpia = trim(ltrim(trim($linea), "•-* "));
            if ($limpia !== '') {
                $resultado[] = $limpia;
            }
        }
        return $resultado;
    }

    public static function fechaLarga(?string $fechaIso, bool $conDiaSemana = true): string
    {
        if (!$fechaIso) {
            return date('d') . ' de ' . self::MESES[(int) date('n')] . ' de ' . date('Y');
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr($fechaIso, 0, 10));
        if (!$dt) {
            return $fechaIso;
        }

        $mes = self::MESES[(int) $dt->format('n')];
        $anio = $dt->format('Y');

        if ($conDiaSemana) {
            $diaSemana = self::DIAS[$dt->format('l')] ?? '';
            $diaNum = (int) $dt->format('j');
            return sprintf('%s %d de %s de %s', $diaSemana, $diaNum, ucfirst($mes), $anio);
        }

        return sprintf('%s de %s de %s', $dt->format('d'), $mes, $anio);
    }

    public static function hora12h(?string $hora): string
    {
        if (!$hora) {
            return '-';
        }
        $dt = DateTimeImmutable::createFromFormat('H:i', substr($hora, 0, 5));
        if (!$dt) {
            return $hora;
        }
        $h = $dt->format('g:i');
        $sufijo = $dt->format('a') === 'am' ? 'a. m.' : 'p. m.';
        return $h . ' ' . $sufijo;
    }

    public static function duracionHoras(?string $inicioDt, ?string $finDt): string
    {
        if (!$inicioDt || !$finDt) {
            return '-';
        }
        try {
            $i = new DateTimeImmutable($inicioDt);
            $f = new DateTimeImmutable($finDt);
            $minutos = max(0, (int) round(($f->getTimestamp() - $i->getTimestamp()) / 60));
            $horas = $minutos / 60;
            if (fmod($horas, 1.0) === 0.0) {
                $n = (int) $horas;
                return $n . ($n === 1 ? ' hora' : ' horas');
            }
            return number_format($horas, 1, '.', '') . ' horas';
        } catch (Throwable) {
            return '-';
        }
    }

    public static function montoEnLetrasSoles(float $monto): string
    {
        $monto = max(0.0, round($monto, 2));
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);
        if ($centavos === 100) {
            $entero++;
            $centavos = 0;
        }

        $textoEntero = $entero === 0 ? 'cero' : trim(self::numeroALetras($entero));
        $textoEntero = ucfirst($textoEntero);

        return sprintf('%s con %02d/100 Soles', $textoEntero, $centavos);
    }

    private static function numeroALetras(int $n): string
    {
        if ($n === 0) {
            return '';
        }

        $unidades = [
            '', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
            'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve',
            'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve',
        ];
        $decenas = [
            3 => 'treinta', 4 => 'cuarenta', 5 => 'cincuenta',
            6 => 'sesenta', 7 => 'setenta', 8 => 'ochenta', 9 => 'noventa',
        ];
        $centenas = [
            1 => 'ciento', 2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos',
            5 => 'quinientos', 6 => 'seiscientos', 7 => 'setecientos', 8 => 'ochocientos', 9 => 'novecientos',
        ];

        if ($n < 30) {
            return $unidades[$n];
        }

        if ($n < 100) {
            $d = intdiv($n, 10);
            $r = $n % 10;
            return $decenas[$d] . ($r > 0 ? ' y ' . $unidades[$r] : '');
        }

        if ($n === 100) {
            return 'cien';
        }

        if ($n < 1000) {
            $c = intdiv($n, 100);
            $r = $n % 100;
            return $centenas[$c] . ($r > 0 ? ' ' . self::numeroALetras($r) : '');
        }

        if ($n < 1000000) {
            $m = intdiv($n, 1000);
            $r = $n % 1000;
            if ($m === 1) {
                $parteMil = 'mil';
            } else {
                $parteMil = preg_replace('/uno$/', 'un', self::numeroALetras($m)) . ' mil';
            }
            return $parteMil . ($r > 0 ? ' ' . self::numeroALetras($r) : '');
        }

        $millones = intdiv($n, 1000000);
        $r = $n % 1000000;
        $parteMillon = $millones === 1
            ? 'un millón'
            : preg_replace('/uno$/', 'un', self::numeroALetras($millones)) . ' millones';

        return $parteMillon . ($r > 0 ? ' ' . self::numeroALetras($r) : '');
    }
}
