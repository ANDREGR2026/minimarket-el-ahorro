-- =====================================================================
-- Minimarket El Ahorro - Creacion de la base de datos
-- Motor: MySQL 8.x / InnoDB / utf8mb4_unicode_ci
-- Script unico: crea la estructura y carga los datos iniciales
--
-- Credenciales iniciales (cambiarlas al instalar):
--   superadmin / super123   (SuperAdministrador)
--   admin      / admin123   (Administrador)
--   cajero     / cajero123  (Cajero)
--   almacen    / almacen123 (Almacenero)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS minimarket
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE minimarket;

-- ---------------------------------------------------------------------
-- 1. usuarios : personal que opera el sistema
--    session_version invalida las sesiones abiertas al cambiar la clave
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario         INT AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(100) NOT NULL,
    usuario            VARCHAR(50)  NOT NULL,
    password           VARCHAR(255) NOT NULL,                 -- hash bcrypt
    email              VARCHAR(100) NULL,
    rol                ENUM('SuperAdministrador','Administrador','Cajero','Almacenero') NOT NULL DEFAULT 'Cajero',
    estado             TINYINT(1)   NOT NULL DEFAULT 1,
    session_version    INT          NOT NULL DEFAULT 0,
    reset_token_hash   VARCHAR(255) NULL,
    reset_token_expira DATETIME     NULL,
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_usuario UNIQUE (usuario),
    CONSTRAINT uq_usuarios_email   UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. dispositivos_usuario : navegadores reconocidos por usuario
-- ---------------------------------------------------------------------
CREATE TABLE dispositivos_usuario (
    id_usuario     INT      NOT NULL,
    token_hash     CHAR(64) NOT NULL,
    navegador_hash CHAR(64) NOT NULL,
    creado         DATETIME NOT NULL,
    ultimo_acceso  DATETIME NOT NULL,
    PRIMARY KEY (id_usuario, token_hash),
    CONSTRAINT fk_dispositivos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. cambios_correo : cambio de correo pendiente de confirmacion
-- ---------------------------------------------------------------------
CREATE TABLE cambios_correo (
    id_usuario     INT          NOT NULL PRIMARY KEY,
    email_anterior VARCHAR(100) NULL,
    email_nuevo    VARCHAR(100) NOT NULL,
    token_hash     CHAR(64)     NOT NULL,
    expira         DATETIME     NOT NULL,
    CONSTRAINT uq_cambios_correo_token UNIQUE (token_hash),
    CONSTRAINT fk_cambios_correo_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. categorias : clasificacion de los productos
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  VARCHAR(255) NULL,
    estado       TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. productos : catalogo (precio_venta incluye IGV)
-- ---------------------------------------------------------------------
CREATE TABLE productos (
    id_producto   INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(50)   NOT NULL,
    nombre        VARCHAR(150)  NOT NULL,
    descripcion   VARCHAR(255)  NULL,
    id_categoria  INT           NOT NULL,
    precio_compra DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    precio_venta  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock         INT           NOT NULL DEFAULT 0,
    stock_minimo  INT           NOT NULL DEFAULT 5,
    unidad_medida VARCHAR(20)   NOT NULL DEFAULT 'UNIDAD',
    imagen        VARCHAR(255)  NULL,
    estado        TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP     NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_productos_codigo UNIQUE (codigo_barras),
    CONSTRAINT chk_productos_valores
        CHECK (precio_compra >= 0 AND precio_venta >= 0 AND stock >= 0 AND stock_minimo >= 0),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_productos_nombre (nombre),
    INDEX idx_productos_categoria (id_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. clientes : personas naturales (DNI) y empresas (RUC)
-- ---------------------------------------------------------------------
CREATE TABLE clientes (
    id_cliente       INT AUTO_INCREMENT PRIMARY KEY,
    tipo_documento   ENUM('DNI','RUC') NOT NULL DEFAULT 'DNI',
    numero_documento VARCHAR(11)  NOT NULL,
    nombres          VARCHAR(100) NULL,
    apellidos        VARCHAR(100) NULL,
    razon_social     VARCHAR(150) NULL,
    telefono         VARCHAR(20)  NULL,
    email            VARCHAR(100) NULL,
    direccion        VARCHAR(200) NULL,
    estado           TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_clientes_documento UNIQUE (numero_documento),
    INDEX idx_clientes_nombres (apellidos, nombres)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. series_comprobante : correlativo de boletas y facturas
-- ---------------------------------------------------------------------
CREATE TABLE series_comprobante (
    id_serie           INT AUTO_INCREMENT PRIMARY KEY,
    tipo_comprobante   ENUM('BOLETA','FACTURA') NOT NULL,
    serie              VARCHAR(4) NOT NULL,
    ultimo_correlativo INT        NOT NULL DEFAULT 0,
    estado             TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_series UNIQUE (tipo_comprobante, serie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. ventas : cabecera del comprobante
--    serie/correlativo/importes se guardan como foto historica
-- ---------------------------------------------------------------------
CREATE TABLE ventas (
    id_venta         INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario       INT           NOT NULL,
    id_cliente       INT           NULL,
    tipo_comprobante ENUM('BOLETA','FACTURA') NOT NULL DEFAULT 'BOLETA',
    serie            VARCHAR(4)    NOT NULL,
    correlativo      INT           NOT NULL,
    fecha            DATETIME      NOT NULL,
    subtotal         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    igv              DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    monto_pagado     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    vuelto           DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    metodo_pago      ENUM('EFECTIVO','TARJETA','YAPE','PLIN') NOT NULL DEFAULT 'EFECTIVO',
    estado           ENUM('EMITIDA','ANULADA') NOT NULL DEFAULT 'EMITIDA',
    motivo_anulacion VARCHAR(255)  NULL,
    fecha_anulacion  DATETIME      NULL,
    CONSTRAINT uq_ventas_comprobante UNIQUE (tipo_comprobante, serie, correlativo),
    CONSTRAINT chk_ventas_importes
        CHECK (subtotal >= 0 AND igv >= 0 AND total >= 0 AND monto_pagado >= 0 AND vuelto >= 0),
    CONSTRAINT fk_ventas_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ventas_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes (id_cliente)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_ventas_fecha (fecha),
    INDEX idx_ventas_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. detalle_venta : lineas del comprobante
-- ---------------------------------------------------------------------
CREATE TABLE detalle_venta (
    id_detalle      INT AUTO_INCREMENT PRIMARY KEY,
    id_venta        INT           NOT NULL,
    id_producto     INT           NOT NULL,
    cantidad        INT           NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    CONSTRAINT chk_detalle_valores
        CHECK (cantidad > 0 AND precio_unitario >= 0 AND subtotal >= 0),
    CONSTRAINT fk_detalle_venta
        FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_detalle_venta (id_venta),
    INDEX idx_detalle_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. movimientos_inventario : kardex de cada producto
-- ---------------------------------------------------------------------
CREATE TABLE movimientos_inventario (
    id_movimiento  INT AUTO_INCREMENT PRIMARY KEY,
    id_producto    INT          NOT NULL,
    tipo           ENUM('ENTRADA','SALIDA','AJUSTE') NOT NULL,
    cantidad       INT          NOT NULL,
    stock_anterior INT          NOT NULL,
    stock_nuevo    INT          NOT NULL,
    motivo         VARCHAR(255) NULL,
    id_venta       INT          NULL,
    id_usuario     INT          NOT NULL,
    fecha          DATETIME     NOT NULL,
    CONSTRAINT chk_movimientos_valores
        CHECK (cantidad > 0 AND stock_anterior >= 0 AND stock_nuevo >= 0),
    CONSTRAINT fk_movimientos_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_venta
        FOREIGN KEY (id_venta) REFERENCES ventas (id_venta)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_movimientos_producto (id_producto, fecha),
    INDEX idx_movimientos_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. configuracion : parametros del negocio y de la web publica
-- ---------------------------------------------------------------------
CREATE TABLE configuracion (
    clave       VARCHAR(50)  PRIMARY KEY,
    valor       VARCHAR(255) NOT NULL,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. archivos : imagenes y documentos subidos desde el modulo Archivos
--     El archivo fisico se guarda en storage/archivos/ con un nombre
--     aleatorio (nombre_servidor); aqui solo se registran sus metadatos.
-- ---------------------------------------------------------------------
CREATE TABLE archivos (
    id_archivo      INT AUTO_INCREMENT PRIMARY KEY,
    nombre_original VARCHAR(255) NOT NULL,                 -- como lo llamaba el usuario
    nombre_servidor VARCHAR(100) NOT NULL,                 -- nombre interno unico
    tipo_mime       VARCHAR(100) NOT NULL,                 -- MIME real (finfo)
    extension       VARCHAR(10)  NOT NULL,
    ruta_archivo    VARCHAR(255) NOT NULL,                 -- relativa a storage/archivos/
    tamanio         INT UNSIGNED NOT NULL,                 -- en bytes
    id_usuario      INT          NOT NULL,
    fecha_registro  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_archivos_nombre_servidor UNIQUE (nombre_servidor),
    CONSTRAINT chk_archivos_tamanio CHECK (tamanio > 0),
    CONSTRAINT fk_archivos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_archivos_fecha (fecha_registro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Datos iniciales
-- =====================================================================

-- Configuracion del negocio y de la web publica
INSERT INTO configuracion (clave, valor, descripcion) VALUES
('backup_conservar', '10', 'Cantidad de backups a conservar antes de borrar el mas antiguo'),
('backup_frecuencia', 'Desactivado', 'Frecuencia del backup automatico: Desactivado, Diario, Semanal o Mensual'),
('boton_catalogo', 'Ver productos', NULL),
('boton_contacto', 'Cómo llegar', NULL),
('color_oscuro', '#0f172b', NULL),
('color_principal', '#257aeb', NULL),
('comprobante_logo', '1', NULL),
('comprobante_mensaje', '¡Gracias por su compra!', NULL),
('descripcion_pie', 'Productos de uso diario, precios claros y una atención cercana para resolver tus compras del día.', NULL),
('destacados_titulo', 'Productos disponibles', NULL),
('dias_anulacion', '0', 'Dias desde la emision en que se permite anular una venta. 0 = sin limite'),
('direccion', 'Av. Los Próceres 458, Lima', 'Direccion fiscal'),
('email_contacto', 'contacto@elahorro.com', NULL),
('facebook', '', NULL),
('galeria_descripcion', 'Un recorrido por las zonas que hacen más fácil tu compra diaria.', NULL),
('galeria_descripcion_1', 'Una entrada clara para ubicarte y resolver tu compra sin demoras.', NULL),
('galeria_descripcion_2', 'Abarrotes y esenciales organizados para encontrarlos con facilidad.', NULL),
('galeria_descripcion_3', 'Opciones para completar lo que necesitas llevar a casa.', NULL),
('galeria_descripcion_4', '', NULL),
('galeria_descripcion_5', '', NULL),
('galeria_descripcion_6', '', NULL),
('galeria_orden_1', '1', NULL),
('galeria_orden_2', '2', NULL),
('galeria_orden_3', '3', NULL),
('galeria_orden_4', '4', NULL),
('galeria_orden_5', '5', NULL),
('galeria_orden_6', '6', NULL),
('galeria_titulo', 'Conoce nuestro espacio.', NULL),
('galeria_titulo_1', 'Ingreso y atención', NULL),
('galeria_titulo_2', 'Productos del día', NULL),
('galeria_titulo_3', 'Hogar y bebidas', NULL),
('galeria_titulo_4', '', NULL),
('galeria_titulo_5', '', NULL),
('galeria_titulo_6', '', NULL),
('galeria_visible_1', '1', NULL),
('galeria_visible_2', '1', NULL),
('galeria_visible_3', '1', NULL),
('galeria_visible_4', '0', NULL),
('galeria_visible_5', '0', NULL),
('galeria_visible_6', '0', NULL),
('hero_descripcion', 'Encuentra productos de uso diario, precios visibles y una atención que te ayuda a salir rápido.', NULL),
('hero_etiqueta', 'MINIMARKET', NULL),
('hero_titulo', 'Tu compra diaria, bien resuelta.', NULL),
('horario', 'Todos los días · 8:00 a. m. a 10:00 p. m.', NULL),
('igv', '18', 'Porcentaje de IGV vigente'),
('inicio_categorias', '1', NULL),
('inicio_destacados', '1', NULL),
('inicio_visitanos', '1', NULL),
('instagram', '', NULL),
('mapa_consulta', '', NULL),
('mapa_enlace', '', NULL),
('moneda', 'S/', 'Simbolo de la moneda'),
('nombre_comercial', 'EL AHORRO', 'Nombre comercial mostrado en el sistema'),
('nosotros_compromiso', 'Escuchar a nuestros clientes y mejorar cada día para seguir siendo una tienda en la que puedes confiar.', NULL),
('nosotros_descripcion', 'Cuidamos la variedad, la frescura y el precio para que cada visita sea útil, rápida y agradable.', NULL),
('nosotros_historia', 'Empezamos con una idea clara: tener cerca una tienda donde encontrar lo necesario sin complicaciones.', NULL),
('nosotros_mision', 'Ofrecer productos frescos, variedad y precios competitivos con una atención ágil y amable.', NULL),
('nosotros_pie', 'Un lugar cercano para resolver las compras del hogar.', NULL),
('nosotros_presentacion', 'Una tienda práctica, con productos necesarios y atención de confianza.', NULL),
('nosotros_titulo', 'Un negocio local, hecho para su comunidad.', NULL),
('pie_contacto', '1', NULL),
('pie_inicio', '1', NULL),
('pie_nosotros', '1', NULL),
('pie_tienda', '1', NULL),
('productos_destacados', '', NULL),
('razon_social', 'MINIMARKET EL AHORRO S.A.C.', 'Nombre legal del negocio'),
('ruc', '20558877991', 'RUC del negocio'),
('sitio_titulo', 'Tu minimarket de confianza', NULL),
('stock_minimo_def', '5', 'Valor inicial de stock minimo al crear un producto nuevo'),
('telefono', '987654321', 'Telefono de contacto'),
('tiktok', '', NULL),
('ventas_limite', '200', 'Maximo de ventas mostradas en el historial por consulta'),
('visitanos_descripcion', 'Si necesitas confirmar la disponibilidad de un producto, llámanos antes de venir.', NULL),
('visitanos_titulo', 'Todo lo esencial, a pocos pasos.', NULL),
('whatsapp', '', NULL);

-- Usuarios
INSERT INTO usuarios (nombre, usuario, password, email, rol, estado) VALUES
('Super Administrador',  'superadmin', '$2y$10$GrD8fi73ASx43v7d0yiawu08SUw6s/CPc65bGXjEU93iBv5NW2ft2', 'superadmin@elahorro.pe', 'SuperAdministrador', 1),
('Andre Gutierrez Rojas', 'admin',  '$2y$10$/2UWllHyHOyQ8VlTBSZqIuGPnRYaX3T2y7yyfU7yD2dxqPcuKVTb2', 'admin@elahorro.pe', 'Administrador', 1),
('Lucía Ramos Peralta',   'cajero', '$2y$10$RM8/FmBegI8rJg9KidMa2ewcm6FiwrvUWGwpEtKk9idMnx0j80bPu', 'cajero@elahorro.pe', 'Cajero', 1),
('Marco Solís Vega',      'almacen', '$2y$10$TX6jHugKh07pK0Vg2kGoWeYTCTYVgLtHNANumlcVXZdiSeUMkdcyK', 'almacen@elahorro.pe', 'Almacenero', 1);

-- Series de comprobante
INSERT INTO series_comprobante (tipo_comprobante, serie, ultimo_correlativo, estado) VALUES
('BOLETA', 'B001', 0, 1),
('FACTURA', 'F001', 0, 1);

-- Categorias
INSERT INTO categorias (nombre, descripcion, estado) VALUES
('Abarrotes', 'Arroz, azúcar, aceite, fideos y menestras', '1'),
('Bebidas', 'Gaseosas, aguas, jugos y energizantes', '1'),
('Lácteos', 'Leche, yogurt, queso y mantequilla', '1'),
('Snacks', 'Galletas, papas fritas y golosinas', '1'),
('Limpieza', 'Detergentes, lejía y útiles de limpieza', '1'),
('Cuidado Personal', 'Jabón, shampoo, pasta dental y papel', '1'),
('Panadería', 'Pan, pasteles y productos de panadería', '1'),
('Embutidos', 'Jamón, hot dog, chorizo y similares', '1');

-- Productos (precio_venta incluye IGV)
INSERT INTO productos (codigo_barras, nombre, descripcion, id_categoria, precio_compra, precio_venta, stock, stock_minimo, unidad_medida, imagen, estado) VALUES
('7750001000018', 'Arroz Costeño Extra 5 kg', 'Arroz superior embolsado', '1', '18.50', '23.90', '40', '8', 'BOLSA', 'producto-001-estudio-v1.webp', '1'),
('7750001000025', 'Azúcar Rubia Cartavio 1 kg', 'Azucar rubia domestica', '1', '3.20', '4.50', '60', '10', 'BOLSA', 'producto-002-estudio-v1.webp', '1'),
('7750001000032', 'Aceite Primor 1 L', 'Aceite vegetal de soya', '1', '7.80', '9.90', '35', '8', 'BOTELLA', 'producto-003-estudio-v1.webp', '1'),
('7750001000049', 'Fideos Don Vittorio Spaghetti 500 g', 'Fideos de trigo', '1', '2.60', '3.80', '50', '10', 'BOLSA', 'producto-004-estudio-v1.webp', '1'),
('7750001000056', 'Lentejas Costeño 500 g', 'Menestra seleccionada', '1', '4.10', '5.60', '25', '6', 'BOLSA', 'producto-005-estudio-v1.webp', '1'),
('7750001000063', 'Atún Florida Filete 170 g', 'Conserva de atún en aceite', '1', '4.90', '6.50', '45', '10', 'LATA', 'producto-006-estudio-v1.webp', '1'),
('7750001000070', 'Sal Marina Emsal 1 kg', 'Sal yodada', '1', '1.30', '2.20', '30', '8', 'BOLSA', 'producto-007-estudio-v1.webp', '1'),
('7751002000015', 'Inca Kola 1.5 L', 'Gaseosa sabor original', '2', '4.80', '6.90', '48', '12', 'BOTELLA', 'producto-008-estudio-v1.webp', '1'),
('7751002000022', 'Coca Cola 1.5 L', 'Gaseosa cola', '2', '5.00', '7.20', '42', '12', 'BOTELLA', 'producto-009-estudio-v1.webp', '1'),
('7751002000039', 'Agua San Luis 625 ml', 'Agua mineral sin gas', '2', '1.10', '1.80', '80', '20', 'BOTELLA', 'producto-010-estudio-v1.webp', '1'),
('7751002000046', 'Frugos Del Valle Durazno 1 L', 'Nectar de fruta', '2', '3.90', '5.50', '30', '8', 'CAJA', 'producto-011-estudio-v1.webp', '1'),
('7751002000053', 'Red Bull 250 ml', 'Bebida energizante', '2', '6.50', '9.00', '24', '6', 'LATA', 'producto-012-estudio-v1.webp', '1'),
('7751002000060', 'Cerveza Pilsen Callao 650 ml', 'Cerveza rubia', '2', '5.20', '7.50', '36', '12', 'BOTELLA', 'producto-013-estudio-v1.webp', '1'),
('7752003000012', 'Leche Gloria Evaporada 400 g', 'Leche evaporada entera', '3', '3.40', '4.60', '55', '12', 'LATA', 'producto-014-estudio-v1.webp', '1'),
('7752003000029', 'Yogurt Laive Fresa 1 L', 'Yogurt bebible', '3', '5.60', '7.90', '28', '8', 'BOTELLA', 'producto-015-estudio-v1.webp', '1'),
('7752003000036', 'Queso Fresco Bonle 500 g', 'Queso fresco pasteurizado', '3', '9.80', '13.50', '15', '5', 'UNIDAD', 'producto-016-estudio-v1.webp', '1'),
('7752003000043', 'Mantequilla Laive 200 g', 'Mantequilla con sal', '3', '6.20', '8.40', '18', '5', 'UNIDAD', 'producto-017-estudio-v1.webp', '1'),
('7752003000050', 'Huevos Pardos x 15 unidades', 'Huevos de gallina', '3', '9.00', '12.00', '20', '6', 'PAQUETE', 'producto-018-estudio-v1.webp', '1'),
('7753004000019', 'Galleta Soda Field 6 pack', 'Galleta de soda', '4', '2.90', '4.20', '40', '10', 'PAQUETE', 'producto-019-estudio-v1.webp', '1'),
('7753004000026', 'Papas Lays Clásicas 145 g', 'Hojuelas de papa', '4', '5.10', '7.00', '32', '8', 'BOLSA', 'producto-020-estudio-v1.webp', '1'),
('7753004000033', 'Chocolate Sublime 30 g', 'Chocolate con maní', '4', '1.20', '2.00', '70', '15', 'UNIDAD', 'producto-021-estudio-v1.webp', '1'),
('7753004000040', 'Chizitos Karinto 90 g', 'Snack de maíz con queso', '4', '2.30', '3.50', '26', '8', 'BOLSA', 'producto-022-estudio-v1.webp', '1'),
('7753004000057', 'Galleta Oreo 108 g', 'Galleta rellena de vainilla', '4', '2.70', '4.00', '38', '10', 'PAQUETE', 'producto-023-estudio-v1.webp', '1'),
('7754005000016', 'Detergente Bolívar 780 g', 'Detergente en polvo', '5', '8.40', '11.50', '22', '6', 'BOLSA', 'producto-024-estudio-v1.webp', '1'),
('7754005000023', 'Lejía Clorox 1 L', 'Hipoclorito de sodio', '5', '3.60', '5.20', '24', '6', 'BOTELLA', 'producto-025-estudio-v1.webp', '1'),
('7754005000030', 'Lavavajilla Ayudín 360 g', 'Crema lavavajilla', '5', '4.20', '6.00', '20', '6', 'UNIDAD', 'producto-026-estudio-v1.webp', '1'),
('7754005000047', 'Bolsas de Basura Grandes x 20', 'Bolsas de polietileno', '5', '4.80', '6.80', '16', '5', 'PAQUETE', 'producto-027-estudio-v1.webp', '1'),
('7754005000054', 'Escoba Plástica Multiusos', 'Escoba de cerdas sintéticas', '5', '8.00', '12.00', '8', '3', 'UNIDAD', 'producto-028-estudio-v1.webp', '1'),
('7755006000013', 'Papel Higiénico Elite x 4', 'Papel higiénico doble hoja', '6', '5.40', '7.80', '34', '8', 'PAQUETE', 'producto-029-estudio-v1.webp', '1'),
('7755006000020', 'Jabón Protex 110 g', 'Jabon antibacterial', '6', '2.40', '3.60', '42', '10', 'UNIDAD', 'producto-030-estudio-v1.webp', '1'),
('7755006000037', 'Shampoo Head & Shoulders 375 ml', 'Shampoo anticaspa', '6', '16.50', '22.90', '12', '4', 'BOTELLA', 'producto-031-estudio-v1.webp', '1'),
('7755006000044', 'Pasta Dental Colgate 90 g', 'Crema dental con flúor', '6', '4.60', '6.50', '28', '8', 'UNIDAD', 'producto-032-estudio-v1.webp', '1'),
('7755006000051', 'Desodorante Rexona 150 ml', 'Desodorante en spray', '6', '11.20', '15.90', '14', '5', 'UNIDAD', 'producto-033-estudio-v1.webp', '1'),
('7756007000010', 'Pan Francés (unidad)', 'Pan del dia', '7', '0.20', '0.40', '150', '30', 'UNIDAD', 'producto-034-estudio-v1.webp', '1'),
('7756007000027', 'Pan de Molde Bimbo 500 g', 'Pan de molde blanco', '7', '5.80', '8.20', '18', '5', 'BOLSA', 'producto-035-estudio-v1.webp', '1'),
('7756007000034', 'Keke de Vainilla Individual', 'Keke envasado', '7', '1.60', '2.50', '24', '6', 'UNIDAD', 'producto-036-estudio-v1.webp', '1'),
('7757008000017', 'Hot Dog Otto Kunz 8 unidades', 'Salchicha de pollo', '8', '7.40', '10.50', '20', '6', 'PAQUETE', 'producto-037-estudio-v1.webp', '1'),
('7757008000024', 'Jamonada Laive 200 g', 'Jamonada de pollo', '8', '4.90', '6.90', '16', '5', 'PAQUETE', 'producto-038-estudio-v1.webp', '1'),
('7757008000031', 'Chorizo Parrillero 500 g', 'Chorizo fresco', '8', '10.20', '14.50', '9', '4', 'PAQUETE', 'producto-039-estudio-v1.webp', '1'),
('7750001000087', 'Leche Condensada Nestlé 393 g', 'Leche condensada', '3', '6.10', '8.50', '3', '6', 'LATA', 'producto-040-estudio-v1.webp', '1'),
('7754005000061', 'Suavizante Downy 800 ml', 'Suavizante de ropa', '5', '9.30', '13.20', '2', '5', 'BOTELLA', 'producto-041-estudio-v1.webp', '1');

-- Clientes
INSERT INTO clientes (tipo_documento, numero_documento, nombres, apellidos, razon_social, telefono, email, direccion, estado) VALUES
('DNI', '10245678', 'María Elena', 'Quispe Huamán', NULL, '987654321', 'maria.quispe@gmail.com', 'Jr. Union 231, Lima', '1'),
('DNI', '45678123', 'José Antonio', 'Ramirez Soto', NULL, '956231478', 'jose.ramirez@gmail.com', 'Av. Brasil 1204, Breña', '1'),
('DNI', '72345891', 'Carmen Rosa', 'Flores Diaz', NULL, '921456783', NULL, 'Calle Los Olivos 45, SMP', '1'),
('DNI', '08765432', 'Luis Alberto', 'Mendoza Ccahua', NULL, '998745612', 'lmendoza@hotmail.com', 'Av. Túpac Amaru 890, Comas', '1'),
('DNI', '46123789', 'Rosa Maria', 'Castillo Vega', NULL, '934567812', NULL, 'Jr. Ayacucho 567, Lima', '1'),
('DNI', '71234567', 'Pedro Miguel', 'Chávez Rojas', NULL, '945123678', 'pchavez@gmail.com', 'Av. Colonial 2310, Callao', '1'),
('RUC', '20512345678', NULL, NULL, 'DISTRIBUIDORA SAN MARTÍN S.A.C.', '014785236', 'ventas@dsanmartin.com', 'Av. Argentina 3200, Callao', '1'),
('RUC', '20487965123', NULL, NULL, 'BODEGAS UNIDAS DEL NORTE E.I.R.L.', '013698521', 'contacto@bun.pe', 'Av. Universitaria 1450, SMP', '1'),
('RUC', '10452367891', NULL, NULL, 'INVERSIONES LA ESQUINA S.R.L.', '015874123', NULL, 'Jr. Puno 780, Lima', '1'),
('DNI', '00000000', 'Cliente', 'Varios', NULL, NULL, NULL, NULL, '1');
