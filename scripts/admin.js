/**
 * Interacciones del Panel Administrativo (Vanilla JS + Vuexy / Bootstrap 5) — DJ George
 * - Inicialización limpia del menú lateral Vuexy (escritorio y móvil)
 * - Cálculo en vivo de total y saldo pendiente en Soles (S/)
 * - Cambio dinámico de etiquetas entre Contrato Servicios DJ y Alquiler de Equipos
 * - Validación AJAX en vivo de horarios + margen mínimo de 2 horas
 * - Modal Bootstrap 5 de edición de clientes
 */
(function () {
    'use strict';

    // 1. Inicializar menú lateral Vuexy
    const layoutMenuEl = document.getElementById('layout-menu');
    if (layoutMenuEl && typeof window.Menu !== 'undefined') {
        new window.Menu(layoutMenuEl, {
            orientation: 'vertical',
            closeChildren: false
        });
    }

    document.querySelectorAll('.layout-menu-toggle').forEach((item) => {
        item.addEventListener('click', (e) => {
            e.preventDefault();
            if (window.Helpers && typeof window.Helpers.toggleCollapsed === 'function') {
                window.Helpers.toggleCollapsed();
            }
        });
    });

    // 2. Confirmaciones destructivas
    document.querySelectorAll('[data-confirmar]').forEach((el) => {
        el.addEventListener('submit', (e) => {
            if (!window.confirm(el.dataset.confirmar)) {
                e.preventDefault();
            }
        });
    });

    // 3. Formulario de contrato
    const formContrato = document.getElementById('form-contrato');
    if (formContrato) {
        const selectTipo      = document.getElementById('tipo_contrato_id');
        const lblEntrega      = document.getElementById('lbl-entrega-montaje');
        const inputEntrega    = document.getElementById('hora_entrega_montaje');
        const campoRecojo     = document.getElementById('campo-hora-recojo');
        const lblServicio     = document.getElementById('lbl-monto-servicio');
        const lblTransporte   = document.getElementById('lbl-monto-transporte');
        const txtEquip        = document.getElementById('equipamiento_incluido');
        const btnEquipDef     = document.getElementById('btn-cargar-equip-defecto');

        const inputServicio   = document.getElementById('monto_servicio');
        const inputTransporte = document.getElementById('monto_transporte');
        const inputTotal      = document.getElementById('monto_total');
        const inputAdelanto   = document.getElementById('monto_adelanto');
        const outSaldo        = document.getElementById('saldo_calculado');
        const simbolo         = formContrato.dataset.moneda || 'S/';

        const todosEquipDefecto = Array.from(selectTipo?.options || []).map(o => (o.dataset.equip || '').trim());

        const actualizarFormatoContrato = (forzarEquip = false) => {
            const optSel = selectTipo?.options[selectTipo.selectedIndex];
            const codigoTipo = optSel?.dataset.codigo || 'servicios_dj';
            const esAlquiler = codigoTipo === 'alquiler';
            if (lblEntrega) lblEntrega.textContent = esAlquiler ? 'Hora de entrega' : 'Hora de llegada / montaje';
            if (campoRecojo) campoRecojo.style.display = esAlquiler ? '' : 'none';
            if (lblServicio) lblServicio.textContent = esAlquiler ? `Renta de equipos (${simbolo}) *` : `Servicios musicales (${simbolo}) *`;
            if (lblTransporte) lblTransporte.textContent = esAlquiler ? `Transporte (${simbolo})` : `Movilidad DJ (${simbolo})`;

            if (txtEquip && optSel) {
                const equipOpt = (optSel.dataset.equip || '').trim();
                const actual = txtEquip.value.trim();
                if (forzarEquip || actual === '' || todosEquipDefecto.includes(actual)) {
                    txtEquip.value = equipOpt;
                }
            }
        };

        selectTipo?.addEventListener('change', () => actualizarFormatoContrato(false));
        btnEquipDef?.addEventListener('click', () => actualizarFormatoContrato(true));
        actualizarFormatoContrato(false);

        const actualizarSaldo = () => {
            const serv  = parseFloat(inputServicio?.value || '0') || 0;
            const trans = parseFloat(inputTransporte?.value || '0') || 0;
            const total = serv + trans;
            if (inputTotal) inputTotal.value = total.toFixed(2);
            const adelanto = parseFloat(inputAdelanto?.value || '0') || 0;
            const saldo = Math.max(0, total - adelanto);
            if (outSaldo) outSaldo.textContent = `${simbolo} ${saldo.toFixed(2)}`;
        };

        inputServicio?.addEventListener('input', actualizarSaldo);
        inputTransporte?.addEventListener('input', actualizarSaldo);
        inputAdelanto?.addEventListener('input', actualizarSaldo);
        actualizarSaldo();

        // Alternar cliente existente vs nuevo cliente
        const radiosModo   = formContrato.querySelectorAll('input[name="modo_cliente"]');
        const bloqueExiste = document.getElementById('bloque-cliente-existente');
        const bloqueNuevo  = document.getElementById('bloque-cliente-nuevo');

        const toggleModoCliente = () => {
            const seleccionado = formContrato.querySelector('input[name="modo_cliente"]:checked')?.value || 'existente';
            if (bloqueExiste) bloqueExiste.style.display = seleccionado === 'existente' ? '' : 'none';
            if (bloqueNuevo) bloqueNuevo.style.display = seleccionado === 'nuevo' ? '' : 'none';
        };

        radiosModo.forEach(r => r.addEventListener('change', toggleModoCliente));
        toggleModoCliente();

        // Verificación en vivo de choque de horarios + regla mínima de 2 horas
        const urlVerificar = formContrato.dataset.urlVerificar;
        const excluirId    = formContrato.dataset.contratoId || '';
        const campoFecha   = document.getElementById('fecha_evento');
        const campoIni     = document.getElementById('hora_inicio');
        const campoFin     = document.getElementById('hora_fin');
        const campoDia     = document.getElementById('dia_completo');
        const campoEstado  = document.getElementById('estado_id');
        const cajaEstado   = document.getElementById('estado-horario-box');

        let timerVerificar = null;

        async function verificarHorarioVivo() {
            if (!urlVerificar || !cajaEstado) return;
            const optEst = campoEstado?.options[campoEstado.selectedIndex];
            if (optEst && optEst.dataset.ocupaAgenda === '0') {
                cajaEstado.className = 'estado-horario-box';
                cajaEstado.textContent = 'Este estado no ocupa ni bloquea horarios en la agenda.';
                return;
            }

            const fecha = campoFecha?.value || '';
            const hi    = campoIni?.value || '';
            const hf    = campoFin?.value || '';
            const dc    = campoDia?.checked ? '1' : '0';

            if (!fecha || !hi || !hf) return;

            cajaEstado.className = 'estado-horario-box';
            cajaEstado.textContent = 'Verificando disponibilidad y margen mínimo de 2 horas...';

            try {
                const qs = new URLSearchParams({
                    fecha,
                    hora_inicio: hi,
                    hora_fin: hf,
                    dia_completo: dc,
                    excluir_id: excluirId
                });
                const resp = await fetch(`${urlVerificar}?${qs.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await resp.json();
                if (data.disponible) {
                    cajaEstado.className = 'estado-horario-box estado-horario-box--ok';
                    cajaEstado.textContent = '✓ ' + data.motivo;
                } else {
                    cajaEstado.className = 'estado-horario-box estado-horario-box--error';
                    cajaEstado.textContent = '✕ ' + data.motivo;
                }
            } catch (e) {
                cajaEstado.className = 'estado-horario-box';
                cajaEstado.textContent = 'No se pudo verificar el horario en vivo.';
            }
        }

        const programarVerificacion = () => {
            clearTimeout(timerVerificar);
            timerVerificar = setTimeout(verificarHorarioVivo, 260);
        };

        // Cálculo automático de hora de entrega/montaje (-30 min) y recojo (+30 min)
        const inputRecojo = document.getElementById('hora_recojo');
        const desplazarHora = (horaStr, deltaMinutos) => {
            if (!horaStr || !/^\d{2}:\d{2}/.test(horaStr)) return '';
            const [h, m] = horaStr.split(':').map(Number);
            let total = (h * 60 + m + deltaMinutos) % (24 * 60);
            if (total < 0) total += 24 * 60;
            const nh = String(Math.floor(total / 60)).padStart(2, '0');
            const nm = String(total % 60).padStart(2, '0');
            return `${nh}:${nm}`;
        };

        const sincronizarEntrega = () => {
            if (campoIni && inputEntrega && campoIni.value) {
                inputEntrega.value = desplazarHora(campoIni.value, -30);
            }
        };

        const sincronizarRecojo = () => {
            if (campoFin && inputRecojo && campoFin.value) {
                inputRecojo.value = desplazarHora(campoFin.value, 30);
            }
        };

        campoIni?.addEventListener('change', sincronizarEntrega);
        campoIni?.addEventListener('input', sincronizarEntrega);
        campoFin?.addEventListener('change', sincronizarRecojo);
        campoFin?.addEventListener('input', sincronizarRecojo);

        // Si es contrato nuevo o el campo está vacío, calcular automáticamente al cargar
        if (inputEntrega && !inputEntrega.value) sincronizarEntrega();
        if (inputRecojo && !inputRecojo.value) sincronizarRecojo();

        const sincronizarEstadoPagado = () => {
            const optEst = campoEstado?.options[campoEstado.selectedIndex];
            if (optEst && optEst.dataset.codigo === 'pagado' && inputTotal && inputAdelanto) {
                const total = parseFloat(inputTotal.value || '0') || 0;
                if (total > 0) {
                    inputAdelanto.value = total.toFixed(2);
                    actualizarSaldo();
                }
            }
        };

        campoEstado?.addEventListener('change', sincronizarEstadoPagado);

        [campoFecha, campoIni, campoFin, campoDia, campoEstado].forEach(el => {
            el?.addEventListener('change', programarVerificacion);
        });
        verificarHorarioVivo();
    }

    // 4. Modal Bootstrap 5 de edición de clientes
    const modalCli = document.getElementById('modal-editar-cliente');
    const formEditCli = document.getElementById('form-editar-cliente');
    if (modalCli && formEditCli) {
        document.querySelectorAll('[data-editar-cliente]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const datos = JSON.parse(btn.dataset.editarCliente);
                formEditCli.action = btn.dataset.actionUrl;
                document.getElementById('edit_cli_nombre').value = datos.nombre_completo || '';
                document.getElementById('edit_cli_rep').value = datos.representante_firma || '';
                document.getElementById('edit_cli_doc').value = datos.documento_identidad || '';
                document.getElementById('edit_cli_tel').value = datos.telefono || '';
                document.getElementById('edit_cli_dom').value = datos.domicilio || '';
                document.getElementById('edit_cli_email').value = datos.email || '';
                document.getElementById('edit_cli_notas').value = datos.notas || '';
                if (window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(modalCli).show();
                }
            });
        });
    }
})();
