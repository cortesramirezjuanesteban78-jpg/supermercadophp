# Vistas — SuperFresco

Las vistas son archivos PHP que generan HTML con **Tailwind CSS** (CDN). Cada vista protegida verifica la sesión al inicio antes de renderizar.

---

## Landing Page — `public/index.php`

Página de inicio con sesión PHP, accesible sin autenticación. Carga datos reales desde la BD.

**Carga:** `Producto`, `Categoria`

**Navbar inteligente según sesión:**
- Si el cliente **está logueado** → muestra su nombre con avatar inicial y botón "Salir"
- Si **no está logueado** → muestra el botón "Iniciar Sesión"
- Menú móvil colapsable con el mismo comportamiento

**Secciones:**
- Hero con slider de 2 imágenes y auto-avance cada 5 segundos. El badge del hero muestra el conteo real de productos disponibles
- Sección de características (envío gratis, frescura, precios, soporte)
- Sección de **categorías reales desde la BD** con imágenes de fondo rotativas y descripción
- Sección de **productos reales desde la BD**: grid de tarjetas con imagen real, badge de categoría, nombre, descripción corta, precio y stock disponible. Buscador en tiempo real + filtro por categoría. **Sin ningún botón de carrito ni acción de compra**
- Footer con enlace "Iniciar Sesión" si el usuario no está autenticado

**Filtros JavaScript:**
```javascript
function filtrarProductos() {
    // Filtra por nombre/código/categoría + por select de categoría
    // Muestra/oculta #sinResultados si no hay coincidencias
}
```

---

## Autenticación — `views/usuarios/`

### `login.php`
Formulario de inicio de sesión con diseño de dos paneles.

- Panel izquierdo: branding con animación flotante y accesos rápidos visuales
- Panel derecho: formulario con email, contraseña (toggle ver/ocultar) y enlace a recuperación
- Muestra alertas de `$_SESSION['alert']` con SweetAlert2 al cargar
- Envía POST a `controllers/AuthController.php`

### `registre.php`
Formulario de registro público (crea usuarios con rol `cliente`).

- Campos: nombres, apellidos, email, teléfono, contraseña, confirmar contraseña
- Checkbox de aceptación de términos
- Envía POST a `controllers/UsuarioController.php`
- Tras registro exitoso, SweetAlert2 redirige automáticamente al login

### `recuperar_solicitud.php`
Formulario para solicitar recuperación de contraseña.

- Muestra el formulario de email en estado normal
- Tras enviar (`?enviado=1`), muestra el enlace generado con botón de copiar al portapapeles
- Enlace directo "Ir a cambiar contraseña"

### `recuperar_reset.php`
Formulario para ingresar la nueva contraseña.

- Requiere que `$tokenValido` y `$emailReset` estén definidos (los define el controlador)
- Barra de fortaleza de contraseña en tiempo real (5 niveles)
- Verificación de coincidencia en tiempo real
- Validación en el cliente antes de enviar

---

## Panel Administrador — `views/dashboard/`

### `admin_dashboard.php`
Dashboard principal del administrador.

**Carga:** `Usuario`, `Producto`, `Categoria`, `Proveedor`

**Muestra:**
- Saludo con fecha actual
- 4 tarjetas pastel: total usuarios, productos, categorías, proveedores activos
- Alerta de stock bajo (si hay productos con `stock_actual <= stock_minimo`)
- 6 accesos rápidos a todos los módulos

---

### `admin_usuarios.php`
CRUD completo de usuarios.

**Carga:** `Usuario`

**Muestra:**
- 3 mini-stats: total, admins, clientes
- Tabla con buscador en tiempo real (JavaScript)
- Columnas: #, nombre+avatar, correo, teléfono, rol (badge), estado (badge), fecha registro, acciones
- Acciones por fila: editar (modal), toggle estado, eliminar
- Modal "Nuevo Usuario": nombres, apellidos, email, contraseña, teléfono, rol
- Modal "Editar Usuario": mismos campos + contraseña opcional

---

### `admin_categorias.php`
CRUD de categorías.

**Carga:** `Categoria`

**Muestra:**
- Grid de tarjetas pastel con colores rotativos por categoría
- Tabla con buscador
- Acciones: editar (modal), eliminar
- Modal "Nueva Categoría": nombre, descripción
- Modal "Editar Categoría": mismos campos

---

### `admin_productos.php`
CRUD de productos con gestión de imágenes.

**Carga:** `Producto`, `Categoria`, `Proveedor`

**Muestra:**
- Alertas de stock crítico (agotado) y stock bajo
- 4 mini-stats: total, activos, stock bajo, agotados
- Buscador + filtro por estado + filtro por categoría
- Grid de tarjetas con imagen, nombre, categoría, barra de stock, precio, acciones
- Botón de cámara en cada tarjeta para subir/cambiar imagen directamente
- Modal "Nuevo Producto": nombre, código, precio, categoría, proveedor, stock actual/mínimo, descripción, zona drag&drop de imagen
- Modal "Editar Producto": mismos campos + preview de imagen actual
- Al cargar, SweetAlert2 alerta automáticamente si hay productos agotados o con stock bajo

---

### `admin_proveedores.php`
CRUD de proveedores.

**Carga:** `Proveedor`

**Muestra:**
- 2 mini-stats: activos, inactivos
- Tabla con buscador
- Columnas: #, nombre+icono, documento, teléfono, correo, dirección, estado, acciones
- Acciones: editar (modal), toggle estado, eliminar
- Modal "Nuevo Proveedor": nombre, documento, teléfono, correo, dirección
- Modal "Editar Proveedor": mismos campos

---

### `admin_ventas.php`
Historial de ventas + modal de nueva venta con carrito dinámico.

**Carga:** `Venta`, `Producto`

**Muestra:**
- 4 tarjetas: total ventas, ventas hoy, ingresos hoy, total ingresos
- Tabla historial con buscador
- Columnas: #, fecha, cajero, cliente, método pago, estado, total, acciones (ver detalle, cancelar)
- Modal "Nueva Venta" (ver sección JavaScript abajo)
- Modal "Detalle Venta" (carga datos vía fetch AJAX)

---

### `admin_inventario.php`
Control de inventario con movimientos y stock en tiempo real.

**Carga:** `Inventario`, `Producto`

**Muestra:**
- 4 tarjetas: productos activos, total unidades, stock bajo, valor total
- Tabla "Stock Actual por Producto" con barra de progreso por producto
- Botón "Mover" en cada fila → abre modal con producto preseleccionado
- Tabla "Historial de Movimientos" con buscador
- Modal "Registrar Movimiento": selector de producto, info de stock actual con barra, tipo (entrada/salida/ajuste), cantidad, preview del resultado estimado, observación

---

### `admin_reportes.php`
Dashboard analítico con descarga de PDF.

**Carga:** `Reporte`

**Variables disponibles en la vista:**

| Variable PHP | Contenido |
|-------------|-----------|
| `$resumen` | Tarjetas de resumen general |
| `$ventasMes` | Ventas agrupadas por mes |
| `$topProductos` | Top 10 productos más vendidos |
| `$stockBajo` | Productos con stock bajo o agotado |
| `$ventasRecientes` | Últimas 20 ventas |
| `$comprasProv` | Compras por proveedor |
| `$gananciasPerd` | Ganancias y pérdidas por mes *(nuevo)* |
| `$totalIngresos` | Suma total de ingresos del año *(nuevo)* |
| `$totalEgresos` | Suma total de egresos del año *(nuevo)* |
| `$gananciaNeta` | Resultado neto del año *(nuevo)* |

**Muestra:**
- Selector de año (filtra ventas, compras y ganancias por mes)
- Botón "Descargar PDF" (genera PDF en el navegador con jsPDF)
- 4 tarjetas: usuarios, productos, total ventas, compras
- **Sección Ganancias y Pérdidas** *(nueva)* — ver detalle abajo
- Gráfico de barras: ventas por mes
- Ranking: top 10 productos más vendidos
- Alertas: productos con stock bajo
- Tabla: compras por proveedor
- Tabla: ventas recientes (últimas 20)

---

### Sección Ganancias y Pérdidas *(nueva)*

Ubicación en la vista: entre las tarjetas de resumen y los gráficos de ventas por mes.

**Cabecera con 3 badges:**
- 🟢 Ingresos totales del año
- 🔴 Egresos totales del año
- ✅/❌ Ganancia neta (verde si positivo, rojo si negativo)

**Tabla mes a mes con columnas:**

| Columna | Descripción |
|---------|-------------|
| Mes | Nombre del mes |
| Ingresos | Total de ventas completadas del mes |
| Egresos | Total de compras completadas del mes (—si no hay) |
| Ganancia / Pérdida | `ingresos - egresos` con flecha ↑ verde o ↓ rojo |
| Acumulado | Suma progresiva del año en color índigo o rojo |
| Tendencia | Mini-barra doble (I=ingresos verde, E=egresos rojo) |

**Fila de totales:** fondo verde claro si el año fue rentable, rojo si fue negativo.

**Filas de meses con pérdida:** fondo rojo suave para identificación visual inmediata.

---

## Panel Empleado — `views/dashboard/`

### `empleado_dashboard.php`
Dashboard simplificado para empleados.

**Carga:** `Producto`, `Inventario`

**Muestra:**
- Saludo con fecha
- Alertas de productos agotados y stock bajo (con badges por producto)
- 4 tarjetas: total productos, activos, stock bajo, valor inventario
- 3 accesos rápidos: Productos, Inventario, Reportes

---

### `empleado_productos.php`
Vista de **solo lectura** del catálogo de productos.

**Carga:** `Producto`, `Categoria`

**Muestra:**
- Badge "Solo lectura" en el header
- Alertas de stock crítico y bajo
- Buscador + filtro por estado + filtro por categoría
- Grid de tarjetas con imagen, nombre, categoría, stock, barra de progreso, precio
- Sin botones de editar/eliminar (solo lectura)

---

### `empleado_inventario.php`
Registro de movimientos de inventario (misma funcionalidad que admin).

**Carga:** `Inventario`, `Producto`

**Muestra:**
- 4 tarjetas de resumen
- Tabla de últimos 100 movimientos con buscador
- Modal "Registrar Movimiento" idéntico al del admin

---

### `empleado_reportes.php`
Reportes accesibles para empleados.

**Carga:** `Reporte`, `Inventario`

**Muestra:**
- Selector de año
- 4 tarjetas: productos, unidades, stock bajo, valor inventario
- Gráfico de barras: ventas por mes
- Ranking: top 10 productos
- Alertas de stock bajo (grid de tarjetas)
- Tabla: movimientos recientes (últimos 20)

---

## Panel Cliente — `views/dashboard/`

### `cliente_dashboard.php`
Dashboard básico para clientes registrados.

**Muestra:**
- Avatar con inicial del nombre (animación flotante)
- Card con datos del usuario y badge "Cliente Activo"
- 3 mini-stats: pedidos, favoritos, puntos (todos en 0, funcionalidad futura)
- Botón "Ir a la Tienda" → `public/index.php`

---

## Layouts — `views/layouts/`

| Archivo | Descripción |
|---------|-------------|
| `navbar_admin.php` | Sidebar fijo del panel admin con logo, navegación de 8 módulos, avatar del usuario y botón logout. Incluye topbar colapsable para móvil |
| `navbar_empleado.php` | Sidebar del panel empleado con 4 módulos (Inicio, Productos, Inventario, Reportes). Mismo diseño que admin pero con colores azules |
| `footer_admin.php` | Cierra el HTML del panel admin. Contiene el bloque de SweetAlert2 que lee `$_SESSION['alert']` |
| `footer_empleado.php` | Cierra el HTML del panel empleado. Mismo bloque de alertas con color azul |

---

## Carrito dinámico — JavaScript en `admin_ventas.php`

El modal de nueva venta implementa un carrito completamente en JavaScript (sin recargar la página):

### Estado del carrito
```javascript
const carrito = {};
// Estructura: { id_producto: { nombre, precio, cantidad, stock } }
```

### Funciones principales

| Función | Descripción |
|---------|-------------|
| `agregarAlCarrito(id, nombre, precio, stock, cantInput)` | Agrega o suma cantidad al carrito. Valida que `yaEnCarrito + cant <= stock`. Resetea el input a 1 y da feedback visual en el botón |
| `renderCarrito()` | Renderiza los ítems del carrito en el panel derecho. Alterna entre `#carritoItems` (con ítems) y `#carritoVacio` (sin ítems) usando `style.display`. Calcula el total y habilita/deshabilita el botón de registrar |
| `cambiarCantidad(id, delta)` | Incrementa o decrementa la cantidad de un ítem. Si llega a 0, elimina el ítem |
| `setCantidad(id, valor)` | Establece la cantidad directamente desde el input editable del carrito |
| `eliminarDelCarrito(id)` | Elimina un ítem del carrito con `delete carrito[id]` |
| `vaciarCarrito()` | Vacía todo el carrito con confirmación SweetAlert2 |
| `stepQty(inputId, delta, maxStock)` | Controla el input de cantidad en la lista de productos (panel izquierdo) |
| `prepararEnvio()` | Serializa el carrito a JSON y lo pone en `#inputItems` antes del submit del formulario |
| `cerrarModalVenta()` | Cierra el modal, limpia el carrito, resetea el buscador y todos los inputs de cantidad a 1 |
| `filtrarProductosVenta()` | Filtra la lista de productos por nombre y categoría en tiempo real. Muestra/oculta `#sinResultados` |
| `verDetalle(id)` | Abre el modal de detalle y carga los datos de una venta vía `fetch()` AJAX |

### Flujo del carrito

```
[Panel izquierdo]                    [Panel derecho]
Lista de productos                   Carrito
  │                                    │
  │ Usuario ajusta cantidad             │
  │ con − / input / +                  │
  │                                    │
  │ Clic "Agregar"                      │
  │──────────────────────────────────► agregarAlCarrito()
  │                                    │
  │                                    ▼
  │                                  renderCarrito()
  │                                    │ Muestra ítems
  │                                    │ Calcula total
  │                                    │ Habilita botón
  │                                    │
  │                              [Botón "Registrar Venta"]
  │                                    │
  │                              prepararEnvio()
  │                                    │ JSON.stringify(carrito)
  │                                    │ → input#inputItems
  │                                    │
  │                              POST → AdminVentaController
```
