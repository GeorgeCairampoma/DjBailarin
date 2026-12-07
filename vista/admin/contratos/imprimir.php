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

$tipoContrato = (string) ($contrato['tipo_contrato'] ?? 'servicios_dj');
$esAlquiler   = $tipoContrato === 'alquiler';
$moneda       = $config['moneda_simbolo'] ?? 'S/';

// Datos del prestador / arrendador (editables en Configuración)
$prestNombre    = $config['prestador_nombre'] ?? 'George Cairampoma Hernandez';
$prestArtistico = $config['prestador_artistico'] ?? 'Dj George "El dj Bailarin"';
$prestEmpresa   = $config['prestador_empresa_alquiler'] ?? 'Alquileres & Eventos';
$prestDni       = $config['prestador_dni'] ?? '71331260';
$prestTelefono  = $config['prestador_telefono'] ?? '+51 993 384 626';
$prestEmail     = $config['prestador_email'] ?? 'georgecairampoma@gmail.com';
$pagoYapePlin   = $config['pago_yape_plin'] ?? '993384626 (Titular: George Cairampoma Hernandez)';
$pagoBanco      = $config['pago_banco'] ?? 'BCP - Cuenta N.° 19113753316037 / CCI: 00219111375331603759';

// Datos del cliente / arrendatario
$cliNombre        = (string) ($contrato['cliente_nombre'] ?? '');
$cliRepresentante = trim((string) ($contrato['cliente_representante'] ?? '')) ?: $cliNombre;
$cliDni           = (string) ($contrato['cliente_documento'] ?? '—');
$cliTelefono      = (string) ($contrato['cliente_telefono'] ?? '—');
$cliDomicilio     = (string) ($contrato['cliente_domicilio'] ?? '—');

// Fechas, horarios y duración
$codigo           = (string) ($contrato['codigo_contrato'] ?? '01');
$fechaEmision     = FormatoContrato::fechaLarga($contrato['fecha_emision'] ?? date('Y-m-d'), false);
$fechaEventoLarga = FormatoContrato::fechaLarga($contrato['fecha_evento'] ?? '', true);
$duracionTexto    = FormatoContrato::duracionHoras($contrato['inicio_dt'] ?? null, $contrato['fin_dt'] ?? null);
$horaInicio24     = formato_hora($contrato['hora_inicio'] ?? '');
$horaFin24        = formato_hora($contrato['hora_fin'] ?? '');
$horaInicio12     = FormatoContrato::hora12h($contrato['hora_inicio'] ?? '');
$horaFin12        = FormatoContrato::hora12h($contrato['hora_fin'] ?? '');
$horaEntregaMont  = trim((string) ($contrato['hora_entrega_montaje'] ?? ''));
$horaRecojo       = trim((string) ($contrato['hora_recojo'] ?? ''));

$entregaFormateadaAlquiler = Validador::horaHi($horaEntregaMont)
    ? formato_hora($horaEntregaMont) . ' horas (' . FormatoContrato::hora12h($horaEntregaMont) . ')'
    : ($horaEntregaMont !== '' ? $horaEntregaMont : $horaInicio24 . ' horas (' . $horaInicio12 . ')');

$recojoFormateadoAlquiler = Validador::horaHi($horaRecojo)
    ? formato_hora($horaRecojo) . ' horas (' . FormatoContrato::hora12h($horaRecojo) . ')'
    : ($horaRecojo !== '' ? $horaRecojo : $horaFin24 . ' horas (' . $horaFin12 . ')');

$montajeFormateadoDj = Validador::horaHi($horaEntregaMont)
    ? formato_hora($horaEntregaMont) . ' (' . FormatoContrato::hora12h($horaEntregaMont) . ' — 1/2 hora antes del inicio)'
    : ($horaEntregaMont !== '' ? $horaEntregaMont : '30 minutos antes del inicio');

$lugarCompleto = trim((string) ($contrato['lugar_direccion'] ?? ''));
if ($lugarCompleto === '') {
    $lugarCompleto = (string) ($contrato['lugar_nombre'] ?? '');
} elseif (!empty($contrato['lugar_nombre']) && stripos($lugarCompleto, (string) $contrato['lugar_nombre']) === false) {
    $lugarCompleto = $contrato['lugar_nombre'] . ' — ' . $lugarCompleto;
}

// Montos y texto en letras
$montoTotal      = (float) ($contrato['monto_total'] ?? 0);
$montoServicio   = (float) ($contrato['monto_servicio'] ?? 0);
$montoTransporte = (float) ($contrato['monto_transporte'] ?? 0);
$montoAdelanto   = (float) ($contrato['monto_adelanto'] ?? 0);
$saldoPendiente  = (float) ($contrato['saldo_pendiente'] ?? max(0, $montoTotal - $montoAdelanto));
$tarifaExtra     = (float) ($contrato['tarifa_hora_extra'] ?? 40);

if ($montoServicio <= 0 && $montoTransporte <= 0) {
    $montoServicio = $montoTotal;
}

$totalLetras     = FormatoContrato::montoEnLetrasSoles($montoTotal);
$itemsEquipo     = FormatoContrato::lineasEquipamiento($contrato['equipamiento_incluido'] ?? null, $tipoContrato);
$formaPagoCustom = trim((string) ($contrato['forma_pago_texto'] ?? ''));

$tarifaExtraTxt = fmod($tarifaExtra, 1.0) === 0.0
    ? $moneda . ' ' . number_format($tarifaExtra, 0, '.', ',')
    : formato_soles($tarifaExtra, $moneda);
?>
<!DOCTYPE html>
<html lang="es-PE">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esAlquiler ? 'Contrato de Alquiler de Equipos' : 'Contrato de Servicios Musicales (DJ)' ?> — <?= e($codigo) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/imprimir.css')) ?>">
</head>
<body>
    <div class="barra-acciones">
        <div class="barra-acciones__grupo">
            <a href="<?= e(url('/admin/contratos/' . (int) ($contrato['id'] ?? 0))) ?>" class="btn-print btn-print--sec">← Volver al contrato</a>
            <a href="<?= e(url('/admin/contratos/' . (int) ($contrato['id'] ?? 0) . '/editar')) ?>" class="btn-print btn-print--sec">Editar datos</a>
        </div>
        <button type="button" class="btn-print" onclick="window.print()">Imprimir / Guardar como PDF</button>
    </div>

    <article class="hoja-contrato">
        <!-- Marca de agua limpia y centrada (sin marcos negros) -->
        <div class="marca-agua" aria-hidden="true">
            <img src="<?= e(asset('images/djgeorge.png')) ?>" alt="">
        </div>

        <div class="contenido-contrato">
            <?php if ($esAlquiler): ?>
                <!-- ===========================================================
                     FORMATO 1: CONTRATO DE ALQUILER DE EQUIPOS
                     =========================================================== -->
                <h1 class="doc-titulo">CONTRATO DE ALQUILER DE EQUIPOS</h1>
                <p class="doc-subtitulo">Contrato N.° <?= e($codigo) ?> | Lima, <?= e($fechaEmision) ?></p>

                <p class="doc-intro">
                    Conste por el presente documento el Contrato de Alquiler de Equipos que celebran, de una parte, el ARRENDADOR y, de la otra parte, EL ARRENDATARIO, cuyos datos y condiciones del servicio se detallan en el siguiente cuadro resumen, el cual forma parte integrante del presente contrato:
                </p>

                <h2 class="seccion-titulo">I. DATOS DE LAS PARTES Y DEL EVENTO</h2>
                <table class="tabla-resumen">
                    <thead>
                        <tr>
                            <th>Concepto</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fila-grupo"><td colspan="2">DATOS DEL ARRENDADOR</td></tr>
                        <tr><td>Nombre completo</td><td><?= e($prestNombre) ?></td></tr>
                        <tr><td>Empresa / Nombre comercial</td><td><?= e($prestEmpresa) ?></td></tr>
                        <tr><td>DNI / RUC</td><td><?= e($prestDni) ?></td></tr>
                        <tr><td>Teléfono / WhatsApp</td><td><?= e($prestTelefono) ?></td></tr>
                        <tr><td>Correo electrónico</td><td><?= e($prestEmail) ?></td></tr>

                        <tr class="fila-grupo"><td colspan="2">DATOS DEL ARRENDATARIO</td></tr>
                        <tr><td>Nombre completo / Razón Social</td><td><?= e($cliNombre) ?></td></tr>
                        <tr><td>DNI / RUC</td><td><?= e($cliDni) ?></td></tr>
                        <tr><td>Teléfono / WhatsApp</td><td><?= e($cliTelefono) ?></td></tr>
                        <tr><td>Domicilio</td><td><?= e($cliDomicilio) ?></td></tr>

                        <tr class="fila-grupo"><td colspan="2">DETALLES DEL ALQUILER</td></tr>
                        <tr><td>Tipo de evento</td><td><?= e((string) ($contrato['tipo_evento'] ?? '')) ?></td></tr>
                        <tr><td>Fecha del evento</td><td><?= e($fechaEventoLarga) ?></td></tr>
                        <tr><td>Duración del alquiler</td><td><?= e($duracionTexto) ?> (<?= e($horaInicio12) ?> a <?= e($horaFin12) ?>)</td></tr>
                        <tr><td>Hora de entrega</td><td><?= e($entregaFormateadaAlquiler) ?></td></tr>
                        <tr><td>Hora de recojo</td><td><?= e($recojoFormateadoAlquiler) ?></td></tr>
                        <tr><td>Lugar y dirección exacta</td><td><?= e($lugarCompleto) ?></td></tr>
                    </tbody>
                </table>

                <h2 class="seccion-titulo">II. CLÁUSULAS DEL CONTRATO</h2>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA PRIMERA: OBJETO DEL CONTRATO</h3>
                    <p>EL ARRENDADOR cede el uso temporal de los equipos detallados en el cuadro resumen y las cláusulas correspondientes a favor de EL ARRENDATARIO, garantizando su correcto funcionamiento al momento de la entrega.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA SEGUNDA: EQUIPOS ARRENDADOS</h3>
                    <p>El alquiler incluye la entrega y uso de los siguientes equipos en perfecto estado de conservación y funcionamiento:</p>
                    <ul>
                        <?php foreach ($itemsEquipo as $item): ?>
                            <li><?= e($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA TERCERA: HONORARIOS Y FORMA DE PAGO</h3>
                    <p>
                        El valor total por el alquiler de los equipos asciende a la suma de
                        <strong><?= e(formato_soles($montoTotal, $moneda)) ?></strong> (Son: <?= e($totalLetras) ?>)<?php if ($montoTransporte > 0): ?>,
                        el cual incluye <?= e(formato_soles($montoServicio, $moneda)) ?> por concepto de renta y <?= e(formato_soles($montoTransporte, $moneda)) ?> por costo de transporte<?php endif; ?>.
                        Dicho monto será abonado de la siguiente manera:
                    </p>
                    <?php if ($formaPagoCustom !== ''): ?>
                        <p><?= nl2br(e($formaPagoCustom)) ?></p>
                    <?php else: ?>
                        <ol>
                            <?php if ($montoAdelanto <= 0): ?>
                                <li><strong>Pago completo (100%):</strong> <?= e(formato_soles($montoTotal, $moneda)) ?>, pagadero al momento de la entrega y verificación del funcionamiento de los equipos.</li>
                            <?php elseif ($saldoPendiente > 0): ?>
                                <li><strong>Adelanto / Seña de reserva:</strong> <?= e(formato_soles($montoAdelanto, $moneda)) ?>, abonado para separar la fecha y los equipos.</li>
                                <li><strong>Saldo restante:</strong> <?= e(formato_soles($saldoPendiente, $moneda)) ?>, pagadero al momento de la entrega y verificación del funcionamiento de los equipos.</li>
                            <?php else: ?>
                                <li><strong>Pago completo (100%):</strong> <?= e(formato_soles($montoTotal, $moneda)) ?>, cancelado íntegramente.</li>
                            <?php endif; ?>
                        </ol>
                    <?php endif; ?>
                    <p class="medios-pago-titulo">Medios de pago habilitados:</p>
                    <ul>
                        <li>Yape / Plin: <?= e($pagoYapePlin) ?></li>
                        <li>Transferencia bancaria: <?= e($pagoBanco) ?></li>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA CUARTA: TIEMPO ADICIONAL Y RETRASO</h3>
                    <p>En caso de no devolver o entregar los equipos dentro del plazo acordado, EL ARRENDATARIO deberá abonar un recargo de <?= e($tarifaExtraTxt) ?> por cada hora adicional de retraso no acordada previamente.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA QUINTA: CONDICIONES DE USO Y CUIDADO</h3>
                    <p>Para garantizar el adecuado cuidado de los equipos, EL ARRENDATARIO se compromete a:</p>
                    <ul>
                        <li>Facilitar el acceso al lugar fijado para la entrega y recojo de los equipos con la debida anticipación.</li>
                        <li>Mantener los equipos en un espacio seco, techado, protegido del sol, la lluvia y fuentes de humedad o calor excesivo.</li>
                        <li>Conectar los equipos únicamente a tomas de corriente estables (220V) con protección adecuada.</li>
                        <li>No permitir la manipulación de los equipos por personal no autorizado o invitados.</li>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA SEXTA: RESPONSABILIDAD POR DAÑOS O PÉRDIDA</h3>
                    <p>EL ARRENDATARIO asume la responsabilidad total por la custodia de los equipos durante el periodo de alquiler. En caso de avería por mal uso, derrames de líquidos, caídas, robo o pérdida parcial/total, EL ARRENDATARIO cubrirá los costos integrales de reparación o reposición al valor de mercado del equipo afectado.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA SÉPTIMA: CANCELACIÓN Y REPROGRAMACIÓN</h3>
                    <ul>
                        <li><strong>Cancelación por parte de EL ARRENDATARIO:</strong> En caso de cancelar la reserva con menos de <strong>48 horas</strong> de anticipación, se aplicará una penalidad equivalente al 50% del valor pactado.</li>
                        <li><strong>Reprogramación:</strong> Podrá solicitarse hasta con <strong>7 días</strong> de anticipación, sujeta a la disponibilidad de los equipos por parte de EL ARRENDADOR.</li>
                        <li><strong>Incumplimiento de entrega:</strong> En caso de imprevistos que impidan la entrega de los equipos por parte de EL ARRENDADOR, se procederá a la devolución del 100% de los montos adelantados.</li>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA OCTAVA: INSPECCIÓN Y DEVOLUCIÓN</h3>
                    <p>Tanto al momento de la entrega como en el recojo, ambas partes realizarán una prueba de funcionamiento de los equipos para constatar su estado y dejar conformidad por escrito.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA NOVENA: PROHIBICIÓN DE SUBARRENDAMIENTO</h3>
                    <p>Queda expresamente prohibido que EL ARRENDATARIO ceda, subarriende o traslade los equipos a una ubicación distinta a la especificada en el cuadro resumen sin autorización previa del ARRENDADOR.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA DÉCIMA: CONFORMIDAD Y JURISDICCIÓN</h3>
                    <p>Ambas partes declaran haber leído y estar conformes con todas las cláusulas del presente contrato, el cual se rige por las disposiciones del Código Civil Peruano. Para cualquier controversia derivada de su interpretación o ejecución, las partes se someten a la jurisdicción de los jueces y tribunales de Lima, Perú.</p>
                </div>

                <div class="bloque-firmas">
                    <h2 class="seccion-titulo">III. CONFORMIDAD Y FIRMAS</h2>
                    <p>En señal de conformidad, las partes suscriben el presente documento por duplicado en la ciudad de Lima.</p>
                    <table class="tabla-firmas">
                        <tr>
                            <td>
                                <div class="firma-rol">ARRENDADOR</div>
                                <div class="firma-espacio"></div>
                                <div class="firma-etiqueta">EL ARRENDADOR</div>
                                <div class="firma-dato"><?= e($prestNombre) ?></div>
                                <div class="firma-dato">DNI: <?= e($prestDni) ?></div>
                            </td>
                            <td>
                                <div class="firma-rol">ARRENDATARIO</div>
                                <div class="firma-espacio"></div>
                                <div class="firma-etiqueta">EL ARRENDATARIO</div>
                                <div class="firma-dato"><?= e($cliRepresentante) ?></div>
                                <div class="firma-dato">DNI / RUC: <?= e($cliDni) ?></div>
                            </td>
                        </tr>
                    </table>
                </div>

            <?php else: ?>
                <!-- ===========================================================
                     FORMATO 2: CONTRATO DE PRESTACIÓN DE SERVICIOS MUSICALES (DJ)
                     =========================================================== -->
                <h1 class="doc-titulo">CONTRATO DE PRESTACIÓN DE SERVICIOS MUSICALES (DJ)</h1>
                <p class="doc-subtitulo">Contrato N.° <?= e($codigo) ?> | Lima, <?= e($fechaEmision) ?></p>

                <p class="doc-intro">
                    Conste por el presente documento el Contrato de Prestación de Servicios Musicales que celebran, de una parte, el PRESTADOR DEL SERVICIO y, de la otra parte, EL CLIENTE, cuyos datos y condiciones del evento se detallan en el siguiente cuadro resumen, el cual forma parte integrante del presente contrato:
                </p>

                <h2 class="seccion-titulo">I. DATOS DE LAS PARTES Y DEL EVENTO</h2>
                <table class="tabla-resumen">
                    <thead>
                        <tr>
                            <th>Concepto</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fila-grupo"><td colspan="2">DATOS DEL PRESTADOR (DJ)</td></tr>
                        <tr><td>Nombre completo</td><td><?= e($prestNombre) ?></td></tr>
                        <tr><td>Nombre artístico</td><td><?= e($prestArtistico) ?></td></tr>
                        <tr><td>DNI / RUC</td><td><?= e($prestDni) ?></td></tr>
                        <tr><td>Teléfono / WhatsApp</td><td><?= e($prestTelefono) ?></td></tr>
                        <tr><td>Correo electrónico</td><td><?= e($prestEmail) ?></td></tr>

                        <tr class="fila-grupo"><td colspan="2">DATOS DEL CLIENTE</td></tr>
                        <tr><td>Nombre completo / Razón Social</td><td><?= e($cliNombre) ?></td></tr>
                        <tr><td>DNI / RUC</td><td><?= e($cliDni) ?></td></tr>
                        <tr><td>Teléfono / WhatsApp</td><td><?= e($cliTelefono) ?></td></tr>
                        <tr><td>Domicilio</td><td><?= e($cliDomicilio) ?></td></tr>

                        <tr class="fila-grupo"><td colspan="2">DETALLES DEL EVENTO</td></tr>
                        <tr><td>Tipo de evento</td><td><?= e((string) ($contrato['tipo_evento'] ?? '')) ?></td></tr>
                        <tr><td>Fecha del evento</td><td><?= e($fechaEventoLarga) ?></td></tr>
                        <tr><td>Horario de servicio</td><td>De <?= e($horaInicio24) ?> a <?= e($horaFin24) ?> (<?= e($duracionTexto) ?> efectivas)</td></tr>
                        <tr><td>Hora de llegada / montaje</td><td><?= e($montajeFormateadoDj) ?></td></tr>
                        <tr><td>Lugar y dirección exacta</td><td><?= e($lugarCompleto) ?></td></tr>
                    </tbody>
                </table>

                <h2 class="seccion-titulo">II. CLÁUSULAS DEL CONTRATO</h2>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA PRIMERA: OBJETO DEL CONTRATO</h3>
                    <p>EL PRESTADOR se compromete a brindar servicios profesionales de DJ y musicalización en vivo para el evento detallado en el cuadro resumen, garantizando puntualidad, presentación adecuada al tipo de evento y una selección musical acorde a las preferencias acordadas con EL CLIENTE.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA SEGUNDA: EQUIPAMIENTO INCLUIDO</h3>
                    <p>El servicio contratado incluye el siguiente equipamiento provisto por EL PRESTADOR:</p>
                    <ul>
                        <?php foreach ($itemsEquipo as $item): ?>
                            <li><?= e($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA TERCERA: HONORARIOS Y FORMA DE PAGO</h3>
                    <p>
                        El valor total por los servicios contratados asciende a la suma de
                        <strong><?= e(formato_soles($montoTotal, $moneda)) ?></strong> (Son: <?= e($totalLetras) ?>)<?php if ($montoTransporte > 0): ?>,
                        el cual incluye <?= e(formato_soles($montoServicio, $moneda)) ?> por concepto de servicios musicales y <?= e(formato_soles($montoTransporte, $moneda)) ?> por movilidad del DJ<?php endif; ?>.
                        Dicho monto será abonado de la siguiente manera:
                    </p>
                    <?php if ($formaPagoCustom !== ''): ?>
                        <p><?= nl2br(e($formaPagoCustom)) ?></p>
                    <?php else: ?>
                        <ol>
                            <?php if ($montoAdelanto <= 0): ?>
                                <li><strong>Pago completo (100%):</strong> <?= e(formato_soles($montoTotal, $moneda)) ?>, pagadero íntegramente al llegar al lugar del evento y dejar el equipo completamente instalado y listo para su uso.</li>
                            <?php elseif ($saldoPendiente > 0): ?>
                                <li><strong>Adelanto / Seña de reserva:</strong> <?= e(formato_soles($montoAdelanto, $moneda)) ?>, abonado para separar la fecha en agenda.</li>
                                <li><strong>Saldo restante:</strong> <?= e(formato_soles($saldoPendiente, $moneda)) ?>, pagadero íntegramente al llegar al lugar del evento y dejar el equipo completamente instalado y listo para su uso.</li>
                            <?php else: ?>
                                <li><strong>Pago completo (100%):</strong> <?= e(formato_soles($montoTotal, $moneda)) ?>, cancelado íntegramente.</li>
                            <?php endif; ?>
                        </ol>
                    <?php endif; ?>
                    <p class="medios-pago-titulo">Medios de pago habilitados:</p>
                    <ul>
                        <li>Yape / Plin: <?= e($pagoYapePlin) ?></li>
                        <li>Transferencia bancaria: <?= e($pagoBanco) ?></li>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA CUARTA: HORAS ADICIONALES</h3>
                    <p>En caso EL CLIENTE desee extender el horario del servicio más allá de lo pactado, deberá solicitarlo directamente a EL PRESTADOR, sujeto a disponibilidad. Cada hora adicional (o fracción superior a 15 minutos) tendrá un costo de <?= e($tarifaExtraTxt) ?>, el cual deberá cancelarse por adelantado al momento de aprobarse la extensión.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA QUINTA: REQUISITOS TÉCNICOS Y LOGÍSTICOS (RIDER BÁSICO)</h3>
                    <p>Para el correcto desarrollo del servicio, EL CLIENTE se compromete a proporcionar:</p>
                    <ul>
                        <li>Acceso al local con al menos 1/2 hora de anticipación para montaje y prueba de sonido, así como facilidades de ingreso/salida para el traslado de equipos.</li>
                        <li>Un espacio exclusivo, estable y nivelado (mesa firme de mínimo 1.20 m de ancho) protegido de la lluvia, sol directo, humedad y tráfico de invitados.</li>
                        <li>Suministro eléctrico estable (220V) con toma exclusiva y segura cercana a la cabina.</li>
                        <li>Hidratación y refrigerio para EL PRESTADOR en eventos con duración igual o superior a 4 horas (opcional según acuerdo).</li>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA SEXTA: SEGURIDAD Y RESPONSABILIDAD POR EQUIPOS</h3>
                    <p>EL CLIENTE garantiza un ambiente seguro para EL PRESTADOR y su equipamiento durante toda su permanencia en el local. Cualquier daño, derrame de líquidos, caída, falla eléctrica del establecimiento o sustracción que afecte los equipos de EL PRESTADOR por acción de los invitados, personal del local o terceros será asumido íntegramente por EL CLIENTE por su valor de reparación o reposición.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA SÉPTIMA: CANCELACIÓN Y REPROGRAMACIÓN</h3>
                    <ul>
                        <li><strong>Cancelación por parte de EL CLIENTE:</strong> Debido a que la reserva asigna y bloquea la fecha en agenda, limitando la aceptación de otros contratos, en caso de cancelación con menos de <strong>48 horas</strong> de anticipación al evento, EL CLIENTE asumirá una penalidad equivalente al 50% del valor total del servicio contratado.</li>
                        <li><strong>Reprogramación:</strong> Podrá solicitarse por única vez con un mínimo de <strong>7 días</strong> de anticipación, quedando sujeta a la disponibilidad de agenda de EL PRESTADOR.</li>
                        <li><strong>Cancelación por parte de EL PRESTADOR:</strong> Ante una situación de fuerza mayor debidamente acreditada que impida su asistencia, EL PRESTADOR gestionará un DJ reemplazo de nivel profesional equivalente previa coordinación con EL CLIENTE, o procederá a la devolución del 100% del monto abonado.</li>
                    </ul>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA OCTAVA: REPERTORIO MUSICAL</h3>
                    <p>EL CLIENTE podrá enviar una lista referencial de géneros preferidos, canciones imprescindibles o temas a evitar hasta <strong>3 días</strong> antes del evento. EL PRESTADOR mantendrá criterio profesional para realizar mezclas y transiciones que aseguren la mejor experiencia en la pista.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA NOVENA: USO DE IMAGEN Y PROMOCIÓN</h3>
                    <p>EL CLIENTE autoriza a EL PRESTADOR a capturar fotografías o videos breves desde la cabina con fines de portafolio y promoción en redes sociales, salvo indicación expresa en contrario comunicada por escrito antes del evento.</p>
                </div>

                <div class="clausula">
                    <h3 class="clausula__titulo">CLÁUSULA DÉCIMA: CONFORMIDAD Y JURISDICCIÓN</h3>
                    <p>Ambas partes declaran haber leído y estar conformes con todas las cláusulas del presente contrato, el cual se rige por las disposiciones del Código Civil Peruano. Para cualquier controversia derivada de su interpretación o ejecución, las partes se someten a la jurisdicción de los jueces y tribunales de Lima, Perú.</p>
                </div>

                <div class="bloque-firmas">
                    <h2 class="seccion-titulo">III. CONFORMIDAD Y FIRMAS</h2>
                    <p>En señal de conformidad, las partes suscriben el presente documento por duplicado en la ciudad de Lima.</p>
                    <table class="tabla-firmas">
                        <tr>
                            <td>
                                <div class="firma-rol">PRESTADOR DEL SERVICIO</div>
                                <div class="firma-espacio"></div>
                                <div class="firma-etiqueta">EL PRESTADOR (DJ)</div>
                                <div class="firma-dato"><?= e($prestNombre) ?></div>
                                <div class="firma-dato">DNI: <?= e($prestDni) ?></div>
                            </td>
                            <td>
                                <div class="firma-rol">CLIENTE</div>
                                <div class="firma-espacio"></div>
                                <div class="firma-etiqueta">EL CLIENTE</div>
                                <div class="firma-dato"><?= e($cliRepresentante) ?></div>
                                <div class="firma-dato">DNI / RUC: <?= e($cliDni) ?></div>
                            </td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </article>
</body>
</html>
