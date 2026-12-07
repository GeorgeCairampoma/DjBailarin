<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Definición centralizada de rutas.
 * Cada ruta especifica método HTTP, patrón, [Controlador, acción] y middleware opcional ('auth').
 */
return [
    // ======================== MÓDULO PÚBLICO ========================
    ['GET', '/', [\InicioControlador::class, 'index'], null],
    ['GET', '/api/calendario', [\ApiCalendarioControlador::class, 'mes'], null],
    ['GET', '/api/calendario/dia', [\ApiCalendarioControlador::class, 'detalleDia'], null],

    // ======================== AUTENTICACIÓN =========================
    ['GET',  '/admin/login',  [\AuthControlador::class, 'mostrarLogin'], null],
    ['POST', '/admin/login',  [\AuthControlador::class, 'autenticar'], null],
    ['POST', '/admin/logout', [\AuthControlador::class, 'cerrarSesion'], 'auth'],

    // ======================== PANEL ADMIN ===========================
    ['GET',  '/admin',           [\DashboardControlador::class, 'index'], 'auth'],
    ['GET',  '/admin/dashboard', [\DashboardControlador::class, 'index'], 'auth'],

    // Gestión de calendario y bloqueos
    ['GET',  '/admin/calendario',                [\CalendarioControlador::class, 'index'], 'auth'],
    ['GET',  '/admin/api/calendario',            [\CalendarioControlador::class, 'datosMes'], 'auth'],
    ['POST', '/admin/calendario/bloquear',       [\CalendarioControlador::class, 'bloquear'], 'auth'],
    ['POST', '/admin/calendario/liberar',        [\CalendarioControlador::class, 'liberar'], 'auth'],

    // CRUD Contratos y gestión de PDFs
    ['GET',  '/admin/contratos',                     [\ContratoControlador::class, 'index'], 'auth'],
    ['GET',  '/admin/contratos/nuevo',               [\ContratoControlador::class, 'crear'], 'auth'],
    ['POST', '/admin/contratos/guardar',             [\ContratoControlador::class, 'guardar'], 'auth'],
    ['GET',  '/admin/contratos/{id}',                [\ContratoControlador::class, 'ver'], 'auth'],
    ['GET',  '/admin/contratos/{id}/editar',         [\ContratoControlador::class, 'editar'], 'auth'],
    ['POST', '/admin/contratos/{id}/actualizar',     [\ContratoControlador::class, 'actualizar'], 'auth'],
    ['POST', '/admin/contratos/{id}/estado',         [\ContratoControlador::class, 'cambiarEstado'], 'auth'],
    ['POST', '/admin/contratos/{id}/eliminar',       [\ContratoControlador::class, 'eliminar'], 'auth'],
    ['GET',  '/admin/contratos/{id}/pdf',            [\ContratoControlador::class, 'descargarPdf'], 'auth'],
    ['POST', '/admin/contratos/{id}/pdf/subir',      [\ContratoControlador::class, 'subirPdf'], 'auth'],
    ['POST', '/admin/contratos/{id}/pdf/eliminar',   [\ContratoControlador::class, 'eliminarPdf'], 'auth'],
    ['GET',  '/admin/contratos/{id}/imprimir',       [\ContratoControlador::class, 'imprimir'], 'auth'],
    ['GET',  '/admin/api/contratos/verificar-horario', [\ContratoControlador::class, 'verificarHorario'], 'auth'],

    // Clientes
    ['GET',  '/admin/clientes',                 [\ClienteControlador::class, 'index'], 'auth'],
    ['POST', '/admin/clientes/guardar',         [\ClienteControlador::class, 'guardar'], 'auth'],
    ['POST', '/admin/clientes/{id}/actualizar', [\ClienteControlador::class, 'actualizar'], 'auth'],
    ['POST', '/admin/clientes/{id}/eliminar',   [\ClienteControlador::class, 'eliminar'], 'auth'],

    // Configuración del sitio (WhatsApp, plantilla, año calendario, cambio de contraseña)
    ['GET',  '/admin/configuracion',          [\ConfiguracionControlador::class, 'index'], 'auth'],
    ['POST', '/admin/configuracion/guardar',  [\ConfiguracionControlador::class, 'guardar'], 'auth'],
    ['POST', '/admin/configuracion/password', [\ConfiguracionControlador::class, 'actualizarAcceso'], 'auth'],
];
