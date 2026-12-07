<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var string $titulo
 * @var string $menuActivo
 * @var string $contenido
 */
$config     = $config ?? [];
$titulo     = $titulo ?? 'Panel Administrativo';
$menuActivo = $menuActivo ?? '';
$contenido  = $contenido ?? '';

$marca   = $config['nombre_marca'] ?? 'DJ George "El DJ Bailarín"';
$usuario = Auth::usuario();
$nombreUsuario = (string) ($usuario['nombre'] ?? 'Administrador');
$iniciales = '';
foreach (array_slice(preg_split('/\s+/', trim($nombreUsuario)) ?: [], 0, 2) as $parte) {
    $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1, 'UTF-8'), 'UTF-8');
}
if ($iniciales === '') {
    $iniciales = 'DJ';
}
?>
<!doctype html>
<html lang="es-PE" class="layout-menu-fixed layout-wide customizer-hide" dir="ltr" data-skin="default" data-bs-theme="light" data-assets-path="<?= e(base_path_url() . '/assets/') ?>" data-template="vertical-menu-template">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/fonts/iconify-icons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/css/core.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/demo.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tipografia.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/libs/perfect-scrollbar/perfect-scrollbar.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/vuexy-djgeorge.css')) ?>">
    <script src="<?= e(asset('vendor/js/helpers.js')) ?>"></script>
    <script src="<?= e(asset('js/config.js')) ?>"></script>
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        <!-- Sidebar Oficial Vuexy -->
        <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
            <div class="app-brand demo border-bottom">
                <a href="<?= e(url('/admin/dashboard')) ?>" class="app-brand-link gap-2">
                    <span class="app-brand-logo demo">
                        <img src="<?= e(asset('images/djgeorge.png')) ?>" alt="<?= e($marca) ?>" width="42" height="42" style="object-fit:contain;">
                    </span>
                    <span class="app-brand-text demo menu-text fw-bold fs-6 text-truncate">DJ George</span>
                </a>
                <a href="javascript:void(0)" class="layout-menu-toggle menu-link text-large ms-auto" aria-label="Contraer menú">
                    <i class="icon-base ti tabler-menu-2 d-none d-xl-block align-middle"></i>
                    <i class="icon-base ti tabler-x d-block d-xl-none"></i>
                </a>
            </div>

            <div class="menu-inner-shadow"></div>

            <ul class="menu-inner py-3">
                <li class="menu-header small text-uppercase"><span class="menu-header-text">GENERAL</span></li>
                <li class="menu-item <?= $menuActivo === 'dashboard' ? 'active' : '' ?>">
                    <a href="<?= e(url('/admin/dashboard')) ?>" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-smart-home"></i>
                        <div>Dashboard</div>
                    </a>
                </li>

                <li class="menu-header small text-uppercase"><span class="menu-header-text">OPERACIÓN</span></li>
                <li class="menu-item <?= $menuActivo === 'calendario' ? 'active' : '' ?>">
                    <a href="<?= e(url('/admin/calendario')) ?>" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-calendar-event"></i>
                        <div>Calendario &amp; Bloqueos</div>
                    </a>
                </li>
                <li class="menu-item <?= $menuActivo === 'contratos' ? 'active' : '' ?>">
                    <a href="<?= e(url('/admin/contratos')) ?>" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-file-description"></i>
                        <div>Contratos y Eventos</div>
                    </a>
                </li>
                <li class="menu-item <?= $menuActivo === 'clientes' ? 'active' : '' ?>">
                    <a href="<?= e(url('/admin/clientes')) ?>" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-users"></i>
                        <div>Clientes</div>
                    </a>
                </li>

                <li class="menu-header small text-uppercase"><span class="menu-header-text">SISTEMA</span></li>
                <li class="menu-item <?= $menuActivo === 'configuracion' ? 'active' : '' ?>">
                    <a href="<?= e(url('/admin/configuracion')) ?>" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-settings"></i>
                        <div>Configuración</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-world"></i>
                        <div>Ver web pública</div>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Contenedor Principal Vuexy -->
        <div class="layout-page">
            <!-- Navbar Superior Vuexy -->
            <nav class="layout-navbar container-fluid navbar navbar-expand-xl navbar-detached align-items-center bg-white dj-admin-navbar" id="layout-navbar">
                <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 d-xl-none">
                    <a class="nav-item nav-link px-0 text-heading" href="javascript:void(0)" aria-label="Abrir menú">
                        <i class="icon-base ti tabler-menu-2"></i>
                    </a>
                </div>

                <div class="navbar-nav-right d-flex align-items-center w-100" id="navbar-collapse">
                    <div class="d-flex align-items-center gap-2">
                        <span class="dj-navbar-dot d-none d-sm-inline-block"></span>
                        <span class="fw-semibold text-heading"><?= e($titulo) ?></span>
                    </div>

                    <ul class="navbar-nav flex-row align-items-center ms-auto gap-2">
                        <li class="nav-item d-none d-md-block">
                            <span class="badge bg-label-primary rounded-pill px-3">
                                <i class="icon-base ti tabler-disc me-1"></i>Productora DJ
                            </span>
                        </li>
                        <li class="nav-item navbar-dropdown dropdown-user dropdown">
                            <a class="nav-link dropdown-toggle hide-arrow d-flex align-items-center gap-2 text-heading" href="javascript:void(0)" data-bs-toggle="dropdown" aria-label="Menú de usuario">
                                <div class="avatar avatar-online">
                                    <span class="avatar-initial rounded-circle dj-avatar-lime"><?= e($iniciales) ?></span>
                                </div>
                                <div class="d-none d-lg-block text-start">
                                    <span class="fw-semibold d-block text-heading lh-1"><?= e($nombreUsuario) ?></span>
                                    <small class="text-body-secondary">Administrador</small>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li class="px-4 py-2">
                                    <span class="fw-medium d-block"><?= e($nombreUsuario) ?></span>
                                    <small class="text-body-secondary"><?= e((string) ($usuario['email'] ?? '')) ?></small>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?= e(url('/admin/configuracion#seguridad-acceso')) ?>">
                                        <i class="icon-base ti tabler-shield-lock me-2"></i>Cambiar contraseña
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= e(url('/admin/configuracion')) ?>">
                                        <i class="icon-base ti tabler-settings me-2"></i>Configuración
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="<?= e(url('/admin/logout')) ?>">
                                        <?= csrf_campo() ?>
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="icon-base ti tabler-logout me-2"></i>Cerrar sesión
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="content-wrapper">
                <div class="container-fluid flex-grow-1 container-p-y">
                    <?php require ROOT_PATH . '/vista/componentes/alerta-flash.php'; ?>
                    <?= $contenido ?>
                </div>

                <footer class="content-footer footer bg-footer-theme">
                    <div class="container-fluid">
                        <div class="footer-container d-flex align-items-center justify-content-between py-3 flex-md-row flex-column small text-body-secondary">
                            <div>© <?= date('Y') ?> <?= e($marca) ?> · Lima, Perú</div>
                            <div>djbailarin.com · Gestor de Agenda &amp; Contratos</div>
                        </div>
                    </div>
                </footer>
                <div class="content-backdrop fade"></div>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
    <div class="drag-target"></div>
</div>

<script src="<?= e(asset('vendor/libs/popper/popper.js')) ?>"></script>
<script src="<?= e(asset('vendor/js/bootstrap.js')) ?>"></script>
<script src="<?= e(asset('vendor/libs/perfect-scrollbar/perfect-scrollbar.js')) ?>"></script>
<script src="<?= e(asset('vendor/js/menu.js')) ?>"></script>
<script src="<?= e(script_url('admin.js')) ?>" defer></script>
<?php if ($menuActivo === 'calendario'): ?>
    <script src="<?= e(script_url('calendario-admin.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
