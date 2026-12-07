<!doctype html>
<html lang="es-PE" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Página no encontrada</title>
    <link rel="stylesheet" href="<?= e(asset('vendor/css/core.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tipografia.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/vuexy-djgeorge.css')) ?>">
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="card text-center" style="max-width:440px;">
        <div class="card-body p-5">
            <h1 class="display-3 fw-bold text-primary mb-2">404</h1>
            <h5 class="mb-2">Página no encontrada</h5>
            <p class="text-body-secondary mb-4">La página o recurso que buscas no existe o fue movido.</p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary">Volver al inicio</a>
        </div>
    </div>
</body>
</html>
