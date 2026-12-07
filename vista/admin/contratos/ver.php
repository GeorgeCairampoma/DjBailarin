<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var array<string, mixed> $contrato
 */
$config   = $config ?? [];
$contrato = $contrato ?? [];

$moneda = $config['moneda_simbolo'] ?? 'S/';
$telLimpio = preg_replace('/[^0-9]/', '', (string) ($contrato['cliente_telefono'] ?? ''));
if (strlen($telLimpio) === 9) {
    $telLimpio = '51' . $telLimpio;
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Contratos / Detalle</div>
        <div class="d-flex align-items-center gap-2">
            <h4 class="mb-0 fw-bold">Contrato <?= e((string) ($contrato['codigo_contrato'] ?? '')) ?></h4>
            <span class="badge <?= e(badge_estado_clase((string) ($contrato['estado'] ?? ''))) ?>">
                <?= e(etiqueta_estado((string) ($contrato['estado'] ?? ''))) ?>
            </span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!in_array((string) ($contrato['estado'] ?? ''), ['finalizado', 'cancelado'], true)): ?>
            <form method="POST" action="<?= e(url('/admin/contratos/' . $contrato['id'] . '/estado')) ?>" data-confirmar="¿Marcar este evento como Finalizado?">
                <?= csrf_campo() ?>
                <input type="hidden" name="estado" value="finalizado">
                <button type="submit" class="btn btn-label-info">
                    <i class="icon-base ti tabler-circle-check me-1"></i>Marcar como Finalizado
                </button>
            </form>
        <?php endif; ?>
        <a href="<?= e(url('/admin/contratos/' . $contrato['id'] . '/imprimir')) ?>" target="_blank" class="btn btn-label-primary">
            <i class="icon-base ti tabler-printer me-1"></i>Vista imprimible / PDF
        </a>
        <a href="<?= e(url('/admin/contratos/' . $contrato['id'] . '/editar')) ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-edit me-1"></i>Editar contrato
        </a>
        <a href="<?= e(url('/admin/contratos')) ?>" class="btn btn-outline-secondary">← Volver</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8 d-flex flex-column gap-4">
        <div class="card">
            <div class="card-header border-bottom">
                <h5 class="mb-0 fw-semibold text-primary">Información del Contrato y Evento</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Formato</small>
                        <span class="badge bg-label-primary mt-1"><?= e(FormatoContrato::etiquetaTipo((string) ($contrato['tipo_contrato'] ?? 'servicios_dj'))) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Fecha de emisión</small>
                        <span class="fw-medium"><?= e(formato_fecha($contrato['fecha_emision'] ?? date('Y-m-d'))) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Fecha del evento</small>
                        <span class="fw-semibold"><?= e(FormatoContrato::fechaLarga($contrato['fecha_evento'] ?? '')) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Horario</small>
                        <span class="fw-medium">
                            <?= e(formato_hora($contrato['hora_inicio'])) ?> a <?= e(formato_hora($contrato['hora_fin'])) ?>
                            (<?= e(FormatoContrato::duracionHoras($contrato['inicio_dt'] ?? null, $contrato['fin_dt'] ?? null)) ?>)
                        </span>
                        <?php if ((int) ($contrato['dia_completo'] ?? 0) === 1): ?>
                            <span class="badge bg-label-danger ms-1">Día completo</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($contrato['hora_entrega_montaje'])): ?>
                        <div class="col-sm-6">
                            <small class="text-body-secondary d-block"><?= ($contrato['tipo_contrato'] ?? '') === 'alquiler' ? 'Hora de entrega' : 'Hora de llegada / montaje' ?></small>
                            <span><?= e((string) $contrato['hora_entrega_montaje']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($contrato['hora_recojo'])): ?>
                        <div class="col-sm-6">
                            <small class="text-body-secondary d-block">Hora de recojo</small>
                            <span><?= e((string) $contrato['hora_recojo']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Tipo de evento</small>
                        <span class="fw-medium"><?= e($contrato['tipo_evento']) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Local / Salón</small>
                        <span class="fw-medium"><?= e($contrato['lugar_nombre']) ?></span>
                    </div>
                    <div class="col-12">
                        <small class="text-body-secondary d-block">Dirección exacta</small>
                        <span><?= e($contrato['lugar_direccion'] ?: 'No especificada') ?></span>
                    </div>
                    <?php if (!empty($contrato['observaciones'])): ?>
                        <div class="col-12">
                            <small class="text-body-secondary d-block">Observaciones</small>
                            <div class="p-3 bg-light rounded"><?= nl2br(e($contrato['observaciones'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-semibold text-primary">Cliente / Arrendatario</h5>
                <?php if ($telLimpio !== ''): ?>
                    <a class="btn btn-sm btn-whatsapp" target="_blank" rel="noopener noreferrer"
                       href="https://wa.me/<?= e($telLimpio) ?>?text=<?= rawurlencode('Hola ' . $contrato['cliente_nombre'] . ', te escribo por tu contrato ' . $contrato['codigo_contrato'] . ' del ' . formato_fecha($contrato['fecha_evento']) . '.') ?>">
                        <i class="icon-base ti tabler-brand-whatsapp me-1"></i>Escribir por WhatsApp
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Nombre / Razón Social</small>
                        <span class="fw-semibold"><?= e($contrato['cliente_nombre']) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">DNI / RUC</small>
                        <span><?= e($contrato['cliente_documento'] ?: '—') ?></span>
                    </div>
                    <?php if (!empty($contrato['cliente_representante'])): ?>
                        <div class="col-sm-6">
                            <small class="text-body-secondary d-block">Persona que firma</small>
                            <span><?= e((string) $contrato['cliente_representante']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Teléfono / WhatsApp</small>
                        <span><?= e($contrato['cliente_telefono']) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Domicilio</small>
                        <span><?= e($contrato['cliente_domicilio'] ?: '—') ?></span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Correo</small>
                        <span><?= e($contrato['cliente_email'] ?: '—') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-4">
        <div class="card">
            <div class="card-header border-bottom">
                <h5 class="mb-0 fw-semibold text-primary">Resumen Económico</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2 small text-body-secondary">
                    <span><?= ($contrato['tipo_contrato'] ?? '') === 'alquiler' ? 'Renta de equipos' : 'Servicios musicales' ?></span>
                    <span><?= e(formato_soles($contrato['monto_servicio'] ?? 0, $moneda)) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small text-body-secondary">
                    <span><?= ($contrato['tipo_contrato'] ?? '') === 'alquiler' ? 'Transporte' : 'Movilidad DJ' ?></span>
                    <span><?= e(formato_soles($contrato['monto_transporte'] ?? 0, $moneda)) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Monto total</span>
                    <strong><?= e(formato_soles($contrato['monto_total'], $moneda)) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2 text-success">
                    <span>Adelanto / Seña</span>
                    <strong><?= e(formato_soles($contrato['monto_adelanto'], $moneda)) ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold <?= (float) $contrato['saldo_pendiente'] > 0 ? 'text-danger' : 'text-success' ?>">
                    <span>Saldo pendiente</span>
                    <span><?= e(formato_soles($contrato['saldo_pendiente'], $moneda)) ?></span>
                </div>
                <small class="text-body-secondary d-block mt-2">Tarifa hora adicional: <?= e(formato_soles($contrato['tarifa_hora_extra'] ?? 40, $moneda)) ?></small>
                <?php if ((float) ($contrato['saldo_pendiente'] ?? 0) > 0 && ($contrato['estado'] ?? '') !== 'cancelado'): ?>
                    <form method="POST" action="<?= e(url('/admin/contratos/' . $contrato['id'] . '/estado')) ?>" class="mt-3" data-confirmar="¿Registrar el pago total (saldo S/ 0.00)?">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="estado" value="<?= ($contrato['estado'] ?? '') === 'finalizado' ? 'finalizado' : 'pagado' ?>">
                        <input type="hidden" name="liquidar_saldo" value="1">
                        <button type="submit" class="btn btn-sm btn-label-primary w-100">
                            <i class="icon-base ti tabler-cash me-1"></i>Liquidar saldo (100% pagado)
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header border-bottom">
                <h5 class="mb-0 fw-semibold text-primary">PDF del Contrato en Servidor</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($contrato['contrato_pdf_ruta'])): ?>
                    <p class="small text-body-secondary mb-2">
                        Archivo archivado privadamente:<br>
                        <strong class="text-heading"><?= e($contrato['contrato_pdf_nombre']) ?></strong>
                    </p>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <a href="<?= e(url('/admin/contratos/' . $contrato['id'] . '/pdf')) ?>" target="_blank" class="btn btn-sm btn-label-primary">Ver PDF</a>
                        <a href="<?= e(url('/admin/contratos/' . $contrato['id'] . '/pdf?descargar=1')) ?>" class="btn btn-sm btn-outline-secondary">Descargar</a>
                        <form method="POST" action="<?= e(url('/admin/contratos/' . $contrato['id'] . '/pdf/eliminar')) ?>" data-confirmar="¿Eliminar el archivo PDF adjunto?">
                            <?= csrf_campo() ?>
                            <button type="submit" class="btn btn-sm btn-label-danger">Quitar</button>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="small text-body-secondary mb-3">Genera el contrato con "Vista imprimible / PDF", guárdalo/fírmalo y súbelo aquí para archivarlo en tu hosting.</p>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('/admin/contratos/' . $contrato['id'] . '/pdf/subir')) ?>" enctype="multipart/form-data">
                    <?= csrf_campo() ?>
                    <input type="file" name="contrato_pdf" accept="application/pdf" class="form-control form-control-sm mb-2" required>
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                        <i class="icon-base ti tabler-upload me-1"></i><?= !empty($contrato['contrato_pdf_ruta']) ? 'Reemplazar PDF guardado' : 'Subir y guardar PDF' ?>
                    </button>
                </form>
            </div>
        </div>

        <form method="POST" action="<?= e(url('/admin/contratos/' . $contrato['id'] . '/eliminar')) ?>"
              data-confirmar="¿Seguro que deseas eliminar permanentemente este contrato?">
            <?= csrf_campo() ?>
            <button type="submit" class="btn btn-label-danger w-100">
                <i class="icon-base ti tabler-trash me-1"></i>Eliminar contrato
            </button>
        </form>
    </div>
</div>
