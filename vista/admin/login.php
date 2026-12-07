<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var string $titulo
 */
$config = $config ?? [];
$titulo = $titulo ?? 'Iniciar Sesión — DJ George';
$marca  = $config['nombre_marca'] ?? 'DJ George "El DJ Bailarín"';
?>
<!doctype html>
<html lang="es-PE" class="layout-wide customizer-hide" dir="ltr" data-skin="default" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/fonts/iconify-icons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/css/core.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tipografia.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/css/pages/page-auth.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/vuexy-djgeorge.css')) ?>">
</head>
<body>
    <div class="authentication-wrapper authentication-cover">
        <div class="authentication-inner row m-0">
            <!-- Panel Izquierdo Cover Vuexy con marca DJ George -->
            <div class="d-none d-xl-flex col-xl-8 p-0 dj-auth-cover align-items-center justify-content-center">
                <div class="text-center p-5" style="max-width:520px;">
                    <img src="<?= e(asset('images/djgeorge.png')) ?>" alt="<?= e($marca) ?>" class="img-fluid mb-4" style="max-width:360px;">
                    <h3 class="fw-bold mb-2">Plataforma de Agenda &amp; Contratos</h3>
                    <p class="text-body-secondary mb-0">
                        Administra tus fechas 2027, contratos de servicios musicales y alquiler de equipos en Lima, Perú desde un solo panel.
                    </p>
                </div>
            </div>

            <!-- Panel Derecho Login Vuexy -->
            <div class="d-flex col-12 col-xl-4 align-items-center authentication-bg p-sm-12 p-6 bg-white">
                <div class="w-px-400 mx-auto">
                    <div class="app-brand justify-content-center mb-4 d-xl-none">
                        <img src="<?= e(asset('images/djgeorge.png')) ?>" alt="<?= e($marca) ?>" width="120" height="120" style="object-fit:contain;">
                    </div>

                    <h4 class="mb-1 fw-bold">Bienvenido de vuelta</h4>
                    <p class="mb-4 text-body-secondary">Ingresa tus credenciales para acceder al panel administrativo.</p>

                    <?php require ROOT_PATH . '/vista/componentes/alerta-flash.php'; ?>

                    <form method="POST" action="<?= e(url('/admin/login')) ?>" class="mb-4">
                        <?= csrf_campo() ?>
                        <div class="mb-4">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="admin@djbailarin.com" required autofocus autocomplete="username">
                        </div>

                        <div class="mb-4 form-password-toggle">
                            <label class="form-label" for="password">Contraseña</label>
                            <div class="input-group input-group-merge">
                                <input type="password" id="password" class="form-control" name="password" placeholder="••••••••" required autocomplete="current-password">
                                <span class="input-group-text cursor-pointer" id="toggle-pass-btn" title="Mostrar/ocultar contraseña">
                                    <i class="icon-base ti tabler-eye-off" id="toggle-pass-icon"></i>
                                </span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary d-grid w-100">Iniciar Sesión</button>
                    </form>

                    <p class="text-center mb-0">
                        <a href="<?= e(url('/')) ?>" class="small text-body-secondary">
                            <i class="icon-base ti tabler-arrow-left me-1"></i>Volver a djbailarin.com
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= e(asset('vendor/js/bootstrap.js')) ?>"></script>
    <script>
        (function () {
            const btn = document.getElementById('toggle-pass-btn');
            const inp = document.getElementById('password');
            const ico = document.getElementById('toggle-pass-icon');
            if (btn && inp && ico) {
                btn.addEventListener('click', () => {
                    const oculto = inp.type === 'password';
                    inp.type = oculto ? 'text' : 'password';
                    ico.className = oculto ? 'icon-base ti tabler-eye' : 'icon-base ti tabler-eye-off';
                });
            }
        })();
    </script>
</body>
</html>
