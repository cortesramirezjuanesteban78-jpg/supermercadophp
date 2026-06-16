# Modelos — SuperFresco

Los modelos encapsulan **todas las consultas SQL**. Reciben la conexión PDO en el constructor y usan **sentencias preparadas** en todos los casos para prevenir inyección SQL.

---

## `models/Usuario.php`

Gestiona la tabla `usuarios`. Incluye **detección automática de columnas** para compatibilidad con versiones anteriores del esquema (`correo` vs `email`, `password` vs `password_hash`, `nombre` vs `nombres`).

### Constructor
```php
public function __construct($db)
```
Al instanciar, ejecuta `DESCRIBE usuarios` y ajusta los nombres de columna internos (`$col_email`, `$col_password`, `$col_nombres`) según lo que exista realmente en la BD.

### Métodos

| Método | Parámetros | Retorna | Descripción |
|--------|-----------|---------|-------------|
| `detectarColumnas()` | — | void | Privado. Ejecuta `DESCRIBE usuarios` y ajusta las propiedades de columna |
| `obtenerPorEmail($email)` | string | array\|null | Busca usuario activo (`estado=1`) por correo. Normaliza las claves del resultado para que el resto del sistema siempre reciba `email`, `password_hash` y `nombres` |
| `existeCorreo($email)` | string | bool | Retorna `true` si el correo ya está registrado (para validar duplicados) |
| `registrar($datos)` | array | bool\|string | Inserta un nuevo usuario. Construye el INSERT dinámicamente según columnas disponibles. Intenta asignar el `rol` en un UPDATE posterior (compatibilidad con BD sin columna `rol`) |
| `obtenerTodos()` | — | array | Lista todos los usuarios ordenados por `fecha_creacion DESC` |
| `actualizar($id, $datos)` | int, array | bool\|string | Actualiza nombre, apellido, teléfono, rol. Solo actualiza contraseña si viene en `$datos['password_hash']` |
| `cambiarEstado($id, $estado)` | int, int | bool\|string | Activa (`1`) o desactiva (`0`) un usuario |
| `eliminar($id)` | int | bool\|string | Elimina un usuario. Falla con mensaje si tiene registros relacionados (FK) |

---

## `models/Producto.php`

Gestiona la tabla `productos` con JOINs a `categorias` y `proveedores`.

### Métodos

| Método | Parámetros | Retorna | Descripción |
|--------|-----------|---------|-------------|
| `obtenerTodos()` | — | array | Lista todos los productos con `categoria_nombre` y `proveedor_nombre`, ordenados por nombre ASC |
| `obtenerPorId($id)` | int | array\|false | Retorna un producto con sus relaciones |
| `crear($datos)` | array | int\|string | Inserta un producto nuevo. Retorna el `id_producto` generado (numérico) o un string de error |
| `actualizar($id, $datos)` | int, array | bool\|string | Actualiza todos los campos. La imagen **solo se actualiza** si la clave `'imagen'` existe en `$datos` (SET dinámico) |
| `actualizarImagen($id, $ruta)` | int, string | bool\|string | Actualiza solo el campo `imagen` |
| `eliminarImagen($id)` | int | bool\|string | Pone `imagen = NULL` en la BD |
| `toggleEstado($id, $estado)` | int, int | bool\|string | Activa o desactiva un producto |
| `eliminar($id)` | int | bool\|string | Elimina el producto. Falla si tiene ventas o movimientos asociados (FK constraint) |
| `productosStockBajo()` | — | array | Retorna productos activos donde `stock_actual <= stock_minimo` |

---

## `models/Categoria.php`

Gestiona la tabla `categorias`.

### Métodos

| Método | Parámetros | Retorna | Descripción |
|--------|-----------|---------|-------------|
| `obtenerTodas()` | — | array | Lista todas las categorías ordenadas por nombre ASC |
| `obtenerPorId($id)` | int | array\|false | Retorna una categoría por ID |
| `crear($datos)` | array | bool\|string | Inserta una nueva categoría con `nombre` y `descripcion` |
| `actualizar($id, $datos)` | int, array | bool\|string | Actualiza nombre y descripción |
| `eliminar($id)` | int | bool\|string | Elimina la categoría. Falla si tiene productos asociados (FK) |

---

## `models/Proveedor.php`

Gestiona la tabla `proveedores`.

### Métodos

| Método | Parámetros | Retorna | Descripción |
|--------|-----------|---------|-------------|
| `obtenerTodos()` | — | array | Lista todos los proveedores (activos e inactivos), ordenados por nombre |
| `obtenerActivos()` | — | array | Lista solo proveedores con `estado=1` (para selects en formularios) |
| `obtenerPorId($id)` | int | array\|false | Retorna un proveedor por ID |
| `crear($datos)` | array | bool\|string | Inserta un proveedor con nombre, documento, teléfono, correo y dirección. Estado inicial: `1` |
| `actualizar($id, $datos)` | int, array | bool\|string | Actualiza todos los campos del proveedor |
| `toggleEstado($id, $estado)` | int, int | bool\|string | Activa o desactiva un proveedor |
| `eliminar($id)` | int | bool\|string | Elimina el proveedor. Falla si tiene productos o compras asociadas (FK) |

---

## `models/Venta.php`

Gestiona las tablas `ventas` y `detalle_ventas`. Es el modelo más crítico del sistema — usa **transacciones PDO** y **bloqueo `FOR UPDATE`** para garantizar integridad total.

### Métodos

| Método | Parámetros | Retorna | Descripción |
|--------|-----------|---------|-------------|
| `registrar($cabecera, $items)` | array, array | array | Proceso completo en transacción (ver flujo abajo) |
| `obtenerTodas($limite, $offset)` | int, int | array | Lista ventas con datos del cajero y cliente, ordenadas por fecha DESC |
| `obtenerDetalle($id_venta)` | int | array | Retorna los ítems de una venta con nombre y código del producto |
| `obtenerPorId($id_venta)` | int | array\|null | Retorna la cabecera de una venta con datos del cajero y cliente |
| `resumen()` | — | array | KPIs para el dashboard: `total_ventas`, `ingresos_total`, `ingresos_hoy`, `ventas_hoy` |
| `cancelar($id_venta, $id_usuario)` | int, int | array | Cancela en transacción: devuelve stock, registra entradas en inventario, marca venta como `cancelada` |

### Flujo interno de `registrar()`

```
1. beginTransaction()
2. Por cada producto → SELECT stock_actual FOR UPDATE
   → Si stock < cantidad → acumula error
3. Si hay errores → rollBack() → return ['ok'=>false, 'error'=>'...']
4. Calcula total = Σ(precio_unitario × cantidad)
5. INSERT INTO ventas (cabecera) → obtiene id_venta
6. Por cada ítem:
   a. INSERT INTO detalle_ventas
   b. UPDATE productos SET stock_actual = stock_actual - cantidad
   c. INSERT INTO movimientos_inventario (tipo='salida', obs='Venta #X')
7. commit()
8. return ['ok'=>true, 'id_venta'=>X, 'total'=>Y]
```

### Flujo interno de `cancelar()`

```
1. beginTransaction()
2. Verifica que la venta exista y no esté ya cancelada
3. Por cada ítem del detalle:
   a. UPDATE productos SET stock_actual = stock_actual + cantidad
   b. INSERT INTO movimientos_inventario (tipo='entrada', obs='Cancelación venta #X')
4. UPDATE ventas SET estado = 'cancelada'
5. commit()
```

---

## `models/Inventario.php`

Gestiona la tabla `movimientos_inventario` y el stock de productos.

### Métodos

| Método | Parámetros | Retorna | Descripción |
|--------|-----------|---------|-------------|
| `obtenerMovimientos($limite)` | int | array | Lista los últimos N movimientos con nombre del producto y del usuario |
| `registrarMovimiento($datos)` | array | array\|string | Transacción: obtiene stock con `FOR UPDATE`, valida salidas, inserta movimiento, actualiza `stock_actual` |
| `resumenStock()` | — | array | Calcula: `total_productos`, `total_unidades`, `stock_bajo`, `valor_inventario` |
| `obtenerStockProducto($id)` | int | array\|false | Stock actual de un producto (usado por endpoint AJAX) |
| `obtenerProductosConStock()` | — | array | Lista productos activos con `estado_stock` calculado: `ok` / `bajo` / `agotado` |

### Lógica de tipos de movimiento en `registrarMovimiento()`

```php
if ($tipo === 'entrada') {
    $nuevoStock = $stockActual + $cantidad;
    // UPDATE productos SET stock_actual = stock_actual + :cantidad
} elseif ($tipo === 'salida') {
    // Valida: si $stockActual < $cantidad → rollBack() + error
    $nuevoStock = $stockActual - $cantidad;
    // UPDATE productos SET stock_actual = stock_actual - :cantidad
} else { // ajuste
    $nuevoStock = $cantidad;
    // UPDATE productos SET stock_actual = :cantidad  (reemplaza)
}
```

---

## `models/Reporte.php`

Modelo de **solo lectura** — ejecuta consultas analíticas para el módulo de reportes. No modifica datos.

### Métodos

| Método | Parámetros | Retorna | Query principal |
|--------|-----------|---------|----------------|
| `resumenGeneral()` | — | array | Subconsultas `COUNT`/`SUM` sobre todas las entidades en una sola query |
| `ventasPorMes($anio)` | int\|null | array | `GROUP BY MONTH(fecha_venta)` filtrado por año, excluye canceladas |
| `productosMasVendidos($limite)` | int | array | JOIN `detalle_ventas → productos`, `ORDER BY SUM(cantidad) DESC` |
| `stockBajo()` | — | array | `WHERE stock_actual <= stock_minimo AND estado=1 ORDER BY stock_actual ASC` |
| `ventasRecientes($limite)` | int | array | `ORDER BY fecha_venta DESC LIMIT N` con JOIN a usuarios y clientes |
| `comprasPorProveedor()` | — | array | JOIN `compras → proveedores`, `GROUP BY proveedor`, `ORDER BY monto_total DESC` |
| `gananciasYPerdidas($anio)` | int\|null | array | Cruza ventas y compras por mes calculando ganancia neta y acumulado (**nuevo**) |

### Ejemplo de `resumenGeneral()`

```sql
SELECT
    (SELECT COUNT(*) FROM usuarios WHERE estado = 1)                          AS total_usuarios,
    (SELECT COUNT(*) FROM productos WHERE estado = 1)                         AS total_productos,
    (SELECT COUNT(*) FROM categorias)                                         AS total_categorias,
    (SELECT COUNT(*) FROM proveedores WHERE estado = 1)                       AS total_proveedores,
    (SELECT COALESCE(SUM(total), 0) FROM ventas WHERE estado != 'cancelada')  AS ventas_total,
    (SELECT COUNT(*) FROM ventas WHERE estado != 'cancelada')                 AS ventas_cantidad,
    (SELECT COALESCE(SUM(total), 0) FROM compras WHERE estado != 'cancelada') AS compras_total,
    (SELECT COUNT(*) FROM compras WHERE estado != 'cancelada')                AS compras_cantidad
```

---

### Método `gananciasYPerdidas($anio)` — *(nuevo)*

Calcula el resultado financiero mes a mes para un año dado cruzando ventas y compras.

**Lógica interna:**
```
1. Consulta ventas agrupadas por mes → ingresos por mes
2. Consulta compras agrupadas por mes → egresos por mes
3. Indexa egresos por número de mes
4. Une los dos conjuntos incluyendo todos los meses con actividad
5. Por cada mes calcula:
     ganancia = ingresos - egresos
     acumulado += ganancia  (suma progresiva del año)
6. Retorna array ordenado por mes ASC
```

**Estructura de cada fila retornada:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `mes` | int | Número de mes (1-12) |
| `mes_nombre` | string | Nombre del mes en español |
| `ingresos` | float | Total de ventas completadas del mes |
| `egresos` | float | Total de compras completadas del mes |
| `ganancia` | float | `ingresos - egresos` (negativo = pérdida) |
| `acumulado` | float | Suma progresiva de ganancias del año |

**Variables derivadas calculadas en la vista:**

```php
$totalIngresos = array_sum(array_column($gananciasPerd, 'ingresos'));
$totalEgresos  = array_sum(array_column($gananciasPerd, 'egresos'));
$gananciaNeta  = $totalIngresos - $totalEgresos;
```
