<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<string, string> $config
 * @var array<string, mixed> $contrato
 * @var array<int, array<string, mixed>> $clientes
 * @var array<int, array<string, mixed>> $tiposContrato
 * @var array<int, array<string, mixed>> $estadosContrato
 * @var bool $esEdicion
 */
$config          = $config ?? [];
$contrato        = $contrato ?? [];
$clientes        = $clientes ?? [];
$tiposContrato   = $tiposContrato ?? [];
$estadosContrato = $estadosContrato ?? [];
$esEdicion       = (bool) ($esEdicion ?? false);

$moneda           = $config['moneda_simbolo'] ?? 'S/';
$margenH          = (int) ($config['margen_horas'] ?? 2);
$contratoId       = (int) ($contrato['id'] ?? 0);
$tipoContrato     = (string) ($contrato['tipo_contrato'] ?? 'servicios_dj');
$tipoContratoId   = (int) ($contrato['tipo_contrato_id'] ?? 0);
$estadoId         = (int) ($contrato['estado_id'] ?? 0);
$actionUrl        = $esEdicion
    ? url('/admin/contratos/' . $contratoId . '/actualizar')
    : url('/admin/contratos/guardar');
$hayClientes      = !empty($clientes);
$equipActual      = (string) ($contrato['equipamiento_incluido'] ?? FormatoContrato::equipamientoPorDefecto($tipoContrato));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Contratos / <?= $esEdicion ? 'Editar' : 'Nuevo' ?></div>
        <h4 class="mb-0 fw-bold">
            <?= $esEdicion ? 'Editar Contrato ' . e((string) ($contrato['codigo_contrato'] ?? '')) : 'Registrar Nuevo Contrato' ?>
        </h4>
    </div>
    <div class="d-flex gap-2">
        <?php if ($esEdicion): ?>
            <a href="<?= e(url('/admin/contratos/' . $contratoId . '/imprimir')) ?>" target="_blank" class="btn btn-label-primary">
                <i class="icon-base ti tabler-printer me-1"></i>Vista oficial / PDF
            </a>
        <?php endif; ?>
        <a href="<?= e(url('/admin/contratos')) ?>" class="btn btn-outline-secondary">
            <i class="icon-base ti tabler-arrow-left me-1"></i>Volver
        </a>
    </div>
</div>

<form id="form-contrato"
      method="POST"
      action="<?= e($actionUrl) ?>"
      enctype="multipart/form-data"
      data-moneda="<?= e($moneda) ?>"
      data-url-verificar="<?= e(url('/admin/api/contratos/verificar-horario')) ?>"
      data-contrato-id="<?= $esEdicion ? $contratoId : '' ?>">
    <?= csrf_campo() ?>

    <!-- 1. Formato Oficial (desde tabla tipos_contrato) -->
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <h5 class="mb-0 fw-semibold text-primary">1. Formato de Contrato Oficial</h5>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-7">
                    <label for="tipo_contrato_id" class="form-label">Tipo de documento *</label>
                    <select id="tipo_contrato_id" name="tipo_contrato_id" class="form-select" required>
                        <?php foreach ($tiposContrato as $tc): ?>
                            <option value="<?= (int) $tc['id'] ?>"
                                    data-codigo="<?= e((string) $tc['codigo']) ?>"
                                    data-equip="<?= e((string) ($tc['equipamiento_defecto'] ?? '')) ?>"
                                    <?= $tipoContratoId === (int) $tc['id'] ? 'selected' : '' ?>>
                                <?= e((string) $tc['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Aplica automáticamente las 10 cláusulas legales, el cuadro resumen y las firmas de este formato.</div>
                </div>
                <div class="col-md-5">
                    <label for="fecha_emision" class="form-label">Fecha de emisión del contrato *</label>
                    <input id="fecha_emision" name="fecha_emision" type="date" class="form-control" required
                           value="<?= e((string) ($contrato['fecha_emision'] ?? date('Y-m-d'))) ?>">
                    <div class="form-text">Aparece en el encabezado: "Lima, 04 de diciembre de 2026".</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Datos del Cliente / Arrendatario -->
    <div class="card mb-4">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-semibold text-primary">2. Datos del Cliente / Arrendatario</h5>
            <div class="d-flex gap-3">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="radio" name="modo_cliente" id="modo-existente" value="existente" <?= $hayClientes ? 'checked' : '' ?>>
                    <label class="form-check-label" for="modo-existente">Cliente existente</label>
                </div>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="radio" name="modo_cliente" id="modo-nuevo" value="nuevo" <?= !$hayClientes ? 'checked' : '' ?>>
                    <label class="form-check-label" for="modo-nuevo">Registrar nuevo cliente</label>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div id="bloque-cliente-existente">
                <label for="cliente_id" class="form-label">Seleccionar Cliente / Razón Social</label>
                <select id="cliente_id" name="cliente_id" class="form-select">
                    <option value="">-- Selecciona un cliente --</option>
                    <?php foreach ($clientes as $cli): ?>
                        <option value="<?= (int) $cli['id'] ?>" <?= (int) ($contrato['cliente_id'] ?? 0) === (int) $cli['id'] ? 'selected' : '' ?>>
                            <?= e($cli['nombre_completo']) ?> (<?= e($cli['telefono']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="bloque-cliente-nuevo" class="row g-3" style="display:none;">
                <div class="col-md-6">
                    <label for="nuevo_cliente_nombre" class="form-label">Nombre completo o Razón Social *</label>
                    <input id="nuevo_cliente_nombre" name="nuevo_cliente_nombre" type="text" class="form-control" placeholder="Ej: BRAYAN PRODUCCIONES">
                </div>
                <div class="col-md-6">
                    <label for="nuevo_cliente_representante" class="form-label">Nombre de quien firma (si es empresa)</label>
                    <input id="nuevo_cliente_representante" name="nuevo_cliente_representante" type="text" class="form-control" placeholder="Ej: Brayan Torres Raimondi">
                </div>
                <div class="col-md-4">
                    <label for="nuevo_cliente_documento" class="form-label">DNI / RUC</label>
                    <input id="nuevo_cliente_documento" name="nuevo_cliente_documento" type="text" class="form-control" placeholder="Ej: 48645130">
                </div>
                <div class="col-md-4">
                    <label for="nuevo_cliente_telefono" class="form-label">Teléfono / WhatsApp *</label>
                    <input id="nuevo_cliente_telefono" name="nuevo_cliente_telefono" type="text" class="form-control" placeholder="Ej: +51 969 199 300">
                </div>
                <div class="col-md-4">
                    <label for="nuevo_cliente_email" class="form-label">Correo electrónico</label>
                    <input id="nuevo_cliente_email" name="nuevo_cliente_email" type="email" class="form-control">
                </div>
                <div class="col-12">
                    <label for="nuevo_cliente_domicilio" class="form-label">Domicilio</label>
                    <input id="nuevo_cliente_domicilio" name="nuevo_cliente_domicilio" type="text" class="form-control" placeholder="Ej: La Colonia 200, Lima 15094">
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Fecha, Horario y Regla Logística -->
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <h5 class="mb-0 fw-semibold text-primary">3. Fecha, Horario y Regla Logística (mín. <?= $margenH ?>h entre eventos)</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="fecha_evento" class="form-label">Fecha del evento *</label>
                    <input id="fecha_evento" name="fecha_evento" type="date" class="form-control" required value="<?= e((string) ($contrato['fecha_evento'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="hora_inicio" class="form-label">Hora de inicio *</label>
                    <input id="hora_inicio" name="hora_inicio" type="time" class="form-control" required value="<?= e(formato_hora($contrato['hora_inicio'] ?? '20:00')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="hora_fin" class="form-label">Hora de fin *</label>
                    <input id="hora_fin" name="hora_fin" type="time" class="form-control" required value="<?= e(formato_hora($contrato['hora_fin'] ?? '01:00')) ?>">
                    <div class="form-text">Si cruza medianoche (ej. 01:00), se calcula automáticamente.</div>
                </div>

                <?php
                $entregaRaw = (string) ($contrato['hora_entrega_montaje'] ?? '');
                $entregaVal = preg_match('/(\d{2}:\d{2})/', $entregaRaw, $mEnt) ? $mEnt[1] : '';
                $recojoRaw  = (string) ($contrato['hora_recojo'] ?? '');
                $recojoVal  = preg_match('/(\d{2}:\d{2})/', $recojoRaw, $mRec) ? $mRec[1] : '';
                ?>
                <div class="col-md-4">
                    <label for="hora_entrega_montaje" id="lbl-entrega-montaje" class="form-label">
                        <?= $tipoContrato === 'alquiler' ? 'Hora de entrega' : 'Hora de llegada / montaje' ?>
                    </label>
                    <input id="hora_entrega_montaje" name="hora_entrega_montaje" type="time" class="form-control"
                           value="<?= e($entregaVal) ?>">
                    <div class="form-text">Automático: 30 min antes del inicio (editable).</div>
                </div>

                <div class="col-md-4" id="campo-hora-recojo" style="<?= $tipoContrato === 'alquiler' ? '' : 'display:none;' ?>">
                    <label for="hora_recojo" class="form-label">Hora de recojo</label>
                    <input id="hora_recojo" name="hora_recojo" type="time" class="form-control"
                           value="<?= e($recojoVal) ?>">
                    <div class="form-text">Automático: 30 min después del fin (editable).</div>
                </div>

                <div class="col-md-4">
                    <label for="estado_id" class="form-label">Estado del contrato *</label>
                    <select id="estado_id" name="estado_id" class="form-select" required>
                        <?php foreach ($estadosContrato as $est): ?>
                            <option value="<?= (int) $est['id'] ?>"
                                    data-codigo="<?= e((string) $est['codigo']) ?>"
                                    data-ocupa-agenda="<?= (int) $est['ocupa_agenda'] ?>"
                                    <?= $estadoId === (int) $est['id'] ? 'selected' : '' ?>>
                                <?= e((string) $est['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="dia_completo" name="dia_completo" value="1" <?= !empty($contrato['dia_completo']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="dia_completo">
                            Bloquear el día completo para este contrato (impide agendar otros eventos ese día)
                        </label>
                    </div>
                </div>

                <div class="col-12">
                    <div id="estado-horario-box" class="estado-horario-box">
                        Completa fecha y horario para validar disponibilidad en tiempo real.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Detalles del Evento, Equipamiento y Honorarios -->
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <h5 class="mb-0 fw-semibold text-primary">4. Detalles del Evento, Equipamiento y Honorarios (<?= e($moneda) ?>)</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="tipo_evento" class="form-label">Tipo de evento *</label>
                    <input id="tipo_evento" name="tipo_evento" type="text" class="form-control" required
                           placeholder="Ej: Fiesta de cumpleaños 50 años, Boda, XV Años..."
                           value="<?= e((string) ($contrato['tipo_evento'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label for="lugar_nombre" class="form-label">Nombre del local / referencia *</label>
                    <input id="lugar_nombre" name="lugar_nombre" type="text" class="form-control" required
                           placeholder="Ej: Jirón Huascarán 449 / Casa Prado"
                           value="<?= e((string) ($contrato['lugar_nombre'] ?? '')) ?>">
                </div>

                <div class="col-12">
                    <label for="lugar_direccion" class="form-label">Dirección exacta / Distrito (Lima)</label>
                    <input id="lugar_direccion" name="lugar_direccion" type="text" class="form-control"
                           placeholder="Ej: Jirón Huascarán 449, Lima 15033"
                           value="<?= e((string) ($contrato['lugar_direccion'] ?? '')) ?>">
                </div>

                <div class="col-md-3">
                    <label for="monto_servicio" id="lbl-monto-servicio" class="form-label">
                        <?= $tipoContrato === 'alquiler' ? "Renta de equipos ({$moneda}) *" : "Servicios musicales ({$moneda}) *" ?>
                    </label>
                    <input id="monto_servicio" name="monto_servicio" type="number" step="0.01" min="0" class="form-control" required
                           value="<?= e((string) ($contrato['monto_servicio'] ?? ($contrato['monto_total'] ?? '0.00'))) ?>">
                </div>
                <div class="col-md-3">
                    <label for="monto_transporte" id="lbl-monto-transporte" class="form-label">
                        <?= $tipoContrato === 'alquiler' ? "Transporte ({$moneda})" : "Movilidad DJ ({$moneda})" ?>
                    </label>
                    <input id="monto_transporte" name="monto_transporte" type="number" step="0.01" min="0" class="form-control"
                           value="<?= e((string) ($contrato['monto_transporte'] ?? '0.00')) ?>">
                </div>
                <div class="col-md-3">
                    <label for="monto_total" class="form-label">Total contrato (<?= e($moneda) ?>) *</label>
                    <input id="monto_total" name="monto_total" type="number" step="0.01" min="0" class="form-control bg-light fw-bold" required readonly
                           value="<?= e((string) ($contrato['monto_total'] ?? '0.00')) ?>">
                </div>
                <div class="col-md-3">
                    <label for="monto_adelanto" class="form-label">Adelanto / Seña (<?= e($moneda) ?>) *</label>
                    <input id="monto_adelanto" name="monto_adelanto" type="number" step="0.01" min="0" class="form-control" required
                           value="<?= e((string) ($contrato['monto_adelanto'] ?? '0.00')) ?>">
                    <div class="form-text">Saldo: <strong id="saldo_calculado" class="text-primary"><?= e($moneda) ?> 0.00</strong></div>
                </div>

                <div class="col-md-4">
                    <label for="tarifa_hora_extra" class="form-label">Tarifa hora adicional (<?= e($moneda) ?>)</label>
                    <input id="tarifa_hora_extra" name="tarifa_hora_extra" type="number" step="0.01" min="0" class="form-control"
                           value="<?= e((string) ($contrato['tarifa_hora_extra'] ?? '40.00')) ?>">
                </div>

                <div class="col-md-8">
                    <label for="contrato_pdf" class="form-label">PDF firmado para archivar en el servidor (opcional, máx. 8 MB)</label>
                    <input id="contrato_pdf" name="contrato_pdf" type="file" accept="application/pdf" class="form-control">
                    <?php if ($esEdicion && !empty($contrato['contrato_pdf_nombre'])): ?>
                        <div class="form-text">Actual: <strong><?= e((string) $contrato['contrato_pdf_nombre']) ?></strong> (subir uno nuevo lo reemplaza).</div>
                    <?php endif; ?>
                </div>

                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="equipamiento_incluido" class="form-label mb-0">Cláusula Segunda: Equipamiento incluido / Equipos arrendados (una línea por ítem)</label>
                        <button type="button" id="btn-cargar-equip-defecto" class="btn btn-xs btn-label-secondary">Restaurar texto base</button>
                    </div>
                    <textarea id="equipamiento_incluido" name="equipamiento_incluido" class="form-control" rows="3"><?= e($equipActual) ?></textarea>
                </div>

                <div class="col-12">
                    <label for="forma_pago_texto" class="form-label">Forma de pago personalizada (opcional — si se deja vacío se redacta automáticamente)</label>
                    <textarea id="forma_pago_texto" name="forma_pago_texto" class="form-control" rows="2"
                              placeholder="Ej: Pago completo (100%): S/ 220.00, pagadero íntegramente al llegar al lugar del evento..."><?= e((string) ($contrato['forma_pago_texto'] ?? '')) ?></textarea>
                </div>

                <div class="col-12">
                    <label for="observaciones" class="form-label">Observaciones internas</label>
                    <textarea id="observaciones" name="observaciones" class="form-control" rows="2"
                              placeholder="Notas de repertorio, contacto en puerta, referencias de acceso..."><?= e((string) ($contrato['observaciones'] ?? '')) ?></textarea>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="<?= e(url('/admin/contratos')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="icon-base ti tabler-device-floppy me-1"></i><?= $esEdicion ? 'Guardar y actualizar contrato' : 'Crear y guardar contrato' ?>
            </button>
        </div>
    </div>
</form>
