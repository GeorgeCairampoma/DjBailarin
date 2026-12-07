<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var array<string, mixed> $totales
 * @var array<int, array<string, mixed>> $proximos
 * @var array<int, array<string, mixed>> $saldosPendientes
 */
$config           = $config ?? [];
$totales          = $totales ?? [];
$proximos         = $proximos ?? [];
$saldosPendientes = $saldosPendientes ?? [];

$moneda = $config['moneda_simbolo'] ?? 'S/';
$usuario = Auth::usuario();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Panel / Dashboard</div>
        <h4 class="mb-1 fw-bold">Hola, <?= e((string) ($usuario['nombre'] ?? 'DJ George')) ?></h4>
        <p class="text-body-secondary mb-0">Resumen de tu agenda, contratos y cobranzas en Soles (<?= e($moneda) ?>).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('/admin/calendario')) ?>" class="btn btn-label-primary">
            <i class="icon-base ti tabler-calendar-event me-1"></i>Ver calendario
        </a>
        <a href="<?= e(url('/admin/contratos/nuevo')) ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i>Nuevo contrato
        </a>
    </div>
</div>

<!-- KPIs Vuexy -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-body-secondary small d-block mb-1">Contratos Activos</span>
                    <h4 class="mb-1 fw-bold"><?= (int) ($totales['total_activos'] ?? 0) ?></h4>
                    <small class="text-body-secondary">
                        <?= (int) ($totales['pendientes'] ?? 0) ?> pend. · <?= (int) ($totales['confirmados'] ?? 0) ?> conf. · <?= (int) ($totales['pagados'] ?? 0) ?> pag. · <?= (int) ($totales['finalizados'] ?? 0) ?> fin.
                    </small>
                </div>
                <div class="avatar">
                    <span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-file-description"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-body-secondary small d-block mb-1">Total Contratado</span>
                    <h4 class="mb-1 fw-bold text-primary"><?= e(formato_soles($totales['monto_total'] ?? 0, $moneda)) ?></h4>
                    <small class="text-body-secondary">Contratos vigentes</small>
                </div>
                <div class="avatar">
                    <span class="avatar-initial rounded bg-label-info"><i class="icon-base ti tabler-cash"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-body-secondary small d-block mb-1">Total Cobrado</span>
                    <h4 class="mb-1 fw-bold text-success"><?= e(formato_soles($totales['total_cobrado'] ?? 0, $moneda)) ?></h4>
                    <small class="text-body-secondary">Adelantos y pagos completos</small>
                </div>
                <div class="avatar">
                    <span class="avatar-initial rounded bg-label-success"><i class="icon-base ti tabler-circle-check"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card h-100">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <span class="text-body-secondary small d-block mb-1">Saldo por Cobrar</span>
                    <h4 class="mb-1 fw-bold text-danger"><?= e(formato_soles($totales['saldo_pendiente'] ?? 0, $moneda)) ?></h4>
                    <small class="text-body-secondary">Pendiente de liquidación</small>
                </div>
                <div class="avatar">
                    <span class="avatar-initial rounded bg-label-danger"><i class="icon-base ti tabler-clock-dollar"></i></span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Próximos Eventos</h5>
                    <small class="text-body-secondary">Agenda ordenada por fecha y hora de inicio</small>
                </div>
                <a href="<?= e(url('/admin/contratos')) ?>" class="btn btn-sm btn-label-primary">Ver todos</a>
            </div>
            <?php if (empty($proximos)): ?>
                <div class="card-body text-center py-5 text-body-secondary">
                    <i class="icon-base ti tabler-calendar-off ti-lg d-block mb-2"></i>
                    Aún no tienes eventos próximos registrados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha / Hora</th>
                                <th>Cliente</th>
                                <th>Evento / Local</th>
                                <th>Estado</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proximos as $ev): ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold d-block"><?= e(formato_fecha($ev['fecha_evento'])) ?></span>
                                        <small class="text-body-secondary"><?= e(formato_hora($ev['hora_inicio'])) ?> – <?= e(formato_hora($ev['hora_fin'])) ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-medium d-block"><?= e($ev['cliente_nombre']) ?></span>
                                        <small class="text-body-secondary"><?= e($ev['cliente_telefono']) ?></small>
                                    </td>
                                    <td>
                                        <span class="d-block"><?= e($ev['tipo_evento']) ?></span>
                                        <small class="text-body-secondary"><?= e($ev['lugar_nombre']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= e(badge_estado_clase($ev['estado'])) ?>">
                                            <?= e(etiqueta_estado($ev['estado'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= e(url('/admin/contratos/' . $ev['id'])) ?>" class="btn btn-sm btn-outline-secondary">Abrir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Saldos Pendientes</h5>
                    <small class="text-body-secondary">Por cobrar antes o el día del evento</small>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($saldosPendientes)): ?>
                    <p class="text-body-secondary mb-0">No hay saldos pendientes por cobrar.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($saldosPendientes as $s): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-semibold d-block"><?= e($s['cliente_nombre']) ?></span>
                                    <small class="text-body-secondary"><?= e($s['codigo_contrato']) ?> · <?= e(formato_fecha($s['fecha_evento'])) ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="fw-bold text-danger d-block"><?= e(formato_soles($s['saldo_pendiente'], $moneda)) ?></span>
                                    <a href="<?= e(url('/admin/contratos/' . $s['id'] . '/editar')) ?>" class="small text-primary">Actualizar</a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
