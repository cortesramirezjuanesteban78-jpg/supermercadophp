# Esquema de Base de Datos — bdsupermercado

Script completo: `sql/bdsupermercado.sql`  
Motor: **InnoDB** | Charset: **utf8mb4_unicode_ci**

---

## Tablas (12 en total)

### 1. `roles`
Tipos de usuario del sistema.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_rol` | INT PK AI | Identificador único |
| `nombre` | VARCHAR(100) | `administrador` / `empleado` / `cliente` |
| `descripcion` | VARCHAR(255) | Descripción del rol |

---

### 2. `usuarios`
Administradores, empleados y clientes registrados.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_usuario` | INT PK AI | Identificador único |
| `id_rol` | INT FK → roles | Referencia al rol |
| `nombres` | VARCHAR(100) NOT NULL | Nombres del usuario |
| `apellidos` | VARCHAR(100) NOT NULL | Apellidos |
| `email` | VARCHAR(150) UNIQUE | Correo electrónico (único) |
| `password_hash` | VARCHAR(255) | Hash bcrypt de la contraseña |
| `telefono` | VARCHAR(30) | Teléfono de contacto |
| `rol` | VARCHAR(50) | Copia desnormalizada para acceso rápido |
| `estado` | TINYINT(1) | `1`=activo, `0`=inactivo |
| `fecha_creacion` | DATETIME | Timestamp de registro |

**Índices:** `UNIQUE(email)`, `INDEX(rol)`

---

### 3. `password_resets`
Tokens de un solo uso para recuperación de contraseña.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | INT PK AI | Identificador único |
| `email` | VARCHAR(150) | Correo del solicitante |
| `token` | VARCHAR(64) | Token hex de 64 caracteres (`bin2hex(random_bytes(32))`) |
| `expira_en` | DATETIME | Expiración (1 hora desde creación) |
| `usado` | TINYINT(1) | `0`=disponible, `1`=ya usado |
| `creado_en` | DATETIME | Timestamp de creación |

**Índices:** `INDEX(token)`, `INDEX(email)`

---

### 4. `clientes`
Compradores registrados (opcionales en ventas).

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_cliente` | INT PK AI | Identificador único |
| `nombre` | VARCHAR(255) | Nombre completo |
| `documento` | VARCHAR(50) | Documento de identidad |
| `telefono` | VARCHAR(30) | Teléfono |
| `correo` | VARCHAR(150) | Correo electrónico |
| `direccion` | VARCHAR(255) | Dirección |

---

### 5. `categorias`
Clasificación de productos.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_categoria` | INT PK AI | Identificador único |
| `nombre` | VARCHAR(255) NOT NULL | Nombre de la categoría |
| `descripcion` | VARCHAR(255) | Descripción opcional |

---

### 6. `proveedores`
Empresas o personas que suministran productos.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_proveedor` | INT PK AI | Identificador único |
| `nombre` | VARCHAR(255) NOT NULL | Nombre del proveedor |
| `documento` | VARCHAR(50) | NIT o documento |
| `telefono` | VARCHAR(30) | Teléfono |
| `correo` | VARCHAR(150) | Correo electrónico |
| `direccion` | VARCHAR(255) | Dirección física |
| `estado` | TINYINT(1) | `1`=activo, `0`=inactivo |

---

### 7. `productos`
Catálogo con control de stock.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_producto` | INT PK AI | Identificador único |
| `id_categoria` | INT FK → categorias | Categoría del producto |
| `id_proveedor` | INT FK → proveedores | Proveedor del producto |
| `codigo` | VARCHAR(50) | Código de barras o referencia |
| `nombre` | VARCHAR(255) NOT NULL | Nombre del producto |
| `descripcion` | TEXT | Descripción detallada |
| `precio` | DECIMAL(12,2) | Precio de venta |
| `stock_actual` | INT | Unidades disponibles |
| `stock_minimo` | INT DEFAULT 5 | Umbral de alerta de stock bajo |
| `imagen` | VARCHAR(255) | Ruta relativa: `uploads/productos/prod_xxx.jpg` |
| `estado` | TINYINT(1) | `1`=activo, `0`=inactivo |

**Índices:** `INDEX(id_categoria)`, `INDEX(id_proveedor)`, `INDEX(codigo)`

---

### 8. `ventas`
Cabecera de cada transacción de venta.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_venta` | INT PK AI | Identificador único |
| `id_usuario` | INT FK → usuarios | Cajero que registró la venta |
| `id_cliente` | INT FK → clientes NULL | Cliente (`NULL` = consumidor final) |
| `fecha_venta` | DATETIME | Timestamp de la venta |
| `metodo_pago` | VARCHAR(50) | `efectivo` / `tarjeta` / `transferencia` / `nequi` |
| `estado` | VARCHAR(20) | `completada` / `cancelada` / `pendiente` |
| `total` | DECIMAL(12,2) | Total calculado |

**Índices:** `INDEX(fecha_venta)`, `INDEX(estado)`, `INDEX(id_usuario)`

---

### 9. `detalle_ventas`
Productos incluidos en cada venta.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_detalle` | INT PK AI | Identificador único |
| `id_venta` | INT FK → ventas CASCADE | Referencia a la venta |
| `id_producto` | INT FK → productos NULL | Referencia al producto |
| `cantidad` | INT | Unidades vendidas |
| `precio` | DECIMAL(12,2) | Precio unitario al momento de la venta |
| `subtotal` | DECIMAL(12,2) | `precio × cantidad` |

> `ON DELETE CASCADE`: si se elimina una venta, sus detalles se eliminan automáticamente.

---

### 10. `compras`
Cabecera de compras a proveedores.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_compra` | INT PK AI | Identificador único |
| `id_proveedor` | INT FK → proveedores | Proveedor de la compra |
| `id_usuario` | INT FK → usuarios | Usuario que registró la compra |
| `fecha_compra` | DATETIME | Timestamp de la compra |
| `estado` | VARCHAR(20) | `pendiente` / `completada` / `cancelada` |
| `total` | DECIMAL(12,2) | Total de la compra |

---

### 11. `detalle_compras`
Productos incluidos en cada compra.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_detalle` | INT PK AI | Identificador único |
| `id_compra` | INT FK → compras CASCADE | Referencia a la compra |
| `id_producto` | INT FK → productos NULL | Referencia al producto |
| `cantidad` | INT | Unidades compradas |
| `precio` | DECIMAL(12,2) | Precio unitario de compra |
| `subtotal` | DECIMAL(12,2) | `precio × cantidad` |

---

### 12. `movimientos_inventario`
Historial completo de entradas, salidas y ajustes de stock. Se genera automáticamente al registrar o cancelar ventas.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_movimiento` | INT PK AI | Identificador único |
| `id_producto` | INT FK → productos NULL | Producto afectado |
| `id_usuario` | INT FK → usuarios NULL | Usuario que generó el movimiento |
| `tipo_movimiento` | VARCHAR(20) | `entrada` / `salida` / `ajuste` |
| `cantidad` | INT | Unidades del movimiento |
| `fecha_movimiento` | DATETIME | Timestamp del movimiento |
| `observacion` | VARCHAR(255) | Ej: `"Venta #5"`, `"Cancelación venta #3"` |

**Índices:** `INDEX(id_producto)`, `INDEX(fecha_movimiento)`, `INDEX(tipo_movimiento)`

---

## Foreign Keys

| Tabla | Columna | Referencia | ON DELETE |
|-------|---------|------------|-----------|
| usuarios | id_rol | roles.id_rol | SET NULL |
| productos | id_categoria | categorias.id_categoria | SET NULL |
| productos | id_proveedor | proveedores.id_proveedor | SET NULL |
| ventas | id_usuario | usuarios.id_usuario | SET NULL |
| ventas | id_cliente | clientes.id_cliente | SET NULL |
| detalle_ventas | id_venta | ventas.id_venta | **CASCADE** |
| detalle_ventas | id_producto | productos.id_producto | SET NULL |
| compras | id_proveedor | proveedores.id_proveedor | SET NULL |
| compras | id_usuario | usuarios.id_usuario | SET NULL |
| detalle_compras | id_compra | compras.id_compra | **CASCADE** |
| detalle_compras | id_producto | productos.id_producto | SET NULL |
| movimientos_inventario | id_producto | productos.id_producto | SET NULL |
| movimientos_inventario | id_usuario | usuarios.id_usuario | SET NULL |

---

## Estados y tipos

### Estados de una venta / compra
| Estado | Descripción |
|--------|-------------|
| `completada` | Registrada exitosamente, stock descontado |
| `pendiente` | En proceso |
| `cancelada` | Anulada, stock devuelto |

### Tipos de movimiento de inventario
| Tipo | Efecto en `stock_actual` |
|------|--------------------------|
| `entrada` | `stock_actual + cantidad` |
| `salida` | `stock_actual - cantidad` (valida que no quede negativo) |
| `ajuste` | `stock_actual = cantidad` (reemplaza directamente) |

---

## Datos de ejemplo incluidos en el SQL

| Entidad | Registros |
|---------|-----------|
| Roles | administrador, empleado, cliente |
| Usuarios | admin@superfresco.com / admin123, empleado@superfresco.com / admin123 |
| Categorías | Frutas y Verduras, Lácteos y Huevos, Carnes y Aves, Panadería, Bebidas, Limpieza |
| Proveedores | Distribuidora El Campo, Lácteos del Norte |
| Productos | 8 productos con imágenes en `img/productos/` |
| Clientes | Juan Pérez, María López |
