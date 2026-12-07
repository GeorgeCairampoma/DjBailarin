<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/** @var array<string, string> $config */
$config = $config ?? [];
$usuarioActual = Auth::usuario();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Sistema / Configuración</div>
        <h4 class="mb-0 fw-bold">Configuración de djbailarin.com</h4>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header border-bottom">
                <h5 class="mb-0 fw-semibold text-primary">Marca, WhatsApp, Prestador y Medios de Pago</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(url('/admin/configuracion/guardar')) ?>" class="row g-3">
                    <?= csrf_campo() ?>

                    <div class="col-md-8">
                        <label for="nombre_marca" class="form-label">Nombre comercial en la web</label>
                        <input id="nombre_marca" name="nombre_marca" type="text" class="form-control" required value="<?= e($config['nombre_marca'] ?? 'DJ George "El DJ Bailarín"') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="moneda_simbolo" class="form-label">Moneda</label>
                        <input id="moneda_simbolo" name="moneda_simbolo" type="text" class="form-control" required value="<?= e($config['moneda_simbolo'] ?? 'S/') ?>">
                    </div>
                    <div class="col-12">
                        <label for="subtitulo_marca" class="form-label">Subtítulo / Bajada comercial</label>
                        <input id="subtitulo_marca" name="subtitulo_marca" type="text" class="form-control" value="<?= e($config['subtitulo_marca'] ?? '') ?>">
                    </div>
                    <div class="col-md-5">
                        <label for="whatsapp_numero" class="form-label">WhatsApp (sin + ni espacios)</label>
                        <input id="whatsapp_numero" name="whatsapp_numero" type="text" class="form-control" required value="<?= e($config['whatsapp_numero'] ?? '51993384626') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="anio_calendario" class="form-label">Año calendario</label>
                        <input id="anio_calendario" name="anio_calendario" type="number" min="2026" max="2035" class="form-control" required value="<?= e($config['anio_calendario'] ?? '2027') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="margen_horas" class="form-label">Margen (horas)</label>
                        <input id="margen_horas" name="margen_horas" type="number" min="0" max="12" class="form-control" required value="<?= e($config['margen_horas'] ?? '2') ?>">
                    </div>
                    <div class="col-12">
                        <label for="whatsapp_mensaje" class="form-label">Plantilla mensaje WhatsApp</label>
                        <textarea id="whatsapp_mensaje" name="whatsapp_mensaje" class="form-control" rows="2"><?= e($config['whatsapp_mensaje'] ?? '') ?></textarea>
                        <div class="form-text">Usa <code>{FECHA}</code> para insertar la fecha seleccionada (DD/MM/YYYY).</div>
                    </div>

                    <div class="col-12 pt-2">
                        <h6 class="fw-semibold text-primary mb-0">Datos del Prestador / Arrendador (Contratos Oficiales)</h6>
                    </div>

                    <div class="col-md-7">
                        <label for="prestador_nombre" class="form-label">Nombre completo</label>
                        <input id="prestador_nombre" name="prestador_nombre" type="text" class="form-control" value="<?= e($config['prestador_nombre'] ?? 'George Cairampoma Hernandez') ?>">
                    </div>
                    <div class="col-md-5">
                        <label for="prestador_dni" class="form-label">DNI / RUC</label>
                        <input id="prestador_dni" name="prestador_dni" type="text" class="form-control" value="<?= e($config['prestador_dni'] ?? '71331260') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="prestador_artistico" class="form-label">Nombre artístico (Contrato DJ)</label>
                        <input id="prestador_artistico" name="prestador_artistico" type="text" class="form-control" value="<?= e($config['prestador_artistico'] ?? 'Dj George "El dj Bailarin"') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="prestador_empresa_alquiler" class="form-label">Comercial (Contrato Alquiler)</label>
                        <input id="prestador_empresa_alquiler" name="prestador_empresa_alquiler" type="text" class="form-control" value="<?= e($config['prestador_empresa_alquiler'] ?? 'Alquileres & Eventos') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="prestador_telefono" class="form-label">Teléfono en contrato</label>
                        <input id="prestador_telefono" name="prestador_telefono" type="text" class="form-control" value="<?= e($config['prestador_telefono'] ?? '+51 993 384 626') ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="prestador_email" class="form-label">Correo en contrato</label>
                        <input id="prestador_email" name="prestador_email" type="email" class="form-control" value="<?= e($config['prestador_email'] ?? 'georgecairampoma@gmail.com') ?>">
                    </div>
                    <div class="col-12">
                        <label for="pago_yape_plin" class="form-label">Yape / Plin</label>
                        <input id="pago_yape_plin" name="pago_yape_plin" type="text" class="form-control" value="<?= e($config['pago_yape_plin'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label for="pago_banco" class="form-label">Transferencia bancaria (BCP / CCI)</label>
                        <input id="pago_banco" name="pago_banco" type="text" class="form-control" value="<?= e($config['pago_banco'] ?? '') ?>">
                    </div>

                    <div class="col-12 text-end pt-2">
                        <button type="submit" class="btn btn-primary">Guardar configuración</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card" id="seguridad-acceso">
            <div class="card-header border-bottom">
                <h5 class="mb-0 fw-semibold text-primary">
                    <i class="icon-base ti tabler-shield-lock me-1"></i>Seguridad y Contraseña
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(url('/admin/configuracion/password')) ?>" class="d-flex flex-column gap-3">
                    <?= csrf_campo() ?>
                    <div>
                        <label for="admin_nombre" class="form-label">Nombre de administrador</label>
                        <input id="admin_nombre" name="admin_nombre" type="text" class="form-control" required
                               value="<?= e((string) ($usuarioActual['nombre'] ?? 'DJ Bailarín')) ?>">
                    </div>
                    <div>
                        <label for="admin_email" class="form-label">Correo de acceso al panel</label>
                        <input id="admin_email" name="admin_email" type="email" class="form-control" required
                               value="<?= e((string) ($usuarioActual['email'] ?? '')) ?>">
                    </div>
                    <div>
                        <label for="password_actual" class="form-label">Contraseña actual *</label>
                        <input id="password_actual" name="password_actual" type="password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div>
                        <label for="password_nueva" class="form-label">Nueva contraseña (mín. 8 caracteres)</label>
                        <input id="password_nueva" name="password_nueva" type="password" class="form-control" minlength="8" autocomplete="new-password" placeholder="Déjalo vacío si solo cambias el correo">
                    </div>
                    <div>
                        <label for="password_confirmar" class="form-label">Confirmar nueva contraseña</label>
                        <input id="password_confirmar" name="password_confirmar" type="password" class="form-control" minlength="8" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-1">Actualizar contraseña / acceso</button>
                </form>
            </div>
        </div>
    </div>
</div>
