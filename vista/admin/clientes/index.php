<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/**
 * @var array<int, array<string, mixed>> $clientes
 * @var string $busqueda
 */
$clientes = $clientes ?? [];
$busqueda = $busqueda ?? '';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <div class="small text-body-secondary">Operación / Clientes</div>
        <h4 class="mb-0 fw-bold">Directorio de Clientes</h4>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body border-bottom">
                <form method="GET" action="<?= e(url('/admin/clientes')) ?>" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" class="form-control w-auto flex-grow-1" placeholder="Buscar nombre, DNI o teléfono..." value="<?= e($busqueda) ?>">
                    <button type="submit" class="btn btn-primary">Buscar</button>
                    <?php if ($busqueda !== ''): ?>
                        <a href="<?= e(url('/admin/clientes')) ?>" class="btn btn-label-secondary">Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($clientes)): ?>
                <div class="card-body text-center py-5 text-body-secondary">Aún no hay clientes registrados.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Cliente / Razón Social</th>
                                <th>Teléfono</th>
                                <th>DNI / RUC</th>
                                <th>Contratos</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientes as $cli): ?>
                                <tr>
                                    <td>
                                        <span class="fw-semibold d-block"><?= e($cli['nombre_completo']) ?></span>
                                        <small class="text-body-secondary"><?= e($cli['domicilio'] ?: ($cli['email'] ?: 'Sin domicilio/correo')) ?></small>
                                    </td>
                                    <td><?= e($cli['telefono']) ?></td>
                                    <td><?= e($cli['documento_identidad'] ?: '—') ?></td>
                                    <td><span class="badge bg-label-secondary"><?= (int) $cli['total_contratos'] ?></span></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    data-editar-cliente="<?= e(json_encode($cli, JSON_UNESCAPED_UNICODE)) ?>"
                                                    data-action-url="<?= e(url('/admin/clientes/' . $cli['id'] . '/actualizar')) ?>">
                                                Editar
                                            </button>
                                            <?php if ((int) $cli['total_contratos'] === 0): ?>
                                                <form method="POST" action="<?= e(url('/admin/clientes/' . $cli['id'] . '/eliminar')) ?>" data-confirmar="¿Eliminar este cliente?">
                                                    <?= csrf_campo() ?>
                                                    <button type="submit" class="btn btn-sm btn-label-danger">Borrar</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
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
        <div class="card">
            <div class="card-header border-bottom">
                <h5 class="mb-0 fw-semibold text-primary">Nuevo Cliente</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(url('/admin/clientes/guardar')) ?>" class="d-flex flex-column gap-3">
                    <?= csrf_campo() ?>
                    <div>
                        <label for="cli_nombre" class="form-label">Nombre completo o Razón Social *</label>
                        <input id="cli_nombre" name="nombre_completo" type="text" class="form-control" required>
                    </div>
                    <div>
                        <label for="cli_rep" class="form-label">Nombre de quien firma (si es empresa)</label>
                        <input id="cli_rep" name="representante_firma" type="text" class="form-control" placeholder="Ej: Brayan Torres Raimondi">
                    </div>
                    <div>
                        <label for="cli_tel" class="form-label">Teléfono / WhatsApp *</label>
                        <input id="cli_tel" name="telefono" type="text" class="form-control" required placeholder="+51 969 199 300">
                    </div>
                    <div>
                        <label for="cli_doc" class="form-label">DNI / RUC</label>
                        <input id="cli_doc" name="documento_identidad" type="text" class="form-control">
                    </div>
                    <div>
                        <label for="cli_dom" class="form-label">Domicilio</label>
                        <input id="cli_dom" name="domicilio" type="text" class="form-control" placeholder="Ej: La Colonia 200, Lima 15094">
                    </div>
                    <div>
                        <label for="cli_email" class="form-label">Correo electrónico</label>
                        <input id="cli_email" name="email" type="email" class="form-control">
                    </div>
                    <div>
                        <label for="cli_notas" class="form-label">Notas</label>
                        <textarea id="cli_notas" name="notas" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Guardar cliente</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Bootstrap 5 / Vuexy de edición de cliente -->
<div class="modal fade" id="modal-editar-cliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Editar Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="form-editar-cliente" method="POST" class="d-flex flex-column gap-3">
                    <?= csrf_campo() ?>
                    <div>
                        <label for="edit_cli_nombre" class="form-label">Nombre completo o Razón Social *</label>
                        <input id="edit_cli_nombre" name="nombre_completo" type="text" class="form-control" required>
                    </div>
                    <div>
                        <label for="edit_cli_rep" class="form-label">Firmante / Representante</label>
                        <input id="edit_cli_rep" name="representante_firma" type="text" class="form-control">
                    </div>
                    <div>
                        <label for="edit_cli_tel" class="form-label">Teléfono *</label>
                        <input id="edit_cli_tel" name="telefono" type="text" class="form-control" required>
                    </div>
                    <div>
                        <label for="edit_cli_doc" class="form-label">DNI / RUC</label>
                        <input id="edit_cli_doc" name="documento_identidad" type="text" class="form-control">
                    </div>
                    <div>
                        <label for="edit_cli_dom" class="form-label">Domicilio</label>
                        <input id="edit_cli_dom" name="domicilio" type="text" class="form-control">
                    </div>
                    <div>
                        <label for="edit_cli_email" class="form-label">Correo</label>
                        <input id="edit_cli_email" name="email" type="email" class="form-control">
                    </div>
                    <div>
                        <label for="edit_cli_notas" class="form-label">Notas</label>
                        <textarea id="edit_cli_notas" name="notas" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Guardar cambios</button>
                </form>
            </div>
        </div>
    </div>
</div>
