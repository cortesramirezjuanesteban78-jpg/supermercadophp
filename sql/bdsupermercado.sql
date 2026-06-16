-- ============================================================
--  SuperFresco — Base de Datos COMPLETA Y UNIFICADA
--  Versión final — incluye todas las tablas del sistema
-- ============================================================
--  Cómo importar (desde cero):
--    1. Abre phpMyAdmin
--    2. Crea la BD: CREATE DATABASE bdsupermercado;
--    3. Selecciona "bdsupermercado"
--    4. Pestaña Importar → selecciona este archivo → Continuar
--
--  Si ya tienes la BD importada y solo quieres agregar
--  la columna imagen a productos, ejecuta en phpMyAdmin → SQL:
--    ALTER TABLE `productos`
--      ADD COLUMN IF NOT EXISTS `imagen` VARCHAR(255) DEFAULT NULL
--      COMMENT 'Ruta relativa: uploads/productos/nombre.jpg'
--      AFTER `stock_minimo`;
-- ============================================================
--  Credenciales de acceso:
--    Admin:    admin@superfresco.com    / admin123
--    Empleado: empleado@superfresco.com / admin123
-- ============================================================
--  Tablas incluidas (12):
--    1.  roles
--    2.  usuarios
--    3.  password_resets   ← recuperación de contraseña
--    4.  clientes
--    5.  categorias
--    6.  proveedores
--    7.  productos          ← incluye columna imagen
--    8.  ventas
--    9.  detalle_ventas
--    10. compras
--    11. detalle_compras
--    12. movimientos_inventario
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE            = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone           = "+00:00";

-- ============================================================
--  ELIMINAR TABLAS EXISTENTES (orden por dependencias FK)
-- ============================================================
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `movimientos_inventario`;
DROP TABLE IF EXISTS `detalle_compras`;
DROP TABLE IF EXISTS `detalle_ventas`;
DROP TABLE IF EXISTS `compras`;
DROP TABLE IF EXISTS `ventas`;
DROP TABLE IF EXISTS `productos`;
DROP TABLE IF EXISTS `proveedores`;
DROP TABLE IF EXISTS `categorias`;
DROP TABLE IF EXISTS `clientes`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  1. ROLES
--     Tipos de usuario del sistema
-- ============================================================
CREATE TABLE `roles` (
  `id_rol`      INT          NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100) NOT NULL COMMENT 'administrador | empleado | cliente',
  `descripcion` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Roles del sistema';

-- ============================================================
--  2. USUARIOS
--     Administradores, empleados y clientes registrados
-- ============================================================
CREATE TABLE `usuarios` (
  `id_usuario`     INT          NOT NULL AUTO_INCREMENT,
  `id_rol`         INT          DEFAULT NULL,
  `nombres`        VARCHAR(100) NOT NULL,
  `apellidos`      VARCHAR(100) NOT NULL DEFAULT '',
  `email`          VARCHAR(150) NOT NULL,
  `password_hash`  VARCHAR(255) NOT NULL,
  `telefono`       VARCHAR(30)  DEFAULT NULL,
  `rol`            VARCHAR(50)  NOT NULL DEFAULT 'cliente'
                   COMMENT 'Copia desnormalizada para acceso rápido',
  `estado`         TINYINT(1)   NOT NULL DEFAULT 1
                   COMMENT '1=activo, 0=inactivo',
  `fecha_creacion` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_rol` (`rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Usuarios del sistema (admin, empleado, cliente)';

-- ============================================================
--  3. RECUPERACIÓN DE CONTRASEÑA
--     Tokens de un solo uso con expiración de 1 hora
-- ============================================================
CREATE TABLE `password_resets` (
  `id`        INT          NOT NULL AUTO_INCREMENT,
  `email`     VARCHAR(150) NOT NULL,
  `token`     VARCHAR(64)  NOT NULL COMMENT 'Token hex de 64 chars',
  `expira_en` DATETIME     NOT NULL,
  `usado`     TINYINT(1)   NOT NULL DEFAULT 0
              COMMENT '0=disponible, 1=ya usado',
  `creado_en` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_token` (`token`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tokens para recuperación de contraseña';

-- ============================================================
--  4. CLIENTES
--     Compradores registrados (opcionales en ventas)
-- ============================================================
CREATE TABLE `clientes` (
  `id_cliente` INT          NOT NULL AUTO_INCREMENT,
  `nombre`     VARCHAR(255) DEFAULT NULL,
  `documento`  VARCHAR(50)  DEFAULT NULL,
  `telefono`   VARCHAR(30)  DEFAULT NULL,
  `correo`     VARCHAR(150) DEFAULT NULL,
  `direccion`  VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_cliente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Clientes compradores';

-- ============================================================
--  5. CATEGORÍAS
--     Clasificación de productos
-- ============================================================
CREATE TABLE `categorias` (
  `id_categoria` INT          NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(255) NOT NULL,
  `descripcion`  VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Categorías de productos';

-- ============================================================
--  6. PROVEEDORES
--     Empresas o personas que suministran productos
-- ============================================================
CREATE TABLE `proveedores` (
  `id_proveedor` INT          NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(255) NOT NULL,
  `documento`    VARCHAR(50)  DEFAULT NULL,
  `telefono`     VARCHAR(30)  DEFAULT NULL,
  `correo`       VARCHAR(150) DEFAULT NULL,
  `direccion`    VARCHAR(255) DEFAULT NULL,
  `estado`       TINYINT(1)   NOT NULL DEFAULT 1
                 COMMENT '1=activo, 0=inactivo',
  PRIMARY KEY (`id_proveedor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Proveedores de productos';

-- ============================================================
--  7. PRODUCTOS
--     Catálogo con control de stock
-- ============================================================
CREATE TABLE `productos` (
  `id_producto`  INT            NOT NULL AUTO_INCREMENT,
  `id_categoria` INT            DEFAULT NULL,
  `id_proveedor` INT            DEFAULT NULL,
  `codigo`       VARCHAR(50)    DEFAULT NULL COMMENT 'Código de barras o referencia',
  `nombre`       VARCHAR(255)   NOT NULL,
  `descripcion`  TEXT           DEFAULT NULL,
  `precio`       DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
  `stock_actual` INT            NOT NULL DEFAULT 0,
  `stock_minimo` INT            NOT NULL DEFAULT 5
                 COMMENT 'Umbral para alerta de stock bajo',
  `imagen`       VARCHAR(255)   DEFAULT NULL
                 COMMENT 'Ruta relativa: uploads/productos/nombre.jpg',
  `estado`       TINYINT(1)     NOT NULL DEFAULT 1
                 COMMENT '1=activo, 0=inactivo',
  PRIMARY KEY (`id_producto`),
  KEY `idx_categoria` (`id_categoria`),
  KEY `idx_proveedor` (`id_proveedor`),
  KEY `idx_codigo`    (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Catálogo de productos con stock';

-- ============================================================
--  8. VENTAS
--     Cabecera de cada transacción de venta
-- ============================================================
CREATE TABLE `ventas` (
  `id_venta`    INT           NOT NULL AUTO_INCREMENT,
  `id_usuario`  INT           DEFAULT NULL COMMENT 'Cajero que registró la venta',
  `id_cliente`  INT           DEFAULT NULL COMMENT 'NULL = consumidor final',
  `fecha_venta` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `metodo_pago` VARCHAR(50)   NOT NULL DEFAULT 'efectivo'
                COMMENT 'efectivo | tarjeta | transferencia | nequi',
  `estado`      VARCHAR(20)   NOT NULL DEFAULT 'completada'
                COMMENT 'completada | cancelada | pendiente',
  `total`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_venta`),
  KEY `idx_fecha`   (`fecha_venta`),
  KEY `idx_estado`  (`estado`),
  KEY `idx_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cabecera de ventas';

-- ============================================================
--  9. DETALLE VENTAS
--     Productos incluidos en cada venta
-- ============================================================
CREATE TABLE `detalle_ventas` (
  `id_detalle`  INT           NOT NULL AUTO_INCREMENT,
  `id_venta`    INT           NOT NULL,
  `id_producto` INT           DEFAULT NULL,
  `cantidad`    INT           NOT NULL DEFAULT 1,
  `precio`      DECIMAL(12,2) NOT NULL DEFAULT 0.00
                COMMENT 'Precio unitario al momento de la venta',
  `subtotal`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_venta`    (`id_venta`),
  KEY `idx_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Líneas de detalle de cada venta';

-- ============================================================
--  10. COMPRAS
--      Cabecera de compras a proveedores
-- ============================================================
CREATE TABLE `compras` (
  `id_compra`    INT           NOT NULL AUTO_INCREMENT,
  `id_proveedor` INT           DEFAULT NULL,
  `id_usuario`   INT           DEFAULT NULL COMMENT 'Quien registró la compra',
  `fecha_compra` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado`       VARCHAR(20)   NOT NULL DEFAULT 'pendiente'
                 COMMENT 'pendiente | completada | cancelada',
  `total`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_compra`),
  KEY `idx_proveedor` (`id_proveedor`),
  KEY `idx_fecha`     (`fecha_compra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cabecera de compras a proveedores';

-- ============================================================
--  11. DETALLE COMPRAS
--      Productos incluidos en cada compra
-- ============================================================
CREATE TABLE `detalle_compras` (
  `id_detalle`  INT           NOT NULL AUTO_INCREMENT,
  `id_compra`   INT           NOT NULL,
  `id_producto` INT           DEFAULT NULL,
  `cantidad`    INT           NOT NULL DEFAULT 1,
  `precio`      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_compra`   (`id_compra`),
  KEY `idx_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Líneas de detalle de cada compra';

-- ============================================================
--  12. MOVIMIENTOS DE INVENTARIO
--      Registro de cada entrada, salida o ajuste de stock.
--      Se genera automáticamente al registrar/cancelar ventas.
-- ============================================================
CREATE TABLE `movimientos_inventario` (
  `id_movimiento`    INT          NOT NULL AUTO_INCREMENT,
  `id_producto`      INT          DEFAULT NULL,
  `id_usuario`       INT          DEFAULT NULL,
  `tipo_movimiento`  VARCHAR(20)  NOT NULL
                     COMMENT 'entrada | salida | ajuste',
  `cantidad`         INT          NOT NULL DEFAULT 0,
  `fecha_movimiento` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `observacion`      VARCHAR(255) DEFAULT NULL
                     COMMENT 'Ej: Venta #5, Cancelación venta #3',
  PRIMARY KEY (`id_movimiento`),
  KEY `idx_producto` (`id_producto`),
  KEY `idx_fecha`    (`fecha_movimiento`),
  KEY `idx_tipo`     (`tipo_movimiento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Historial completo de movimientos de inventario';

-- ============================================================
--  RELACIONES (FOREIGN KEYS)
-- ============================================================

-- usuarios → roles
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_rol`
  FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- productos → categorias
ALTER TABLE `productos`
  ADD CONSTRAINT `fk_productos_categoria`
  FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- productos → proveedores
ALTER TABLE `productos`
  ADD CONSTRAINT `fk_productos_proveedor`
  FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- ventas → usuarios (cajero)
ALTER TABLE `ventas`
  ADD CONSTRAINT `fk_ventas_usuario`
  FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- ventas → clientes
ALTER TABLE `ventas`
  ADD CONSTRAINT `fk_ventas_cliente`
  FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- detalle_ventas → ventas (CASCADE: si se borra la venta, se borran sus detalles)
ALTER TABLE `detalle_ventas`
  ADD CONSTRAINT `fk_dventas_venta`
  FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`)
  ON DELETE CASCADE ON UPDATE CASCADE;

-- detalle_ventas → productos
ALTER TABLE `detalle_ventas`
  ADD CONSTRAINT `fk_dventas_producto`
  FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- compras → proveedores
ALTER TABLE `compras`
  ADD CONSTRAINT `fk_compras_proveedor`
  FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- compras → usuarios
ALTER TABLE `compras`
  ADD CONSTRAINT `fk_compras_usuario`
  FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- detalle_compras → compras (CASCADE)
ALTER TABLE `detalle_compras`
  ADD CONSTRAINT `fk_dcompras_compra`
  FOREIGN KEY (`id_compra`) REFERENCES `compras` (`id_compra`)
  ON DELETE CASCADE ON UPDATE CASCADE;

-- detalle_compras → productos
ALTER TABLE `detalle_compras`
  ADD CONSTRAINT `fk_dcompras_producto`
  FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- movimientos_inventario → productos
ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `fk_mov_producto`
  FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- movimientos_inventario → usuarios
ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `fk_mov_usuario`
  FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
  ON DELETE SET NULL ON UPDATE CASCADE;

-- ============================================================
--  DATOS INICIALES — ROLES
-- ============================================================
INSERT INTO `roles` (`nombre`, `descripcion`) VALUES
  ('administrador', 'Acceso total al sistema'),
  ('empleado',      'Gestión de productos, inventario y reportes'),
  ('cliente',       'Usuario comprador del supermercado');

-- ============================================================
--  DATOS INICIALES — USUARIOS
--  Contraseña de ambos: admin123
--  Hash: password_hash('admin123', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO `usuarios`
  (`id_rol`, `nombres`, `apellidos`, `email`, `password_hash`, `telefono`, `rol`, `estado`)
VALUES
  (1, 'Admin',  'SuperFresco', 'admin@superfresco.com',
   '$2y$10$fsH6xyCbSxWLiVSbSd48/OLrnYwae2R1.ZVFpaebyyCJscDIepYzq',
   '3001234567', 'administrador', 1),
  (2, 'Carlos', 'Martínez',    'empleado@superfresco.com',
   '$2y$10$fsH6xyCbSxWLiVSbSd48/OLrnYwae2R1.ZVFpaebyyCJscDIepYzq',
   '3109876543', 'empleado', 1);

-- ============================================================
--  DATOS DE EJEMPLO — CATEGORÍAS
-- ============================================================
INSERT INTO `categorias` (`nombre`, `descripcion`) VALUES
  ('Frutas y Verduras', 'Productos frescos del campo'),
  ('Lácteos y Huevos',  'Leche, queso, yogur y huevos'),
  ('Carnes y Aves',     'Res, cerdo, pollo y embutidos'),
  ('Panadería',         'Pan, pasteles y repostería'),
  ('Bebidas',           'Jugos, gaseosas y agua'),
  ('Limpieza',          'Productos de aseo del hogar');

-- ============================================================
--  DATOS DE EJEMPLO — PROVEEDORES
-- ============================================================
INSERT INTO `proveedores`
  (`nombre`, `documento`, `telefono`, `correo`, `direccion`, `estado`)
VALUES
  ('Distribuidora El Campo', '900123456-1', '3101234567',
   'campo@dist.com',    'Calle 10 # 5-20', 1),
  ('Lácteos del Norte',      '800987654-2', '3209876543',
   'lacteos@norte.com', 'Av. 15 # 8-30',   1);

-- ============================================================
--  DATOS DE EJEMPLO — PRODUCTOS
-- ============================================================
INSERT INTO `productos`
  (`id_categoria`, `id_proveedor`, `codigo`, `nombre`,
   `descripcion`, `precio`, `stock_actual`, `stock_minimo`, `imagen`, `estado`)
VALUES
  (1, 1, 'FRU-001', 'Plátanos (1kg)',
   'Plátanos frescos de primera',     1200.00, 50, 10, 'img/productos/platanos.jpg',     1),
  (1, 1, 'FRU-002', 'Naranjas (malla 2kg)',
   'Naranjas jugosas de temporada',   3500.00, 30,  5, 'img/productos/naranjas.jpg',     1),
  (2, 2, 'LAC-001', 'Leche Entera (1L)',
   'Leche entera pasteurizada',       2800.00, 80, 20, 'img/productos/leche.jpg',        1),
  (2, 2, 'LAC-002', 'Queso Campesino 500g',
   'Queso fresco artesanal',          6500.00, 20,  5, 'img/productos/queso.jpg',        1),
  (3, 1, 'CAR-001', 'Pechuga de Pollo (1kg)',
   'Pollo fresco sin hueso',          8900.00, 25, 10, 'img/productos/pollo.jpg',        1),
  (4, 1, 'PAN-001', 'Pan de Molde Integral',
   'Pan integral en tajadas',         4200.00, 15,  5, 'img/productos/pan.jpg',          1),
  (5, 1, 'BEB-001', 'Jugo de Naranja (1L)',
   'Jugo natural sin conservantes',   3200.00, 40, 10, 'img/productos/jugo_naranja.jpg', 1),
  (6, 2, 'LIM-001', 'Jabón Líquido (500ml)',
   'Jabón antibacterial multiusos',   5500.00, 30,  8, 'img/productos/jabon.jpg',        1);

-- ============================================================
--  DATOS DE EJEMPLO — CLIENTE
-- ============================================================
INSERT INTO `clientes` (`nombre`, `documento`, `telefono`, `correo`, `direccion`)
VALUES
  ('Juan Pérez',   '1234567890', '3001112233', 'juan@email.com',  'Cra 5 # 10-20'),
  ('María López',  '0987654321', '3004445566', 'maria@email.com', 'Calle 8 # 3-15');

-- ============================================================
--  FIN DEL SCRIPT
--  12 tablas creadas con todas las relaciones y datos de ejemplo
-- ============================================================
