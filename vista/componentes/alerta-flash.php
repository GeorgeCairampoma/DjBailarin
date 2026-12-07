<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}
$flash = obtener_flash();
if ($flash):
    $clase = match ($flash['tipo'] ?? 'info') {
        'exito' => 'alert-success',
        'error' => 'alert-danger',
        default => 'alert-info',
    };
    $icono = match ($flash['tipo'] ?? 'info') {
        'exito' => 'tabler-circle-check',
        'error' => 'tabler-alert-circle',
        default => 'tabler-info-circle',
    };
?>
<div class="alert <?= e($clase) ?> alert-dismissible d-flex align-items-center mb-4" role="alert">
    <i class="icon-base ti <?= e($icono) ?> me-2"></i>
    <div><?= e($flash['mensaje'] ?? '') ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
</div>
<?php endif; ?>
