# DJ Bailarín (`djbailarin.com`) — Web Pública y Gestor de Contratos

Plataforma web en **PHP 8.x (MVC puro + PDO)**, **MariaDB** y **Vanilla JS a medida** para gestionar la agenda 2027, múltiples eventos por día con regla de **mínimo 2 horas de separación para traslado y armado**, clientes y contratos en **Soles (`S/` — Lima, Perú)**.

## Estructura MVC del Proyecto

- `index.php` y `.htaccess`: Front Controller y protección de carpetas privadas para `public_html` (Hostinger LiteSpeed/Apache).
- `config/`: Configuración general (`app.php`, `database.php`, `rutas.php`).
- `nucleo/`: Mini-framework propio (`BaseDatos`, `Router`, `ControladorBase`, `Auth`, `Csrf`, `Env`, `Validador`, `Helpers`).
- `modelo/`: Modelos PDO (`Usuario`, `Cliente`, `Contrato`, `FechaBloqueada`, `Configuracion`, `IntentoLogin`).
- `controlador/`: Controladores públicos (`InicioControlador`, `ApiCalendarioControlador`) y del panel privado (`controlador/admin/*`).
- `vista/`: Vistas PHP organizadas en `layouts/`, `componentes/`, `publico/`, `admin/` y `errores/`.
- `assets/`: Recursos visuales reciclables (`css/tokens.css`, `css/componentes.css`, `css/publico.css`, `css/admin.css`, `css/imprimir.css`, `images/djgeorge.png`).
- `scripts/`: JavaScript Vanilla a medida (`calendario-publico.js`, `calendario-admin.js`, `admin.js`).
- `servicios/`: Carga/descarga segura de contratos PDF (`ArchivoContratoServicio.php`).
- `database/`: `schema.sql` (MariaDB) y `crear_admin.php` (creación de usuario administrador por CLI).
- `storage/`: Contratos PDF privados y logs (bloqueado al acceso web por `storage/.htaccess`).

## Instalación Local (XAMPP / PHP 8.x)

1. Crea una base de datos MariaDB/MySQL (ej. `djbailarin_db`) e importa `database/schema.sql`.
2. Copia `.env.example` a `.env` y completa tus credenciales (`DB_NAME`, `DB_USER`, `DB_PASS`).
3. Crea tu usuario administrador desde la terminal:
   ```bash
   php database/crear_admin.php
   ```
4. Levanta el servidor local:
   ```bash
   php -S localhost:8000 server.php
   ```
5. Abre:
   - Web pública: `http://localhost:8000`
   - Panel admin: `http://localhost:8000/admin/login`

## Despliegue en Hostinger (Plan Premium / `public_html`)

1. Crea la base de datos MariaDB en hPanel e importa `database/schema.sql` desde phpMyAdmin.
2. Despliega el repositorio en `public_html` mediante Git/SSH.
3. Crea el archivo `.env` en `public_html/.env` con:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://djbailarin.com`
   - `SESSION_SECURE=true`
   - Credenciales reales `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` de Hostinger.
4. En `.htaccess`, descomenta las líneas de redirección HTTPS si deseas forzar `https://`.
5. Conéctate por SSH y crea tu usuario administrador:
   ```bash
   php database/crear_admin.php
   ```
6. Ingresa a `https://djbailarin.com/admin/configuracion` y actualiza tu número real de WhatsApp (formato `519XXXXXXXX`).
