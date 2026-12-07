/**
 * Calendario Interactivo 2027 (Vanilla JS + Modales Bootstrap 5 / Vuexy) — djbailarin.com
 * Consume /api/calendario sin exponer datos privados de clientes.
 */
(function () {
    'use strict';

    const raiz = document.getElementById('calendario-publico');
    if (!raiz) return;

    const apiUrl           = raiz.dataset.apiUrl;
    const whatsappNumero   = raiz.dataset.whatsapp || '51993384626';
    const mensajePlantilla = raiz.dataset.mensaje || 'Hola, vi en djbailarin.com que el {FECHA} está disponible y quisiera cotizar un evento.';
    let anioActual         = parseInt(raiz.dataset.anioDefecto || '2027', 10);
    let mesActual          = 1;

    const elTitulo    = document.getElementById('cal-titulo');
    const elGrid      = document.getElementById('cal-grid');
    const btnPrev     = document.getElementById('cal-prev');
    const btnNext     = document.getElementById('cal-next');
    const selectAnio  = document.getElementById('cal-anio');
    const selectMes   = document.getElementById('cal-mes');

    const modalEl     = document.getElementById('modal-fecha');
    const modalTitulo = document.getElementById('modal-titulo');
    const modalCuerpo = document.getElementById('modal-cuerpo');

    const MESES = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];

    let cacheDias = {};
    let margenHoras = 2;

    function formatearFechaMostrar(fechaIso) {
        const [y, m, d] = fechaIso.split('-');
        return `${d}/${m}/${y}`;
    }

    function construirUrlWhatsapp(fechaIso, detalleExtra) {
        const fechaLegible = formatearFechaMostrar(fechaIso);
        let texto = mensajePlantilla.replace('{FECHA}', fechaLegible);
        if (detalleExtra) {
            texto += ' ' + detalleExtra;
        }
        return `https://wa.me/${encodeURIComponent(whatsappNumero)}?text=${encodeURIComponent(texto)}`;
    }

    async function cargarMes() {
        elTitulo.textContent = `${MESES[mesActual - 1]} ${anioActual}`;
        if (selectAnio) selectAnio.value = String(anioActual);
        if (selectMes) selectMes.value = String(mesActual);
        elGrid.innerHTML = '<div class="text-center py-5 text-body-secondary" style="grid-column:1/-1;"><span class="spinner-border spinner-border-sm text-primary me-2"></span>Cargando disponibilidad...</div>';

        try {
            const resp = await fetch(`${apiUrl}?anio=${anioActual}&mes=${mesActual}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();
            if (!data.ok) throw new Error('Error al cargar calendario');
            cacheDias = data.dias || {};
            margenHoras = data.margen_horas || 2;
            renderizarMes();
        } catch (err) {
            elGrid.innerHTML = '<div class="text-center py-5 text-danger" style="grid-column:1/-1;">No se pudo cargar la disponibilidad. Intenta recargar la página.</div>';
        }
    }

    function renderizarMes() {
        elGrid.innerHTML = '';

        const primerDia = new Date(anioActual, mesActual - 1, 1);
        const offsetInicio = (primerDia.getDay() + 6) % 7;
        const totalDias = new Date(anioActual, mesActual, 0).getDate();

        for (let i = 0; i < offsetInicio; i++) {
            const vacio = document.createElement('div');
            vacio.className = 'cal-celda-vacia';
            elGrid.appendChild(vacio);
        }

        for (let dia = 1; dia <= totalDias; dia++) {
            const mm = String(mesActual).padStart(2, '0');
            const dd = String(dia).padStart(2, '0');
            const fechaIso = `${anioActual}-${mm}-${dd}`;
            const info = cacheDias[fechaIso] || { estado: 'disponible', bloques: [] };

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `cal-dia cal-dia--${info.estado}`;
            btn.dataset.fecha = fechaIso;

            let etiquetaCorta = 'Disponible';
            if (info.estado === 'pasado') {
                etiquetaCorta = 'Pasado';
            } else if (info.estado === 'bloqueado') {
                etiquetaCorta = 'No disponible';
            } else if (info.estado === 'reservado') {
                etiquetaCorta = 'Reservado';
            } else if (info.estado === 'parcial') {
                const n = (info.bloques || []).length;
                etiquetaCorta = n === 1 ? '1 turno ocupado' : `${n} turnos ocupados`;
            }

            if (info.estado === 'pasado') {
                btn.disabled = true;
                btn.style.cursor = 'default';
            }

            btn.innerHTML = `
                <span class="cal-dia__num">${dia}</span>
                <span class="cal-dia__etiqueta">${etiquetaCorta}</span>
            `;

            btn.addEventListener('click', () => abrirModalFecha(fechaIso, info));
            elGrid.appendChild(btn);
        }
    }

    function abrirModalFecha(fechaIso, info) {
        const fechaLegible = formatearFechaMostrar(fechaIso);
        modalTitulo.textContent = `Fecha: ${fechaLegible}`;

        if (info.estado === 'bloqueado') {
            modalCuerpo.innerHTML = `
                <div class="alert alert-secondary mb-3">
                    Esta fecha figura como <strong>No disponible / No laboral</strong>.
                </div>
                <p class="text-body-secondary mb-0">
                    Por favor elige otra fecha disponible en el calendario para cotizar tu evento.
                </p>
            `;
        } else if (info.estado === 'reservado') {
            modalCuerpo.innerHTML = `
                <div class="alert alert-danger mb-3">
                    Esta fecha ya se encuentra <strong>Reservada (día completo)</strong>.
                </div>
                <p class="text-body-secondary mb-0">
                    Te invitamos a consultar una fecha cercana disponible en nuestra agenda ${anioActual}.
                </p>
            `;
        } else if (info.estado === 'parcial') {
            const items = (info.bloques || []).map(b => {
                const extra = b.cruza_medianoche ? ' (+1 día)' : '';
                return `<li class="list-group-item d-flex justify-content-between align-items-center"><span>Turno ya separado</span><strong>${b.hora_inicio} — ${b.hora_fin}${extra}</strong></li>`;
            }).join('');

            const enlaceWa = construirUrlWhatsapp(
                fechaIso,
                'Vi que hay un horario ocupado ese día y quisiera consultar por otro turno disponible.'
            );

            modalCuerpo.innerHTML = `
                <div class="alert alert-warning mb-3">
                    <strong>Fecha parcialmente reservada.</strong> Podemos atender otro evento el mismo día si no cruza horarios y mantiene mínimo <strong>${margenHoras} horas</strong> libres para traslado y armado.
                </div>
                <ul class="list-group mb-3">${items}</ul>
                <a class="btn btn-whatsapp w-100" href="${enlaceWa}" target="_blank" rel="noopener noreferrer">
                    <i class="icon-base ti tabler-brand-whatsapp me-1"></i>Consultar otro horario por WhatsApp
                </a>
            `;
        } else {
            const enlaceWa = construirUrlWhatsapp(fechaIso, '');
            modalCuerpo.innerHTML = `
                <div class="alert alert-success mb-3">
                    <strong>¡Fecha disponible!</strong> Todo el día libre para tu evento.
                </div>
                <p class="text-body-secondary mb-3">
                    Escríbeme directo por WhatsApp para cotizar sonido, iluminación, repertorio y separar tu horario en Lima, Perú.
                </p>
                <div class="mb-3">
                    <label for="wa-horario-pref" class="form-label">Horario aproximado de tu evento (opcional)</label>
                    <input id="wa-horario-pref" class="form-control" type="text" placeholder="Ej: 8:00 pm a 2:00 am — Boda en Miraflores">
                </div>
                <a id="btn-wa-dinamico" class="btn btn-whatsapp w-100" href="${enlaceWa}" target="_blank" rel="noopener noreferrer">
                    <i class="icon-base ti tabler-brand-whatsapp me-1"></i>Cotizar ${fechaLegible} por WhatsApp
                </a>
            `;

            const inputPref = document.getElementById('wa-horario-pref');
            const btnWa = document.getElementById('btn-wa-dinamico');
            if (inputPref && btnWa) {
                inputPref.addEventListener('input', () => {
                    const detalle = inputPref.value.trim();
                    btnWa.href = construirUrlWhatsapp(
                        fechaIso,
                        detalle ? `(Horario/referencia: ${detalle})` : ''
                    );
                });
            }
        }

        if (modalEl && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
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
