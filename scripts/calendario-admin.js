/**
 * Calendario de Gestión Administrativa (Vanilla JS + Bootstrap 5 / Vuexy)
 */
(function () {
    'use strict';

    const raiz = document.getElementById('calendario-admin');
    if (!raiz) return;

    const apiDatos     = raiz.dataset.apiDatos;
    const urlBloquear  = raiz.dataset.urlBloquear;
    const urlLiberar   = raiz.dataset.urlLiberar;
    const urlNuevo     = raiz.dataset.urlNuevo;
    const urlVerBase   = raiz.dataset.urlVerBase;
    const csrfToken    = raiz.dataset.csrf;
    let anioActual     = parseInt(raiz.dataset.anioDefecto || '2027', 10);
    let mesActual      = 1;

    const elTitulo    = document.getElementById('admin-cal-titulo');
    const elGrid      = document.getElementById('admin-cal-grid');
    const btnPrev     = document.getElementById('admin-cal-prev');
    const btnNext     = document.getElementById('admin-cal-next');
    const selectAnio  = document.getElementById('admin-cal-anio');
    const selectMes   = document.getElementById('admin-cal-mes');

    const modalEl     = document.getElementById('modal-admin-dia');
    const modalTitulo = document.getElementById('modal-admin-titulo');
    const modalCuerpo = document.getElementById('modal-admin-cuerpo');

    const MESES = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];

    let datosBloqueadas = {};
    let datosEventos = {};

    function formatoLegible(fechaIso) {
        const [y, m, d] = fechaIso.split('-');
        return `${d}/${m}/${y}`;
    }

    function escaparHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function cargarMes() {
        elTitulo.textContent = `${MESES[mesActual - 1]} ${anioActual}`;
        if (selectAnio) selectAnio.value = String(anioActual);
        if (selectMes) selectMes.value = String(mesActual);
        elGrid.innerHTML = '<div class="text-center py-5 text-body-secondary" style="grid-column:1/-1;"><span class="spinner-border spinner-border-sm text-primary me-2"></span>Cargando agenda...</div>';

        try {
            const resp = await fetch(`${apiDatos}?anio=${anioActual}&mes=${mesActual}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();
            if (!data.ok) throw new Error(data.error || 'Error');
            datosBloqueadas = data.bloqueadas || {};
            datosEventos = data.eventos || {};
            renderizar();
        } catch (e) {
            elGrid.innerHTML = '<div class="text-center py-5 text-danger" style="grid-column:1/-1;">No se pudo cargar el calendario administrativo.</div>';
        }
    }

    function renderizar() {
        elGrid.innerHTML = '';
        const primerDia = new Date(anioActual, mesActual - 1, 1);
        const offset = (primerDia.getDay() + 6) % 7;
        const totalDias = new Date(anioActual, mesActual, 0).getDate();

        for (let i = 0; i < offset; i++) {
            const v = document.createElement('div');
            v.className = 'cal-celda-vacia';
            elGrid.appendChild(v);
        }

        const ahora = new Date();
        const hoyIso = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, '0')}-${String(ahora.getDate()).padStart(2, '0')}`;

        for (let dia = 1; dia <= totalDias; dia++) {
            const fechaIso = `${anioActual}-${String(mesActual).padStart(2, '0')}-${String(dia).padStart(2, '0')}`;
            const bloqueo = datosBloqueadas[fechaIso] || null;
            const eventos = datosEventos[fechaIso] || [];
            const esPasado = fechaIso < hoyIso;

            let estado = esPasado ? 'pasado' : 'disponible';
            let etiqueta = esPasado ? 'Pasado' : 'Disponible';

            if (bloqueo) {
                estado = 'bloqueado';
                etiqueta = bloqueo.motivo || 'Bloqueado';
            } else if (eventos.length > 0) {
                const todosFinalizados = eventos.every(ev => {
                    if (ev.estado === 'finalizado') return true;
                    const finDate = ev.fin_dt ? new Date(String(ev.fin_dt).replace(' ', 'T')) : null;
                    return finDate !== null && finDate < ahora;
                });

                if (todosFinalizados) {
                    estado = 'finalizado';
                    etiqueta = eventos.length > 1 ? `${eventos.length} finalizados` : 'Finalizado';
                } else {
                    const esDiaCompleto = eventos.some(ev => Number(ev.dia_completo) === 1);
                    estado = esDiaCompleto ? 'reservado' : 'parcial';
                    etiqueta = esDiaCompleto
                        ? 'Reservado (Día)'
                        : `${eventos.length} evento${eventos.length > 1 ? 's' : ''}`;
                }
            }

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `cal-dia cal-dia--${estado}`;
            btn.innerHTML = `
                <span class="cal-dia__num">${dia}</span>
                <span class="cal-dia__etiqueta">${escaparHtml(etiqueta)}</span>
            `;
            btn.addEventListener('click', () => abrirGestionDia(fechaIso, bloqueo, eventos));
            elGrid.appendChild(btn);
        }
    }

    function abrirGestionDia(fechaIso, bloqueo, eventos) {
        modalTitulo.textContent = `Gestionar ${formatoLegible(fechaIso)}`;

        let htmlEventos = '';
        if (eventos.length > 0) {
            const lista = eventos.map(ev => `
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong>${escaparHtml(ev.codigo_contrato)}</strong> · ${escaparHtml(ev.cliente_nombre)}<br>
                        <small class="text-body-secondary">
                            ${escaparHtml(String(ev.hora_inicio).slice(0, 5))}–${escaparHtml(String(ev.hora_fin).slice(0, 5))} · ${escaparHtml(ev.tipo_evento)} (${escaparHtml(ev.lugar_nombre)})
                        </small>
                    </div>
                    <a class="btn btn-sm btn-outline-secondary" href="${urlVerBase}/${ev.id}">Ver</a>
                </li>
            `).join('');
            htmlEventos = `<h6 class="fw-semibold mb-2">Eventos reservados (${eventos.length})</h6><ul class="list-group mb-3">${lista}</ul>`;
        } else {
            htmlEventos = '<p class="text-body-secondary mb-3">No hay contratos activos en esta fecha.</p>';
        }

        let htmlBloqueo = '';
        if (bloqueo) {
            htmlBloqueo = `
                <div class="alert alert-secondary mb-3">
                    <strong>Fecha bloqueada:</strong> ${escaparHtml(bloqueo.motivo)}
                    ${bloqueo.notas ? `<br><small>${escaparHtml(bloqueo.notas)}</small>` : ''}
                </div>
                <button type="button" id="btn-liberar-fecha" class="btn btn-outline-secondary w-100">
                    Liberar fecha (marcar Disponible)
                </button>
            `;
        } else if (eventos.length === 0) {
            htmlBloqueo = `
                <hr class="my-3">
                <h6 class="fw-semibold mb-2">Bloquear fecha (No trabajo / Descanso)</h6>
                <div class="mb-2">
                    <label for="input-motivo-bloqueo" class="form-label">Motivo</label>
                    <input id="input-motivo-bloqueo" class="form-control" type="text" value="No disponible" maxlength="150">
                </div>
                <div class="mb-3">
                    <label for="input-notas-bloqueo" class="form-label">Notas internas (opcional)</label>
                    <input id="input-notas-bloqueo" class="form-control" type="text" placeholder="Ej: Viaje, mantenimiento de equipos...">
                </div>
                <button type="button" id="btn-bloquear-fecha" class="btn btn-label-danger w-100">
                    Bloquear fecha
                </button>
            `;
        }

        const btnNuevoContrato = !bloqueo
            ? `<a class="btn btn-primary w-100 mb-2" href="${urlNuevo}?fecha=${encodeURIComponent(fechaIso)}"><i class="icon-base ti tabler-plus me-1"></i>Nuevo contrato en esta fecha</a>`
            : '';

        modalCuerpo.innerHTML = `${htmlEventos}${btnNuevoContrato}${htmlBloqueo}<div id="modal-admin-feedback" class="mt-3"></div>`;

        if (modalEl && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        const btnBloquear = document.getElementById('btn-bloquear-fecha');
        if (btnBloquear) {
            btnBloquear.addEventListener('click', () => enviarAccion(urlBloquear, {
                fecha: fechaIso,
                motivo: document.getElementById('input-motivo-bloqueo').value,
                notas: document.getElementById('input-notas-bloqueo').value
            }));
        }

        const btnLiberar = document.getElementById('btn-liberar-fecha');
        if (btnLiberar) {
            btnLiberar.addEventListener('click', () => enviarAccion(urlLiberar, { fecha: fechaIso }));
        }
    }

    async function enviarAccion(endpoint, campos) {
        const feedback = document.getElementById('modal-admin-feedback');
        const formData = new FormData();
        formData.append('_csrf', csrfToken);
        Object.entries(campos).forEach(([k, v]) => formData.append(k, v));

        try {
            const resp = await fetch(endpoint, { method: 'POST', body: formData });
            const data = await resp.json();
            if (!data.ok) {
                feedback.innerHTML = `<div class="alert alert-danger mb-0">${escaparHtml(data.error)}</div>`;
                return;
            }
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            cargarMes();
        } catch (e) {
            feedback.innerHTML = '<div class="alert alert-danger mb-0">Error de conexión con el servidor.</div>';
        }
    }

    btnPrev.addEventListener('click', () => {
        mesActual--;
        if (mesActual < 1) { mesActual = 12; anioActual--; }
        cargarMes();
    });

    btnNext.addEventListener('click', () => {
        mesActual++;
        if (mesActual > 12) { mesActual = 1; anioActual++; }
        cargarMes();
    });

    selectAnio?.addEventListener('change', () => {
        anioActual = parseInt(selectAnio.value, 10);
        cargarMes();
    });

    selectMes?.addEventListener('change', () => {
        mesActual = parseInt(selectMes.value, 10);
        cargarMes();
    });

    cargarMes();
})();
