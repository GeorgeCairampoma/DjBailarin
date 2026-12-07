<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class Configuracion
{
    private const DEFECTOS = [
        'nombre_marca'               => 'DJ George "El DJ Bailarín"',
        'subtitulo_marca'            => 'Productora Musical, DJ Solista & Alquiler de Equipos — Lima, Perú',
        'whatsapp_numero'            => '51993384626',
        'whatsapp_mensaje'           => 'Hola, vi en djbailarin.com que el {FECHA} tiene disponibilidad y quisiera cotizar un evento.',
        'moneda_simbolo'             => 'S/',
        'anio_calendario'            => '2027',
        'margen_horas'               => '2',
        'prestador_nombre'           => 'George Cairampoma Hernandez',
        'prestador_artistico'        => 'Dj George "El dj Bailarin"',
        'prestador_empresa_alquiler' => 'Alquileres & Eventos',
        'prestador_dni'              => '71331260',
        'prestador_telefono'         => '+51 993 384 626',
        'prestador_email'            => 'georgecairampoma@gmail.com',
        'pago_yape_plin'             => '993384626 (Titular: George Cairampoma Hernandez)',
        'pago_banco'                 => 'BCP - Cuenta N.° 19113753316037 / CCI: 00219111375331603759',
    ];

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    /** @return array<string, string> */
    public static function todas(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $resultado = self::DEFECTOS;
        try {
            $stmt = BaseDatos::conexion()->query('SELECT clave, valor FROM configuracion');
            foreach ($stmt->fetchAll() as $fila) {
                $resultado[(string) $fila['clave']] = (string) $fila['valor'];
            }
        } catch (Throwable) {
            // Si la tabla aún no fue migrada, devolvemos valores por defecto
        }

        self::$cache = $resultado;
        return $resultado;
    }

    public static function obtener(string $clave, string $defecto = ''): string
    {
        $todas = self::todas();
        return $todas[$clave] ?? $defecto;
    }

    public static function margenMinutos(): int
    {
        $horas = (int) self::obtener('margen_horas', '2');
        return max(0, $horas) * 60;
    }

    /** @param array<string, string> $pares */
    public static function guardarVarias(array $pares): void
    {
        $pdo = BaseDatos::conexion();
        $stmt = $pdo->prepare(
            'INSERT INTO configuracion (clave, valor)
             VALUES (:clave, :valor)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
        );

        foreach ($pares as $clave => $valor) {
            $stmt->execute([
                ':clave' => $clave,
                ':valor' => $valor,
            ]);
        }
        self::$cache = null;
    }
}
