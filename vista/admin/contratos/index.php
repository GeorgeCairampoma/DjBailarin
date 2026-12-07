<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var array<int, array<string, mixed>> $contratos
 * @var array<int, array<string, mixed>> $tiposContrato
 * @var array<int, array<string, mixed>> $estadosContrato
 * @var array<string, string> $filtros
 */
$config          = $config ?? [];
$contratos       = $contratos ?? [];
$tiposContrato   = $tiposContrato ?? [];
$estadosContrato = $estadosContrato ?? [];
$filtros         = $filtros ?? [];

$moneda = $config['moneda_simbolo'] ?? 'S/';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Operación / Contratos</div>
        <h4 class="mb-0 fw-bold">Contratos y Eventos</h4>
    </div>
    <a href="<?= e(url('/admin/contratos/nuevo')) ?>" class="btn btn-primary">
        <i class="icon-base ti tabler-plus me-1"></i>Nuevo contrato
    </a>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="<?= e(url('/admin/contratos')) ?>" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="filtro-q">Buscar</label>
                <input id="filtro-q" type="text" name="q" class="form-control" placeholder="Código, cliente, local..." value="<?= e($filtros['q'] ?? '') ?>">
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label" for="filtro-tipo">Tipo</label>
                <select id="filtro-tipo" name="tipo_contrato_id" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($tiposContrato as $tc): ?>
                        <option value="<?= (int) $tc['id'] ?>" <?= ($filtros['tipo_contrato_id'] ?? '') === (string) $tc['id'] ? 'selected' : '' ?>>
                            <?= e((string) $tc['nombre_corto']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label" for="filtro-estado">Estado</label>
                <select id="filtro-estado" name="estado_id" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($estadosContrato as $est): ?>
                        <option value="<?= (int) $est['id'] ?>" <?= ($filtros['estado_id'] ?? '') === (string) $est['id'] ? 'selected' : '' ?>>
                            <?= e((string) $est['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label" for="filtro-anio">Año</label>
                <select id="filtro-anio" name="anio" class="form-select">
                    <option value="">Todos</option>
                    <?php for ($y = 2026; $y <= 2030; $y++): ?>
                        <option value="<?= $y ?>" <?= ($filtros['anio'] ?? '') === (string) $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filtrar</button>
                <a href="<?= e(url('/admin/contratos')) ?>" class="btn btn-label-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <?php if (empty($contratos)): ?>
        <div class="card-body text-center py-5 text-body-secondary">
            <i class="icon-base ti tabler-file-off ti-lg d-block mb-2"></i>
            No se encontraron contratos con esos criterios.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código / Formato</th>
                        <th>Fecha y Horario</th>
                        <th>Cliente</th>
                        <th>Evento / Local</th>
                        <th>Total</th>
                        <th>Adelanto</th>
                        <th>Saldo</th>
                        <th>Estado</th>
                        <th>PDF</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contratos as $c): ?>
                        <tr>
                            <td>
                                <span class="fw-semibold d-block"><?= e($c['codigo_contrato']) ?></span>
                                <small class="text-body-secondary"><?= e((string) ($c['tipo_contrato_corto'] ?? FormatoContrato::etiquetaTipo((string) ($c['tipo_contrato'] ?? 'servicios_dj')))) ?></small>
                            </td>
                            <td>
                                <span class="fw-medium d-block"><?= e(formato_fecha($c['fecha_evento'])) ?></span>
                                <small class="text-body-secondary">
                                    <?= e(formato_hora($c['hora_inicio'])) ?> – <?= e(formato_hora($c['hora_fin'])) ?>
                                    <?= (int) $c['dia_completo'] === 1 ? '(Día)' : '' ?>
                                </small>
                            </td>
                            <td>
                                <span class="fw-medium d-block"><?= e($c['cliente_nombre']) ?></span>
                                <small class="text-body-secondary"><?= e($c['cliente_telefono']) ?></small>
                            </td>
                            <td>
                                <span class="d-block"><?= e($c['tipo_evento']) ?></span>
                                <small class="text-body-secondary"><?= e($c['lugar_nombre']) ?></small>
                            </td>
                            <td class="fw-semibold"><?= e(formato_soles($c['monto_total'], $moneda)) ?></td>
                            <td class="text-success fw-semibold"><?= e(formato_soles($c['monto_adelanto'], $moneda)) ?></td>
                            <td class="<?= (float) $c['saldo_pendiente'] > 0 ? 'text-danger' : 'text-success' ?> fw-semibold">
                                <?= e(formato_soles($c['saldo_pendiente'], $moneda)) ?>
                            </td>
                            <td>
                                <span class="badge <?= e((string) ($c['estado_clase'] ?? badge_estado_clase((string) $c['estado']))) ?>">
                                    <?= e((string) ($c['estado_nombre'] ?? etiqueta_estado((string) $c['estado']))) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($c['contrato_pdf_ruta'])): ?>
                                    <a href="<?= e(url('/admin/contratos/' . $c['id'] . '/pdf')) ?>" target="_blank" class="btn btn-sm btn-label-primary" title="Ver PDF firmado">
                                        <i class="icon-base ti tabler-file-type-pdf"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-body-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('/admin/contratos/' . $c['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Ver detalle">Ver</a>
                                    <a href="<?= e(url('/admin/contratos/' . $c['id'] . '/imprimir')) ?>" target="_blank" class="btn btn-sm btn-label-primary" title="Imprimir contrato oficial"><i class="icon-base ti tabler-printer"></i></a>
                                    <a href="<?= e(url('/admin/contratos/' . $c['id'] . '/editar')) ?>" class="btn btn-sm btn-outline-secondary" title="Editar"><i class="icon-base ti tabler-edit"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
