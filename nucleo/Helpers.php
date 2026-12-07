<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Funciones auxiliares globales para vistas y controladores.
 */

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($scriptName));
    $dir = rtrim($dir, '/.');
    $base = $dir === '' ? '' : $dir;
    return $base;
}

function url(string $ruta = '/'): string
{
    $ruta = '/' . ltrim($ruta, '/');
    return base_path_url() . $ruta;
}

function asset(string $ruta): string
{
    $ruta = ltrim($ruta, '/');
    $archivoFisico = ROOT_PATH . '/assets/' . $ruta;
    $v = is_file($archivoFisico) ? '?v=' . filemtime($archivoFisico) : '';
    return base_path_url() . '/assets/' . $ruta . $v;
}

function script_url(string $ruta): string
{
    $ruta = ltrim($ruta, '/');
    $archivoFisico = ROOT_PATH . '/scripts/' . $ruta;
    $v = is_file($archivoFisico) ? '?v=' . filemtime($archivoFisico) : '';
    return base_path_url() . '/scripts/' . $ruta . $v;
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function formato_soles(float|int|string $monto, string $simbolo = 'S/'): string
{
    return $simbolo . ' ' . number_format((float) $monto, 2, '.', ',');
}

function formato_fecha(?string $fechaIso): string
{
    if (!$fechaIso) {
        return '-';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr($fechaIso, 0, 10));
    return $dt ? $dt->format('d/m/Y') : $fechaIso;
}

function formato_hora(?string $hora): string
{
    if (!$hora) {
        return '-';
    }
    return substr($hora, 0, 5);
}

function obtener_flash(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

function badge_estado_clase(string $estado): string
{
    return match ($estado) {
        'pagado'     => 'bg-label-success',
        'confirmado' => 'bg-label-info',
        'pendiente'  => 'bg-label-warning',
        'finalizado' => 'badge-finalizado',
        'cancelado'  => 'bg-label-danger',
        default      => 'bg-label-secondary',
    };
}

function etiqueta_estado(string $estado): string
{
    return match ($estado) {
        'pagado'     => 'Pagado',
        'confirmado' => 'Confirmado',
        'pendiente'  => 'Pendiente',
        'finalizado' => 'Finalizado',
        'cancelado'  => 'Cancelado',
        default      => ucfirst($estado),
    };
}
