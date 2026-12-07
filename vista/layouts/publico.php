<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var string $titulo
 * @var string $contenido
 */
$config    = $config ?? [];
$contenido = $contenido ?? '';

$marca = $config['nombre_marca'] ?? 'DJ George "El DJ Bailarín"';
$waNum = $config['whatsapp_numero'] ?? '51993384626';
?>
<!doctype html>
<html lang="es-PE" class="layout-wide" dir="ltr" data-skin="default" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo ?? $marca) ?></title>
    <meta name="description" content="<?= e($marca) ?> — Productora musical, DJ solista y alquiler de equipos en Lima, Perú. Consulta disponibilidad 2027.">
    <link rel="stylesheet" href="<?= e(asset('vendor/fonts/iconify-icons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/css/core.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tipografia.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/vuexy-djgeorge.css')) ?>">
</head>
<body>
    <nav class="navbar navbar-expand-lg sticky-top dj-navbar py-2">
        <div class="container">
            <a href="<?= e(url('/')) ?>" class="navbar-brand d-flex align-items-center gap-2 fw-bold text-heading">
                <img src="<?= e(asset('images/djgeorge.png')) ?>" alt="<?= e($marca) ?>" width="46" height="46" style="object-fit:contain;">
                <span><?= e($marca) ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navPublico" aria-controls="navPublico" aria-expanded="false" aria-label="Menú">
                <i class="icon-base ti tabler-menu-2"></i>
            </button>
            <div class="collapse navbar-collapse" id="navPublico">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
                    <li class="nav-item"><a class="nav-link fw-medium" href="#servicios">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="#calendario">Disponibilidad <?= e($config['anio_calendario'] ?? '2027') ?></a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= e(url('/admin/login')) ?>">Panel Admin</a></li>
                </ul>
                <a class="btn btn-whatsapp btn-sm"
                   href="https://wa.me/<?= e($waNum) ?>?text=<?= rawurlencode('Hola, quisiera cotizar un evento para 2027 con ' . $marca) ?>"
                   target="_blank" rel="noopener noreferrer">
                    <i class="icon-base ti tabler-brand-whatsapp me-1"></i>Cotizar por WhatsApp
                </a>
            </div>
        </div>
    </nav>

    <main>
        <?= $contenido ?>
    </main>

    <footer class="bg-white border-top py-4 mt-5">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-body-secondary">
            <div>
                <strong class="text-heading"><?= e($marca) ?></strong> · Lima, Perú · Temporada <?= e($config['anio_calendario'] ?? '2027') ?>
            </div>
            <div class="d-flex gap-3">
                <a href="#calendario" class="text-body-secondary">Ver calendario</a>
                <a href="<?= e(url('/admin/login')) ?>" class="text-body-secondary">Acceso Productora</a>
            </div>
        </div>
    </footer>

    <script src="<?= e(asset('vendor/libs/popper/popper.js')) ?>"></script>
    <script src="<?= e(asset('vendor/js/bootstrap.js')) ?>"></script>
    <script src="<?= e(script_url('calendario-publico.js')) ?>" defer></script>
</body>
</html>
