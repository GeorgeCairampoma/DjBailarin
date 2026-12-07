<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Validaciones reutilizables de entradas de formularios y horarios.
 */
final class Validador
{
    public static function texto(mixed $valor, int $max = 255): string
    {
        $limpio = trim((string) $valor);
        return mb_substr($limpio, 0, $max);
    }

    public static function fechaIso(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }

    public static function horaHi(string $hora): bool
    {
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora)) {
            return false;
        }
        $partes = explode(':', $hora);
        $h = (int) $partes[0];
        $m = (int) $partes[1];
        return $h >= 0 && $h <= 23 && $m >= 0 && $m <= 59;
    }

    /**
     * Construye el rango DateTime exacto (inicio_dt, fin_dt).
     * Si hora_fin <= hora_inicio, se asume que el evento cruza la medianoche (termina al día siguiente).
     *
     * @return array{inicio: DateTimeImmutable, fin: DateTimeImmutable, cruza_medianoche: bool}|null
     */
    public static function rangoEvento(string $fecha, string $horaInicio, string $horaFin): ?array
    {
        if (!self::fechaIso($fecha) || !self::horaHi($horaInicio) || !self::horaHi($horaFin)) {
            return null;
        }

        $hIni = substr($horaInicio, 0, 5);
        $hFin = substr($horaFin, 0, 5);

        $inicio = DateTimeImmutable::createFromFormat('Y-m-d H:i', "{$fecha} {$hIni}");
        $fin    = DateTimeImmutable::createFromFormat('Y-m-d H:i', "{$fecha} {$hFin}");

        if (!$inicio || !$fin) {
            return null;
        }

        $cruzaMedianoche = false;
        if ($fin <= $inicio) {
            $fin = $fin->modify('+1 day');
            $cruzaMedianoche = true;
        }

        return [
            'inicio'           => $inicio,
            'fin'              => $fin,
            'cruza_medianoche' => $cruzaMedianoche,
        ];
    }

    public static function monto(mixed $valor): ?float
    {
        if ($valor === '' || $valor === null) {
            return 0.0;
        }
        $normalizado = str_replace([',', ' '], '', (string) $valor);
        if (!is_numeric($normalizado)) {
            return null;
        }
        $num = round((float) $normalizado, 2);
        return $num >= 0 ? $num : null;
    }

    public static function email(?string $email): bool
    {
        if ($email === null || $email === '') {
            return true;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
}
