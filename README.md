# Minimarket El Ahorro

Sistema web de punto de venta, inventario y administración para un minimarket, con sitio público
informativo. Desarrollado en **PHP 8 (MVC sin framework)**, **MySQL 8** y **Tailwind CSS**.

## Funcionalidades

**Sitio público** (`/`, `/nosotros`, `/tienda`, `/galeria`, `/contacto`): catálogo, galería y datos del
negocio. Todo el contenido se edita desde el panel (módulo Configuración).

**Panel interno** (`/login`):

| Módulo | Descripción |
|---|---|
| Dashboard | Ventas del día/mes, ticket promedio, productos por reponer y últimas ventas |
| Punto de venta | Búsqueda por nombre o código de barras, carrito, boleta/factura, efectivo/tarjeta/Yape/Plin, vuelto |
| Ventas | Historial filtrable, detalle, comprobante PDF (ticket 80 mm) y anulación con motivo |
| Productos / Categorías | Catálogo con imagen, precios (IGV incluido), stock mínimo y baja lógica |
| Inventario | Kardex por producto; entradas, salidas y ajustes de stock |
| Clientes | Personas (DNI) y empresas (RUC) con validación de documento |
| Reportes | Por período, cajero, categoría y método de pago; exportación PDF y CSV |
| Usuarios | Alta, edición, roles y estado de las cuentas |
| Backups | Respaldo `.sql` manual o automático (diario/semanal/mensual) con retención |
| Archivos | Carga múltiple de imágenes y documentos (hasta 10 por envío, 5 MB c/u) con validación MIME, nombre interno aleatorio y registro en MySQL |
| Configuración | Datos del negocio, IGV, moneda, apariencia, web pública, comprobantes, notificaciones |
| Mi cuenta | Cambio de contraseña y de correo (con confirmación), avisos de seguridad |

### Roles

| Rol | Acceso |
|---|---|
| SuperAdministrador | Todo lo del Administrador + **Configuración** y gestión de cuentas Administrador. Cuenta única y fija |
| Administrador | Dashboard, POS, Ventas, Productos, Categorías, Inventario, Clientes, Reportes, Usuarios, Backups |
| Cajero | POS, Ventas propias, Clientes y consulta de Productos |
| Almacenero | Inventario (kardex y movimientos) y consulta de Productos |

El control de acceso se aplica en el servidor (`middleware/Auth.php`), no solo ocultando el menú.

## Requisitos

- PHP 8.1+ con extensiones `pdo_mysql`, `mbstring`, `gd`, `openssl`
- MySQL 8.x (o MariaDB equivalente) y Apache con `mod_rewrite` (Laragon o XAMPP)
- Composer (solo para PHPMailer) y Node.js (solo si se modifican estilos)

## Instalación

1. Copiar el proyecto a `www/MINIMARKET` (Laragon) o `htdocs/MINIMARKET` (XAMPP).
2. Instalar dependencias PHP: `composer install`
3. Crear el archivo de entorno y ajustar credenciales:
   ```bash
   cp .env.example .env
   ```
4. Crear la base de datos y cargar los datos iniciales:
   ```bash
   mysql -u root < database/schema.sql
   ```
5. Abrir `http://localhost/MINIMARKET/`. El panel está en `/login`.

Si la carpeta no se llama `MINIMARKET`, ajustar `RewriteBase` y las rutas `ErrorDocument` en `.htaccess`.

### Usuarios iniciales (cambiar las contraseñas al instalar)

| Rol | Usuario | Contraseña |
|---|---|---|
| SuperAdministrador | `superadmin` | `super123` |
| Administrador | `admin` | `admin123` |
| Cajero | `cajero` | `cajero123` |
| Almacenero | `almacen` | `almacen123` |

### Estilos (opcional)

El CSS ya está compilado en `assets/css/tailwind.css`. Para recompilar tras cambiar clases:

```bash
npm install
npm run css          # compilar
npm run css:watch    # modo desarrollo
```

## Estructura

```
├── api/            Endpoints JSON del punto de venta (buscar producto/cliente, registrar venta)
├── assets/         CSS compilado, JS y imágenes (marca, productos)
├── components/     Layout, menú lateral y piezas reutilizables
├── controllers/    Validaciones y reglas de negocio
├── database/       Conexion.php (PDO), schema.sql (estructura y datos iniciales)
├── errors/         Páginas 403, 404 y 405
├── lib/            FPDF, correo (PHPMailer), identidad visual y seguridad de cuenta
├── middleware/     Auth.php: sesión y rol
├── models/         Acceso a datos y transacciones
├── pages/          Pantallas (públicas e internas)
├── storage/        Backups y comprobantes generados (no accesibles por URL)
├── config.php      Rutas, helpers, sesión y variables de entorno
└── index.php       Página de inicio pública
```

## Base de datos

Doce tablas, InnoDB, `utf8mb4_unicode_ci`, definidas en `database/schema.sql`:

| Tabla | Propósito |
|---|---|
| `usuarios` | Cuentas, rol, hash bcrypt, versión de sesión y token de recuperación |
| `dispositivos_usuario` | Navegadores reconocidos (aviso de nuevo dispositivo) |
| `cambios_correo` | Cambio de correo pendiente de confirmación |
| `categorias`, `productos` | Catálogo; `precio_venta` incluye IGV |
| `clientes` | DNI/RUC únicos |
| `series_comprobante` | Correlativo por serie (B001, F001) |
| `ventas`, `detalle_venta` | Comprobante y sus líneas |
| `movimientos_inventario` | Kardex: cada variación de stock con usuario y motivo |
| `configuracion` | Pares clave/valor del negocio y la web pública |

Diseño: 3FN para el modelo transaccional; `ventas` conserva serie, correlativo e importes como
foto histórica del comprobante. Integridad con claves foráneas (`RESTRICT` en históricos,
`CASCADE` en datos de seguridad de cuenta), restricciones `UNIQUE` (usuario, email, documento,
código de barras, comprobante) y `CHECK` (stock, precios e importes no negativos, cantidades > 0).

## Seguridad

- Contraseñas con `password_hash()` (bcrypt); tokens de recuperación y de dispositivo guardados como hash SHA-256.
- Consultas con sentencias preparadas (PDO) y salida escapada con `e()` (`htmlspecialchars`).
- Token CSRF en formularios y endpoints que modifican datos.
- Cookie de sesión `HttpOnly`, `SameSite=Lax`, modo estricto; `session_regenerate_id` al iniciar sesión y
  `session_version` para cerrar sesiones tras cambios de contraseña.
- Autorización por rol en el servidor; precios siempre releídos de la base de datos.
- Ventas, anulaciones y movimientos de stock en transacciones; correlativo reservado con bloqueo de fila.
- `.htaccess`: solo `GET/POST/HEAD`, bloqueo de `.env`, `vendor/`, `database/`, `storage/` y archivos de configuración;
  cabeceras `X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`.
- Avisos por correo ante cambio de contraseña, cambio de correo y acceso desde un dispositivo nuevo.

**Antes de publicar en un servidor real:** definir contraseña para el usuario de MySQL (no usar `root` sin clave),
cambiar las contraseñas iniciales, no versionar `.env`, servir por HTTPS y desactivar `display_errors`.

## Reglas de negocio principales

- El precio de venta incluye IGV: `subtotal = total ÷ 1.18`, `IGV = total − subtotal`.
- La factura exige un cliente con RUC; en otro caso corresponde boleta.
- El stock nunca es negativo; toda variación genera un movimiento de kardex.
- Anular una venta devuelve las unidades al stock y conserva el comprobante como `ANULADA`.
- Productos, categorías, clientes y usuarios no se eliminan: se desactivan (baja lógica).
- Siempre debe existir al menos un administrador activo.
