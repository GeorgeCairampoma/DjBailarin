<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/** @var array<string, string> $config */
$config  = $config ?? [];
$anioDef = (int) ($config['anio_calendario'] ?? 2027);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Operación / Calendario</div>
        <h4 class="mb-0 fw-bold">Gestión de Calendario &amp; Bloqueos</h4>
    </div>
    <a href="<?= e(url('/admin/contratos/nuevo')) ?>" class="btn btn-primary">
        <i class="icon-base ti tabler-plus me-1"></i>Nuevo contrato
    </a>
</div>

<div class="card"
     id="calendario-admin"
     data-api-datos="<?= e(url('/admin/api/calendario')) ?>"
     data-url-bloquear="<?= e(url('/admin/calendario/bloquear')) ?>"
     data-url-liberar="<?= e(url('/admin/calendario/liberar')) ?>"
     data-url-nuevo="<?= e(url('/admin/contratos/nuevo')) ?>"
     data-url-ver-base="<?= e(url('/admin/contratos')) ?>"
     data-csrf="<?= e(csrf_token()) ?>"
     data-anio-defecto="<?= e((string) $anioDef) ?>">

    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom">
        <h5 class="mb-0 fw-bold" id="admin-cal-titulo">Enero <?= e((string) $anioDef) ?></h5>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <select id="admin-cal-mes" class="form-select form-select-sm w-auto">
                <?php
                $meses = [1=>'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                foreach ($meses as $num => $nombreMes): ?>
                    <option value="<?= $num ?>"><?= $nombreMes ?></option>
                <?php endforeach; ?>
            </select>
            <select id="admin-cal-anio" class="form-select form-select-sm w-auto">
                <?php for ($y = 2026; $y <= 2030; $y++): ?>
                    <option value="<?= $y ?>" <?= $y === $anioDef ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" id="admin-cal-prev" class="btn btn-outline-secondary"><i class="icon-base ti tabler-chevron-left"></i></button>
                <button type="button" id="admin-cal-next" class="btn btn-outline-secondary"><i class="icon-base ti tabler-chevron-right"></i></button>
            </div>
        </div>
    </div>

    <div class="card-body">
        <div class="d-flex flex-wrap gap-3 mb-3 small text-body-secondary">
            <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--disponible"></span>Libre</span>
            <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--parcial"></span>Con evento(s) (≥2h margen)</span>
            <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--reservado"></span>Reservado (Día completo)</span>
            <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--finalizado"></span>Evento finalizado</span>
            <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--bloqueado"></span>Bloqueado / Pasado</span>
        </div>

        <div class="cal-semana">
            <div>Lun</div><div>Mar</div><div>Mié</div><div>Jue</div><div>Vie</div><div>Sáb</div><div>Dom</div>
        </div>

        <div class="cal-grid" id="admin-cal-grid"></div>
    </div>
</div>

<!-- Modal Bootstrap 5 / Vuexy para gestionar fecha -->
<div class="modal fade" id="modal-admin-dia" tabindex="-1" aria-labelledby="modal-admin-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modal-admin-titulo">Gestionar fecha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modal-admin-cuerpo"></div>
        </div>
    </div>
</div>
