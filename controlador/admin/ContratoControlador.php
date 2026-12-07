<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class ContratoControlador extends ControladorBase
{
    public function index(): void
    {
        $filtros = [
            'q'                => Validador::texto($_GET['q'] ?? '', 100),
            'estado_id'        => Validador::texto($_GET['estado_id'] ?? '', 10),
            'tipo_contrato_id' => Validador::texto($_GET['tipo_contrato_id'] ?? '', 10),
            'anio'             => Validador::texto($_GET['anio'] ?? '', 4),
            'mes'              => Validador::texto($_GET['mes'] ?? '', 2),
        ];

        $contratos = Contrato::listar($filtros);

        $this->render('admin/contratos/index', [
            'titulo'          => 'Contratos y Eventos — Panel DJ Bailarín',
            'menuActivo'      => 'contratos',
            'config'          => Configuracion::todas(),
            'contratos'       => $contratos,
            'tiposContrato'   => TipoContrato::listarActivos(),
            'estadosContrato' => EstadoContrato::listarActivos(),
            'filtros'         => $filtros,
        ], 'admin');
    }

    public function crear(): void
    {
        $fechaPre = Validador::texto($_GET['fecha'] ?? '', 10);
        if (!Validador::fechaIso($fechaPre)) {
            $fechaPre = Configuracion::obtener('anio_calendario', '2027') . '-01-01';
        }

        $tipos   = TipoContrato::listarActivos();
        $estados = EstadoContrato::listarActivos();
        $tipoDefecto   = $tipos[0] ?? ['id' => 1, 'codigo' => 'servicios_dj', 'equipamiento_defecto' => FormatoContrato::equipamientoPorDefecto('servicios_dj')];
        $estadoDefecto = EstadoContrato::buscarPorCodigo('pendiente') ?? ($estados[0] ?? ['id' => 1, 'codigo' => 'pendiente']);

        $this->render('admin/contratos/formulario', [
            'titulo'          => 'Nuevo Contrato — Panel DJ Bailarín',
            'menuActivo'      => 'contratos',
            'config'          => Configuracion::todas(),
            'clientes'        => Cliente::listar(),
            'tiposContrato'   => $tipos,
            'estadosContrato' => $estados,
            'contrato'        => [
                'tipo_contrato_id'      => (int) $tipoDefecto['id'],
                'tipo_contrato'         => (string) $tipoDefecto['codigo'],
                'estado_id'             => (int) $estadoDefecto['id'],
                'estado'                => (string) $estadoDefecto['codigo'],
                'fecha_evento'          => $fechaPre,
                'fecha_emision'         => date('Y-m-d'),
                'hora_inicio'           => '20:00',
                'hora_fin'              => '01:00',
                'hora_entrega_montaje'  => '19:30',
                'hora_recojo'           => '01:30',
                'dia_completo'          => 0,
                'monto_servicio'        => '200.00',
                'monto_transporte'      => '20.00',
                'monto_total'           => '220.00',
                'monto_adelanto'        => '0.00',
                'tarifa_hora_extra'     => '40.00',
                'equipamiento_incluido' => (string) ($tipoDefecto['equipamiento_defecto'] ?? FormatoContrato::equipamientoPorDefecto('servicios_dj')),
                'forma_pago_texto'      => '',
            ],
            'esEdicion'       => false,
        ], 'admin');
    }

    public function guardar(): void
    {
        Csrf::exigirValido();

        $procesado = $this->extraerYValidarFormulario(null);
        if (!$procesado['ok']) {
            $this->flash('error', $procesado['error']);
            $this->redirigir('/admin/contratos/nuevo?fecha=' . urlencode((string) ($_POST['fecha_evento'] ?? '')));
        }

        $datos = $procesado['datos'];
        $anioEvento = (int) substr($datos['fecha_evento'], 0, 4);
        $datos['codigo_contrato'] = Contrato::generarCodigo($anioEvento);
        $datos['creado_por']      = Auth::id();

        // Manejo opcional de archivo PDF
        if (!empty($_FILES['contrato_pdf']['name'])) {
            $resPdf = ArchivoContratoServicio::guardarPdf($_FILES['contrato_pdf'], $datos['codigo_contrato']);
            if (!$resPdf['ok']) {
                $this->flash('error', $resPdf['error'] ?? 'No se pudo subir el PDF.');
                $this->redirigir('/admin/contratos/nuevo?fecha=' . urlencode($datos['fecha_evento']));
            }
            $datos['contrato_pdf_nombre'] = $resPdf['nombre_original'];
            $datos['contrato_pdf_ruta']   = $resPdf['ruta_interna'];
        }

        $id = Contrato::crear($datos);
        $this->flash('exito', 'Contrato ' . $datos['codigo_contrato'] . ' creado correctamente.');
        $this->redirigir('/admin/contratos/' . $id);
    }

    /** @param array<string, mixed> $params */
    public function ver(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if (!$contrato) {
            $this->flash('error', 'Contrato no encontrado.');
            $this->redirigir('/admin/contratos');
        }

        $this->render('admin/contratos/ver', [
            'titulo'     => 'Contrato ' . $contrato['codigo_contrato'] . ' — DJ Bailarín',
            'menuActivo' => 'contratos',
            'config'     => Configuracion::todas(),
            'contrato'   => $contrato,
        ], 'admin');
    }

    /** @param array<string, mixed> $params */
    public function editar(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if (!$contrato) {
            $this->flash('error', 'Contrato no encontrado.');
            $this->redirigir('/admin/contratos');
        }

        $this->render('admin/contratos/formulario', [
            'titulo'          => 'Editar ' . $contrato['codigo_contrato'] . ' — Panel DJ Bailarín',
            'menuActivo'      => 'contratos',
            'config'          => Configuracion::todas(),
            'clientes'        => Cliente::listar(),
            'tiposContrato'   => TipoContrato::listarActivos(),
            'estadosContrato' => EstadoContrato::listarActivos(),
            'contrato'        => $contrato,
            'esEdicion'       => true,
        ], 'admin');
    }

    /** @param array<string, mixed> $params */
    public function actualizar(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        $actual = Contrato::buscarPorId($id);
        if (!$actual) {
            $this->flash('error', 'Contrato no encontrado.');
            $this->redirigir('/admin/contratos');
        }

        $procesado = $this->extraerYValidarFormulario($id);
        if (!$procesado['ok']) {
            $this->flash('error', $procesado['error']);
            $this->redirigir('/admin/contratos/' . $id . '/editar');
        }

        $datos = $procesado['datos'];
        $datos['contrato_pdf_nombre'] = $actual['contrato_pdf_nombre'];
        $datos['contrato_pdf_ruta']   = $actual['contrato_pdf_ruta'];

        if (!empty($_FILES['contrato_pdf']['name'])) {
            $resPdf = ArchivoContratoServicio::guardarPdf($_FILES['contrato_pdf'], (string) $actual['codigo_contrato']);
            if (!$resPdf['ok']) {
                $this->flash('error', $resPdf['error'] ?? 'No se pudo actualizar el PDF.');
                $this->redirigir('/admin/contratos/' . $id . '/editar');
            }
            ArchivoContratoServicio::eliminar($actual['contrato_pdf_ruta']);
            $datos['contrato_pdf_nombre'] = $resPdf['nombre_original'];
            $datos['contrato_pdf_ruta']   = $resPdf['ruta_interna'];
        }

        Contrato::actualizar($id, $datos);
        $this->flash('exito', 'Contrato ' . $actual['codigo_contrato'] . ' actualizado correctamente.');
        $this->redirigir('/admin/contratos/' . $id);
    }

    /** @param array<string, mixed> $params */
    public function cambiarEstado(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if (!$contrato) {
            $this->flash('error', 'Contrato no encontrado.');
            $this->redirigir('/admin/contratos');
        }

        $estadoId     = (int) ($_POST['estado_id'] ?? 0);
        $estadoCodigo = Validador::texto($_POST['estado'] ?? '', 30);
        $liquidar     = ($_POST['liquidar_saldo'] ?? '0') === '1';

        $estadoObj = $estadoId > 0
            ? EstadoContrato::buscarPorId($estadoId)
            : EstadoContrato::buscarPorCodigo($estadoCodigo);

        if (!$estadoObj) {
            $this->flash('error', 'Estado inválido.');
            $this->redirigir('/admin/contratos/' . $id);
        }

        Contrato::actualizarEstado($id, (int) $estadoObj['id'], $liquidar);
        $this->flash('exito', 'Contrato ' . $contrato['codigo_contrato'] . ' marcado como ' . $estadoObj['nombre'] . '.');
        $this->redirigir('/admin/contratos/' . $id);
    }

    /** @param array<string, mixed> $params */
    public function eliminar(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        $actual = Contrato::buscarPorId($id);
        if ($actual) {
            ArchivoContratoServicio::eliminar($actual['contrato_pdf_ruta']);
            Contrato::eliminar($id);
            $this->flash('exito', 'Contrato ' . $actual['codigo_contrato'] . ' eliminado.');
        }

        $this->redirigir('/admin/contratos');
    }

    /** @param array<string, mixed> $params */
    public function descargarPdf(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if (!$contrato || empty($contrato['contrato_pdf_ruta'])) {
            http_response_code(404);
            exit('Este contrato no tiene un PDF adjunto.');
        }

        $descargar = isset($_GET['descargar']) && $_GET['descargar'] === '1';
        ArchivoContratoServicio::servirDescarga(
            (string) $contrato['contrato_pdf_ruta'],
            (string) ($contrato['contrato_pdf_nombre'] ?: $contrato['codigo_contrato'] . '.pdf'),
            !$descargar
        );
    }

    /** @param array<string, mixed> $params */
    public function subirPdf(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if (!$contrato) {
            $this->flash('error', 'Contrato no encontrado.');
            $this->redirigir('/admin/contratos');
        }

        if (empty($_FILES['contrato_pdf']['name'])) {
            $this->flash('error', 'Selecciona un archivo PDF para subir o reemplazar.');
            $this->redirigir('/admin/contratos/' . $id);
        }

        $resPdf = ArchivoContratoServicio::guardarPdf($_FILES['contrato_pdf'], (string) $contrato['codigo_contrato']);
        if (!$resPdf['ok']) {
            $this->flash('error', $resPdf['error'] ?? 'No se pudo subir el PDF.');
            $this->redirigir('/admin/contratos/' . $id);
        }

        ArchivoContratoServicio::eliminar($contrato['contrato_pdf_ruta']);
        Contrato::actualizarPdf($id, (string) $resPdf['nombre_original'], (string) $resPdf['ruta_interna']);

        $this->flash('exito', 'PDF del contrato guardado y reemplazado correctamente en el servidor.');
        $this->redirigir('/admin/contratos/' . $id);
    }

    /** @param array<string, mixed> $params */
    public function eliminarPdf(array $params): void
    {
        Csrf::exigirValido();

        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if ($contrato && !empty($contrato['contrato_pdf_ruta'])) {
            ArchivoContratoServicio::eliminar((string) $contrato['contrato_pdf_ruta']);
            Contrato::limpiarPdf($id);
            $this->flash('exito', 'Archivo PDF eliminado del contrato.');
        }

        $this->redirigir('/admin/contratos/' . $id);
    }

    /** @param array<string, mixed> $params */
    public function imprimir(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $contrato = Contrato::buscarPorId($id);
        if (!$contrato) {
            $this->flash('error', 'Contrato no encontrado.');
            $this->redirigir('/admin/contratos');
        }

        $this->render('admin/contratos/imprimir', [
            'titulo'   => 'Contrato ' . $contrato['codigo_contrato'],
            'config'   => Configuracion::todas(),
            'contrato' => $contrato,
        ], null);
    }

    /**
     * Endpoint AJAX para validar en vivo la regla de horarios + 2 horas de separación.
     */
    public function verificarHorario(): void
    {
        $fecha       = Validador::texto($_GET['fecha'] ?? '', 10);
        $horaInicio  = Validador::texto($_GET['hora_inicio'] ?? '', 5);
        $horaFin     = Validador::texto($_GET['hora_fin'] ?? '', 5);
        $diaCompleto = ($_GET['dia_completo'] ?? '0') === '1';
        $excluirId   = isset($_GET['excluir_id']) && ctype_digit((string) $_GET['excluir_id'])
            ? (int) $_GET['excluir_id']
            : null;

        $resultado = Contrato::verificarDisponibilidadHorario(
            $fecha,
            $horaInicio,
            $horaFin,
            $diaCompleto,
            $excluirId
        );

        $this->json([
            'ok'         => true,
            'disponible' => $resultado['disponible'],
            'motivo'     => $resultado['motivo'] ?? 'Horario libre (respeta el margen mínimo de 2 horas).',
        ]);
    }

    /**
     * Valida los datos del formulario de contrato (creando cliente inline si corresponde)
     * y verifica disponibilidad horaria con el margen de 2 horas.
     *
     * @return array{ok:bool, error?:string, datos?:array<string, mixed>}
     */
    private function extraerYValidarFormulario(?int $contratoId): array
    {
        $modoCliente = Validador::texto($_POST['modo_cliente'] ?? 'existente', 20);
        $clienteId   = (int) ($_POST['cliente_id'] ?? 0);

        if ($modoCliente === 'nuevo' || $clienteId <= 0) {
            $nombreCli = Validador::texto($_POST['nuevo_cliente_nombre'] ?? '', 150);
            $telCli    = Validador::texto($_POST['nuevo_cliente_telefono'] ?? '', 30);
            $docCli    = Validador::texto($_POST['nuevo_cliente_documento'] ?? '', 30);
            $emailCli  = Validador::texto($_POST['nuevo_cliente_email'] ?? '', 150);
            $domCli    = Validador::texto($_POST['nuevo_cliente_domicilio'] ?? '', 255);
            $repCli    = Validador::texto($_POST['nuevo_cliente_representante'] ?? '', 150);

            if ($nombreCli === '' || $telCli === '') {
                return ['ok' => false, 'error' => 'Selecciona un cliente existente o ingresa nombre y teléfono para el nuevo cliente.'];
            }
            if (!Validador::email($emailCli)) {
                return ['ok' => false, 'error' => 'El correo electrónico del cliente no es válido.'];
            }

            $clienteId = Cliente::crear([
                'nombre_completo'     => $nombreCli,
                'documento_identidad' => $docCli,
                'telefono'            => $telCli,
                'email'               => $emailCli,
                'domicilio'           => $domCli,
                'representante_firma' => $repCli,
                'notas'               => '',
            ]);
        } elseif (!Cliente::buscarPorId($clienteId)) {
            return ['ok' => false, 'error' => 'El cliente seleccionado no existe.'];
        }

        $tipoId  = (int) ($_POST['tipo_contrato_id'] ?? 0);
        $tipoObj = $tipoId > 0
            ? TipoContrato::buscarPorId($tipoId)
            : TipoContrato::buscarPorCodigo(Validador::texto($_POST['tipo_contrato'] ?? 'servicios_dj', 30));
        if (!$tipoObj) {
            return ['ok' => false, 'error' => 'El tipo de contrato seleccionado no existe.'];
        }
        $tipoContrato = (string) $tipoObj['codigo'];

        $estadoId  = (int) ($_POST['estado_id'] ?? 0);
        $estadoObj = $estadoId > 0
            ? EstadoContrato::buscarPorId($estadoId)
            : EstadoContrato::buscarPorCodigo(Validador::texto($_POST['estado'] ?? 'pendiente', 30));
        if (!$estadoObj) {
            return ['ok' => false, 'error' => 'El estado de contrato seleccionado no existe.'];
        }

        $fecha         = Validador::texto($_POST['fecha_evento'] ?? '', 10);
        $fechaEmision  = Validador::texto($_POST['fecha_emision'] ?? date('Y-m-d'), 10);
        if (!Validador::fechaIso($fechaEmision)) {
            $fechaEmision = date('Y-m-d');
        }
        $horaInicio    = Validador::texto($_POST['hora_inicio'] ?? '', 5);
        $horaFin       = Validador::texto($_POST['hora_fin'] ?? '', 5);
        $horaEntrega   = Validador::texto($_POST['hora_entrega_montaje'] ?? '', 80);
        $horaRecojo    = Validador::texto($_POST['hora_recojo'] ?? '', 80);
        $diaCompleto   = isset($_POST['dia_completo']) && $_POST['dia_completo'] === '1';
        $tipoEvento    = Validador::texto($_POST['tipo_evento'] ?? '', 80);
        $lugarNombre   = Validador::texto($_POST['lugar_nombre'] ?? '', 150);
        $lugarDir      = Validador::texto($_POST['lugar_direccion'] ?? '', 255);
        $equipamiento  = trim((string) ($_POST['equipamiento_incluido'] ?? ''));
        $formaPagoTxt  = trim((string) ($_POST['forma_pago_texto'] ?? ''));
        $obs           = Validador::texto($_POST['observaciones'] ?? '', 2000);

        $montoServicio   = Validador::monto($_POST['monto_servicio'] ?? 0);
        $montoTransporte = Validador::monto($_POST['monto_transporte'] ?? 0);
        $montoTotal      = Validador::monto($_POST['monto_total'] ?? 0);
        $montoAdelanto   = Validador::monto($_POST['monto_adelanto'] ?? 0);
        $tarifaExtra     = Validador::monto($_POST['tarifa_hora_extra'] ?? 40);

        if ($tipoEvento === '' || $lugarNombre === '') {
            return ['ok' => false, 'error' => 'El tipo de evento y el nombre del local/lugar son obligatorios.'];
        }

        if ($montoServicio === null || $montoTransporte === null || $montoTotal === null || $montoAdelanto === null || $tarifaExtra === null) {
            return ['ok' => false, 'error' => 'Los montos en Soles deben ser números positivos válidos.'];
        }

        if ($montoServicio > 0 || $montoTransporte > 0) {
            $montoTotal = round($montoServicio + $montoTransporte, 2);
        }

        // Si el estado es Pagado, el monto cobrado equivale al 100% del total (saldo S/ 0.00)
        if ((string) $estadoObj['codigo'] === 'pagado' && $montoTotal > 0) {
            $montoAdelanto = $montoTotal;
        }

        if ($montoAdelanto > $montoTotal) {
            return ['ok' => false, 'error' => 'El adelanto/seña no puede ser mayor al monto total del contrato.'];
        }

        $rango = Validador::rangoEvento($fecha, $horaInicio, $horaFin);
        if ($rango === null) {
            return ['ok' => false, 'error' => 'Verifica la fecha, hora de inicio y hora de fin del evento.'];
        }

        // Si no se especificó hora de entrega/montaje, calcular 30 min antes del inicio
        if ($horaEntrega === '') {
            $horaEntrega = $rango['inicio']->modify('-30 minutes')->format('H:i');
        }
        // Si es alquiler y no se especificó hora de recojo, calcular 30 min después del fin
        if ($tipoContrato === 'alquiler' && $horaRecojo === '') {
            $horaRecojo = $rango['fin']->modify('+30 minutes')->format('H:i');
        }

        // Si el estado ocupa agenda (ocupa_agenda = 1 en tabla estados_contrato), validar regla de 2h
        if ((int) $estadoObj['ocupa_agenda'] === 1) {
            $check = Contrato::verificarDisponibilidadHorario(
                $fecha,
                $horaInicio,
                $horaFin,
                $diaCompleto,
                $contratoId
            );
            if (!$check['disponible']) {
                return ['ok' => false, 'error' => $check['motivo'] ?? 'Horario no disponible.'];
            }
        }

        return [
            'ok'    => true,
            'datos' => [
                'tipo_contrato_id'      => (int) $tipoObj['id'],
                'estado_id'             => (int) $estadoObj['id'],
                'cliente_id'            => $clienteId,
                'fecha_evento'          => $fecha,
                'fecha_emision'         => $fechaEmision,
                'hora_inicio'           => $horaInicio . ':00',
                'hora_fin'              => $horaFin . ':00',
                'inicio_dt'             => $rango['inicio']->format('Y-m-d H:i:s'),
                'fin_dt'                => $rango['fin']->format('Y-m-d H:i:s'),
                'hora_entrega_montaje'  => $horaEntrega,
                'hora_recojo'           => $horaRecojo,
                'dia_completo'          => $diaCompleto,
                'tipo_evento'           => $tipoEvento,
                'lugar_nombre'          => $lugarNombre,
                'lugar_direccion'       => $lugarDir,
                'monto_servicio'        => $montoServicio,
                'monto_transporte'      => $montoTransporte,
                'monto_total'           => $montoTotal,
                'monto_adelanto'        => $montoAdelanto,
                'tarifa_hora_extra'     => $tarifaExtra,
                'equipamiento_incluido' => mb_substr($equipamiento, 0, 3000),
                'forma_pago_texto'      => mb_substr($formaPagoTxt, 0, 1500),
                'observaciones'         => $obs,
            ],
        ];
    }
}
