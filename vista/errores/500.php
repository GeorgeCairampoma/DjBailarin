<!doctype html>
<html lang="es-PE" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 — Error interno</title>
    <link rel="stylesheet" href="<?= e(asset('vendor/css/core.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tipografia.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/vuexy-djgeorge.css')) ?>">
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="card text-center" style="max-width:440px;">
        <div class="card-body p-5">
            <h1 class="display-4 fw-bold text-danger mb-2">500</h1>
            <h5 class="mb-2">Error interno del servidor</h5>
            <p class="text-body-secondary mb-4">Ocurrió un problema inesperado. Por favor intenta nuevamente en unos momentos.</p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">Volver al inicio</a>
        </div>
    </div>
</body>
</html>
