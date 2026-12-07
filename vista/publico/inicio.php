<?php
if (!defined('APP_INIT')) {
    http_response_code(403);
    exit;
}

/** @var array<string, string> $config */
$config    = $config ?? [];
$marca     = $config['nombre_marca'] ?? 'DJ George "El DJ Bailarín"';
$subtitulo = $config['subtitulo_marca'] ?? 'Productora Musical, DJ Solista & Alquiler de Equipos — Lima, Perú';
$anioDef   = (int) ($config['anio_calendario'] ?? 2027);
$margenH   = (int) ($config['margen_horas'] ?? 2);
$waNum     = $config['whatsapp_numero'] ?? '51993384626';
$waMsg     = $config['whatsapp_mensaje'] ?? 'Hola, vi en djbailarin.com que el {FECHA} tiene disponibilidad y quisiera cotizar un evento.';
?>

<section class="dj-hero py-5 py-lg-6">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-label-primary rounded-pill px-3 py-2 mb-3">
                    <i class="icon-base ti tabler-calendar-star me-1"></i>Agenda Abierta <?= e((string) $anioDef) ?> · Lima, Perú
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    Tu evento con la energía y precisión de <span class="dj-hero-grad"><?= e($marca) ?></span>
                </h1>
                <p class="lead dj-hero-texto mb-4">
                    <?= e($subtitulo) ?>. Mezcla en vivo, sonido profesional e iluminación diseñada para bodas, quinceañeros, fiestas privadas y eventos corporativos inolvidables.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="#calendario" class="btn btn-primary btn-lg">
                        <i class="icon-base ti tabler-calendar-event me-2"></i>Ver disponibilidad <?= e((string) $anioDef) ?>
                    </a>
                    <a href="https://wa.me/<?= e($waNum) ?>?text=<?= rawurlencode('Hola, quiero recibir paquetes y tarifas para un evento en ' . $anioDef) ?>"
                       class="btn btn-label-primary btn-lg" target="_blank" rel="noopener noreferrer">
                        <i class="icon-base ti tabler-brand-whatsapp me-2"></i>Hablar por WhatsApp
                    </a>
                </div>
                <div class="row g-3 pt-3 border-top">
                    <div class="col-4">
                        <div class="fw-bold text-primary fs-5">100% En Vivo</div>
                        <small class="text-body-secondary">Set musical a medida</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-primary fs-5">Lima &amp; Playas</div>
                        <small class="text-body-secondary">Traslado y armado propio</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-primary fs-5">Contrato Formal</div>
                        <small class="text-body-secondary">Reserva clara en Soles</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 text-center">
                <div class="dj-logo-stage">
                    <img src="<?= e(asset('images/djgeorge.png')) ?>" alt="<?= e($marca) ?>">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white border-bottom" id="servicios">
    <div class="container py-lg-3">
        <div class="text-center mx-auto mb-5" style="max-width:660px;">
            <span class="badge bg-label-primary mb-2">Servicios Profesionales</span>
            <h2 class="fw-bold mb-2">Experiencia DJ Solista &amp; Alquiler de Equipos</h2>
            <p class="text-body-secondary mb-0">Cada presentación se planifica con repertorio personalizado, puntualidad y equipamiento profesional.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border shadow-none">
                    <div class="card-body">
                        <div class="avatar avatar-lg mb-3">
                            <span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-headphones ti-lg"></i></span>
                        </div>
                        <h5 class="card-title mb-2">Bodas &amp; Recepciones</h5>
                        <p class="card-text text-body-secondary mb-0">Musicalización completa desde el cóctel y cena hasta la hora loca y fiesta final con transiciones limpias.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border shadow-none">
                    <div class="card-body">
                        <div class="avatar avatar-lg mb-3">
                            <span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-music ti-lg"></i></span>
                        </div>
                        <h5 class="card-title mb-2">XV Años &amp; Fiestas Privadas</h5>
                        <p class="card-text text-body-secondary mb-0">Mezcla urbana, salsa, cumbia, electrónica y clásicos actuales leyendo la pista en tiempo real.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border shadow-none">
                    <div class="card-body">
                        <div class="avatar avatar-lg mb-3">
                            <span class="avatar-initial rounded bg-label-primary"><i class="icon-base ti tabler-speakerphone ti-lg"></i></span>
                        </div>
                        <h5 class="card-title mb-2">Corporativos &amp; Alquiler</h5>
                        <p class="card-text text-body-secondary mb-0">Sonido profesional, consola, micrófonos inalámbricos y respaldo técnico con contrato formal en Soles.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" id="calendario">
    <div class="container py-lg-3">
        <div class="text-center mx-auto mb-4" style="max-width:680px;">
            <span class="badge bg-label-primary mb-2">Agenda en Tiempo Real</span>
            <h2 class="fw-bold mb-2">Calendario de Disponibilidad <?= e((string) $anioDef) ?></h2>
            <p class="text-body-secondary mb-0">Haz clic en cualquier fecha disponible para cotizar directamente por WhatsApp con tu día seleccionado.</p>
        </div>

        <div class="card"
             id="calendario-publico"
             data-api-url="<?= e(url('/api/calendario')) ?>"
             data-whatsapp="<?= e($waNum) ?>"
             data-mensaje="<?= e($waMsg) ?>"
             data-anio-defecto="<?= e((string) $anioDef) ?>">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom">
                <h4 class="mb-0 fw-bold" id="cal-titulo">Enero <?= e((string) $anioDef) ?></h4>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select id="cal-mes" class="form-select form-select-sm w-auto" aria-label="Seleccionar mes">
                        <?php
                        $meses = [1=>'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                        foreach ($meses as $num => $nombreMes): ?>
                            <option value="<?= $num ?>"><?= $nombreMes ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="cal-anio" class="form-select form-select-sm w-auto" aria-label="Seleccionar año">
                        <?php for ($y = 2026; $y <= 2029; $y++): ?>
                            <option value="<?= $y ?>" <?= $y === $anioDef ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" id="cal-prev" class="btn btn-outline-secondary" aria-label="Mes anterior"><i class="icon-base ti tabler-chevron-left"></i></button>
                        <button type="button" id="cal-next" class="btn btn-outline-secondary" aria-label="Mes siguiente"><i class="icon-base ti tabler-chevron-right"></i></button>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 mb-3 small text-body-secondary">
                    <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--disponible"></span>Disponible</span>
                    <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--parcial"></span>Turno reservado (otros horarios posibles)</span>
                    <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--reservado"></span>Reservado (Día completo)</span>
                    <span class="d-inline-flex align-items-center gap-2"><span class="leyenda-punto leyenda-punto--bloqueado"></span>No disponible / No trabajo</span>
                </div>

                <div class="cal-semana">
                    <div>Lun</div><div>Mar</div><div>Mié</div><div>Jue</div><div>Vie</div><div>Sáb</div><div>Dom</div>
                </div>

                <div class="cal-grid" id="cal-grid"></div>

                <div class="alert alert-success d-flex align-items-center mt-4 mb-0" role="alert">
                    <i class="icon-base ti tabler-clock-hour-2 me-2"></i>
                    <div>
                        <strong>Importante:</strong> Podemos cubrir más de un evento el mismo día siempre que los horarios no se crucen y exista un mínimo de <strong><?= e((string) $margenH) ?> horas libres</strong> entre eventos para traslado y armado.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Bootstrap 5 / Vuexy de fecha y WhatsApp -->
<div class="modal fade" id="modal-fecha" tabindex="-1" aria-labelledby="modal-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modal-titulo">Fecha seleccionada</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modal-cuerpo"></div>
        </div>
    </div>
</div>
