# Especificación de Requisitos — SuperFresco

---

## Requisitos Funcionales

### RF-01 — Autenticación y Sesiones

| ID | Requisito |
|----|-----------|
| RF-01.1 | El sistema permite iniciar sesión con correo electrónico y contraseña |
| RF-01.2 | Las contraseñas se almacenan con hash bcrypt (`PASSWORD_DEFAULT`), nunca en texto plano |
| RF-01.3 | Tras el login exitoso, el sistema redirige al dashboard según el rol del usuario |
| RF-01.4 | El sistema regenera el ID de sesión tras el login (`session_regenerate_id(true)`) para prevenir session fixation |
| RF-01.5 | El sistema destruye completamente la sesión al cerrar sesión |
| RF-01.6 | El sistema valida formato de correo con `FILTER_VALIDATE_EMAIL` |
| RF-01.7 | Cada controlador y vista protegida verifica sesión activa y rol antes de ejecutar cualquier acción |
| RF-01.8 | El sistema es compatible con contraseñas antiguas en texto plano y MD5 (migración de BD legada) |

### RF-02 — Recuperación de Contraseña

| ID | Requisito |
|----|-----------|
| RF-02.1 | El usuario puede solicitar recuperación ingresando su correo registrado |
| RF-02.2 | El sistema genera un token hex de 64 caracteres con `bin2hex(random_bytes(32))` |
| RF-02.3 | El token tiene expiración de 1 hora desde su creación |
| RF-02.4 | Los tokens anteriores del mismo correo se invalidan al generar uno nuevo |
| RF-02.5 | El token solo puede usarse una vez (se marca `usado=1` tras el uso) |
| RF-02.6 | La nueva contraseña debe tener mínimo 6 caracteres y confirmarse |
| RF-02.7 | Si el correo no existe, el sistema muestra un mensaje genérico (seguridad anti-enumeración) |

### RF-03 — Gestión de Usuarios (Admin)

| ID | Requisito |
|----|-----------|
| RF-03.1 | El administrador puede crear usuarios con rol: `administrador`, `empleado` o `cliente` |
| RF-03.2 | El sistema valida que el correo no esté duplicado antes de crear |
| RF-03.3 | El administrador puede editar nombre, apellido, teléfono, rol y contraseña |
| RF-03.4 | La contraseña solo se actualiza si se envía una nueva (campo opcional en edición) |
| RF-03.5 | El administrador puede activar o desactivar usuarios (toggle estado 0/1) |
| RF-03.6 | El administrador puede eliminar usuarios |

### RF-04 — Gestión de Categorías (Admin)

| ID | Requisito |
|----|-----------|
| RF-04.1 | El administrador puede crear, editar y eliminar categorías |
| RF-04.2 | No se puede eliminar una categoría con productos asociados (FK constraint MySQL) |

### RF-05 — Gestión de Productos (Admin)

| ID | Requisito |
|----|-----------|
| RF-05.1 | El administrador puede crear productos con: código, nombre, descripción, precio, stock actual, stock mínimo, categoría, proveedor e imagen |
| RF-05.2 | La imagen se valida por tipo MIME real con `finfo_file()` (no solo extensión) |
| RF-05.3 | Tipos de imagen permitidos: JPG, PNG, WEBP, GIF. Tamaño máximo: 3 MB |
| RF-05.4 | Las imágenes se guardan en `uploads/productos/` con nombre único generado por `uniqid('prod_', true)` |
| RF-05.5 | El administrador puede editar productos y reemplazar su imagen (la anterior se elimina del servidor) |
| RF-05.6 | El administrador puede eliminar solo la imagen sin eliminar el producto |
| RF-05.7 | El administrador puede activar o desactivar productos |
| RF-05.8 | No se puede eliminar un producto con ventas o movimientos asociados (FK constraint) |
| RF-05.9 | El sistema muestra alertas automáticas con SweetAlert2 al cargar la vista si hay productos agotados o con stock bajo |

### RF-06 — Control de Inventario

| ID | Requisito |
|----|-----------|
| RF-06.1 | El sistema registra movimientos de tipo: `entrada`, `salida` o `ajuste` |
| RF-06.2 | Cada movimiento actualiza el `stock_actual` del producto en la misma transacción PDO |
| RF-06.3 | No se permite una salida si el stock disponible es menor a la cantidad solicitada |
| RF-06.4 | El ajuste reemplaza el stock directamente con el valor indicado |
| RF-06.5 | Cada movimiento registra: producto, usuario, tipo, cantidad, fecha y observación |
| RF-06.6 | El sistema expone un endpoint AJAX (`?accion=stock_producto&id=X`) que retorna JSON con el stock actual |
| RF-06.7 | El modal de inventario muestra un preview del stock resultante antes de confirmar |
| RF-06.8 | Accesible por administrador y empleado |

### RF-07 — Registro de Ventas

| ID | Requisito |
|----|-----------|
| RF-07.1 | El sistema permite registrar ventas con múltiples productos mediante carrito dinámico JavaScript |
| RF-07.2 | El carrito permite ajustar cantidades con botones −/+ o input editable directamente |
| RF-07.3 | El carrito valida en tiempo real que la cantidad no supere el stock disponible |
| RF-07.4 | Antes de confirmar, el servidor valida el stock de todos los productos con `FOR UPDATE` |
| RF-07.5 | Si algún producto no tiene stock suficiente, la venta completa se rechaza (rollback) |
| RF-07.6 | Al confirmar: se inserta cabecera, detalles, se descuenta stock y se registra movimiento de salida por cada producto |
| RF-07.7 | Todo el proceso ocurre en una transacción PDO atómica |
| RF-07.8 | El administrador puede cancelar una venta, devolviendo el stock y registrando entradas en inventario |
| RF-07.9 | El sistema expone un endpoint JSON (`?accion=detalle&id=X`) para el modal de detalle |
| RF-07.10 | Métodos de pago soportados: efectivo, tarjeta, transferencia, nequi |

### RF-08 — Gestión de Proveedores (Admin)

| ID | Requisito |
|----|-----------|
| RF-08.1 | El administrador puede crear, editar, activar/desactivar y eliminar proveedores |
| RF-08.2 | No se puede eliminar un proveedor con productos o compras asociadas |

### RF-09 — Reportes (Admin)

| ID | Requisito |
|----|-----------|
| RF-09.1 | Resumen general: total usuarios, productos, categorías, proveedores, ventas e ingresos |
| RF-09.2 | Ventas agrupadas por mes para un año seleccionable (últimos 5 años) |
| RF-09.3 | Top 10 productos más vendidos por cantidad e ingresos generados |
| RF-09.4 | Lista de productos con stock igual o menor al stock mínimo |
| RF-09.5 | Las 20 ventas más recientes con cajero y cliente |
| RF-09.6 | Compras agrupadas por proveedor con monto total |
| RF-09.7 | Descarga del reporte completo en PDF generado en el navegador (jsPDF) |

---

## Requisitos No Funcionales

### RNF-01 — Seguridad

| ID | Requisito |
|----|-----------|
| RNF-01.1 | Contraseñas almacenadas con bcrypt, nunca en texto plano ni MD5 |
| RNF-01.2 | Todas las queries usan PDO con parámetros preparados (prevención SQL Injection) |
| RNF-01.3 | Validación de tipo MIME real en uploads con `finfo_file()` (prevención file upload attacks) |
| RNF-01.4 | Nombres de archivo generados con `uniqid` (prevención path traversal y colisiones) |
| RNF-01.5 | Verificación de sesión y rol en cada controlador antes de ejecutar cualquier acción |
| RNF-01.6 | Tokens de recuperación de un solo uso con expiración de 1 hora |
| RNF-01.7 | Salidas HTML escapadas con `htmlspecialchars` (prevención XSS) |
| RNF-01.8 | Regeneración de ID de sesión tras login exitoso (prevención session fixation) |

### RNF-02 — Integridad de Datos

| ID | Requisito |
|----|-----------|
| RNF-02.1 | Operaciones de venta e inventario usan transacciones PDO con rollback automático ante cualquier error |
| RNF-02.2 | Foreign Keys definidas con `ON DELETE SET NULL` o `CASCADE` según la entidad |
| RNF-02.3 | El stock nunca puede quedar negativo (validación en modelo antes de la transacción) |
| RNF-02.4 | Bloqueo con `FOR UPDATE` en validación de stock durante ventas (prevención de race conditions) |

### RNF-03 — Usabilidad

| ID | Requisito |
|----|-----------|
| RNF-03.1 | Interfaz responsiva con Tailwind CSS (sidebar colapsable en móvil) |
| RNF-03.2 | Alertas visuales con SweetAlert2 para confirmaciones, éxitos y errores |
| RNF-03.3 | Feedback inmediato mediante `$_SESSION['alert']` persistente entre redirecciones (Post-Redirect-Get) |
| RNF-03.4 | Indicadores visuales de estado de stock (ok / bajo / agotado) con colores diferenciados |
| RNF-03.5 | Buscadores en tiempo real en todas las tablas y listas |
| RNF-03.6 | Preview del resultado estimado antes de confirmar un movimiento de inventario |

### RNF-04 — Rendimiento

| ID | Requisito |
|----|-----------|
| RNF-04.1 | Índices en columnas de búsqueda frecuente: `email`, `codigo`, `fecha_venta`, `estado`, `tipo_movimiento` |
| RNF-04.2 | Paginación en listado de ventas (límite configurable, por defecto 100 registros) |
| RNF-04.3 | Imágenes limitadas a 3 MB para no saturar el servidor |
| RNF-04.4 | Generación de PDF en el navegador (sin carga en el servidor) |

### RNF-05 — Compatibilidad

| ID | Requisito |
|----|-----------|
| RNF-05.1 | PHP 8.0 o superior (uso de `match`, tipos de retorno, `named arguments`) |
| RNF-05.2 | MySQL 5.7+ / MariaDB 10.3+ |
| RNF-05.3 | Navegadores modernos: Chrome, Firefox, Edge, Safari (últimas 2 versiones) |
| RNF-05.4 | Compatible con estructura de BD antigua (detección automática de columnas en `Usuario`) |

---

## Casos de Uso Detallados

### CU-01: Iniciar Sesión
| Campo | Detalle |
|-------|---------|
| Actor | Cualquier usuario registrado |
| Precondición | Usuario activo (`estado=1`) en la base de datos |
| Flujo normal | 1. Ingresa correo y contraseña → 2. Sistema valida formato → 3. Busca usuario activo → 4. Verifica hash bcrypt → 5. Regenera sesión → 6. Redirige según rol |
| Flujo alternativo | Credenciales incorrectas → mensaje de error → permanece en login |
| Postcondición | `$_SESSION['usuario']` contiene id, nombres, email y rol |

### CU-02: Registrar Venta
| Campo | Detalle |
|-------|---------|
| Actor | Administrador o Empleado |
| Precondición | Sesión activa, al menos un producto con stock disponible |
| Flujo normal | 1. Abre modal → 2. Busca y selecciona productos → 3. Ajusta cantidades → 4. Selecciona método de pago → 5. Confirma → 6. POST al servidor → 7. Valida stock con FOR UPDATE → 8. Inserta venta + detalles → 9. Descuenta stock → 10. Registra movimientos → 11. COMMIT |
| Flujo alternativo | Stock insuficiente → ROLLBACK → mensaje de error por producto |
| Postcondición | Venta registrada, stock actualizado, movimientos de inventario creados |

### CU-03: Registrar Movimiento de Inventario
| Campo | Detalle |
|-------|---------|
| Actor | Administrador o Empleado |
| Precondición | Sesión activa, producto existente y activo |
| Flujo normal | 1. Selecciona producto → 2. Ve stock actual → 3. Selecciona tipo → 4. Ingresa cantidad → 5. Ve preview del resultado → 6. Confirma → 7. Transacción: valida, inserta, actualiza stock → 8. COMMIT |
| Flujo alternativo | Salida con stock insuficiente → ROLLBACK → error descriptivo |
| Postcondición | Movimiento registrado, stock del producto actualizado |

### CU-04: Recuperar Contraseña
| Campo | Detalle |
|-------|---------|
| Actor | Cualquier usuario |
| Precondición | Correo registrado en el sistema |
| Flujo normal | 1. Ingresa correo → 2. Sistema invalida tokens anteriores → 3. Genera token hex 64 chars → 4. Guarda con expiración 1h → 5. Muestra enlace → 6. Usuario accede → 7. Ingresa nueva contraseña → 8. Sistema actualiza hash → 9. Marca token como usado → 10. Redirige a login |
| Flujo alternativo | Token expirado o ya usado → error → solicitar nuevo enlace |
| Postcondición | Contraseña actualizada con nuevo hash bcrypt, token invalidado |

### CU-05: Cancelar Venta
| Campo | Detalle |
|-------|---------|
| Actor | Administrador |
| Precondición | Venta en estado `completada` |
| Flujo normal | 1. Admin selecciona venta → 2. Confirma cancelación → 3. Sistema obtiene detalles → 4. Devuelve stock por cada producto → 5. Registra movimientos de entrada → 6. Actualiza estado venta a `cancelada` → 7. COMMIT |
| Flujo alternativo | Venta ya cancelada → error, no se procesa |
| Postcondición | Venta cancelada, stock devuelto, movimientos de entrada registrados |

### CU-06: Subir Imagen de Producto
| Campo | Detalle |
|-------|---------|
| Actor | Administrador |
| Precondición | Sesión activa como administrador |
| Flujo normal | 1. Selecciona imagen (drag&drop o clic) → 2. Preview en el cliente → 3. Envía formulario → 4. Servidor valida MIME real, tamaño, extensión → 5. Genera nombre único → 6. Mueve archivo a `uploads/productos/` → 7. Guarda ruta en BD |
| Flujo alternativo | Imagen > 3MB o tipo no permitido → error, no se guarda |
| Postcondición | Imagen guardada en servidor, ruta almacenada en `productos.imagen` |
