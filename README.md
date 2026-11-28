# MotoGear – Tienda con base de datos (PHP + MySQL)

Monolito PHP 8 nativo + MariaDB (PDO) + JavaScript vanilla (ES Modules).

## Instalación en Hostinger

1. **Crear la base de datos**: hPanel → Bases de datos → Administración MySQL.
2. **Configurar**: copia `api/config.local.php.ejemplo` como `config.local.php` en el home del hosting (un nivel arriba de `public_html`) y rellena las constantes `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `CRON_TOKEN` y SMTP.
3. **Subir** todo el contenido de esta carpeta a `public_html` (respeta `api/`, `js/`, `backoffice/` e `img/`).
4. **Instalar**: entra a `https://tudominio.com/api/install.php`, crea el usuario administrador, crea las tablas y elimina `api/install.php` del servidor.
5. Entra a `https://tudominio.com/backoffice/` para gestionar la tienda.

## Arquitectura

- **Tienda pública**: SPA con History API (`/`, `/productos`, `/producto/:id`, `/carrito`, `/contacto`, `/sobre`).
- **API**: `api/api.php` (front controller) → `Core\Router` → `Controllers` → `Services` → `Repositories` (PDO).
- **Autoloader PSR-4**: namespace `App\` → `api/src/`.
- **Cron**: `cron/cron.php` (CLI + token).
- **Tests**: `php tests/run.php` (sin base de datos).

## Qué puedes hacer

- **Pedidos**: llegan a la base de datos con cliente, dirección, productos, talla y total; cambian de estado y el stock se devuelve al cancelar.
- **Productos**: crear, editar, ocultar, stock, tallas, destacados y subida de imagen (WebP en 3 tamaños).
- **Categorías, cupones, promociones, clientes, devoluciones, mensajes, usuarios y configuración**.

## Seguridad incluida

Precios y descuentos se calculan en el servidor · contraseñas con `password_hash` · sesión con cookie HttpOnly + token CSRF · RBAC y 2FA TOTP · consultas preparadas · límites por IP · campo trampa anti-bots · stock con bloqueo de transacción · auditoría · outbox de correo.

## Despliegue

- `tools/subir.ps1` sube por FTP lo que cambió.
- `tools/vigilar.ps1` vigila el repositorio y sube automáticamente.
- La base de datos se migra con `sql/migraciones/*.sql` desde phpMyAdmin.

## Recomendado

- Activa SSL (HTTPS) gratis en hPanel → Seguridad → SSL.
- Protege `/backoffice/` con contraseña de directorio (hPanel → Avanzado) como segunda barrera.
- Haz copias de la base de datos desde hPanel → Copias de seguridad.
