<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Cargador ligero de variables de entorno (.env) sin dependencias externas.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $valores = [];

    public static function cargar(string $rutaArchivo): void
    {
        if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
            return;
        }

        $lineas = file($rutaArchivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            $pos = strpos($linea, '=');
            if ($pos === false) {
                continue;
            }

            $clave = trim(substr($linea, 0, $pos));
            $valor = trim(substr($linea, $pos + 1));

            if (
                (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
                (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
            ) {
                $valor = substr($valor, 1, -1);
            }

            self::$valores[$clave] = $valor;
            if (getenv($clave) === false) {
                putenv("{$clave}={$valor}");
                $_ENV[$clave] = $valor;
            }
        }
    }

    public static function obtener(string $clave, string $defecto = ''): string
    {
        if (array_key_exists($clave, self::$valores)) {
            return self::$valores[$clave];
        }

        $valor = getenv($clave);
        return $valor !== false ? (string) $valor : $defecto;
    }
}
