# Controladores — SuperFresco

Cada controlador verifica la sesión y el rol **al inicio del archivo** (antes de definir la clase). Si el usuario no tiene permisos, redirige al login inmediatamente.

---

## `controllers/AuthController.php`

**Acceso:** Público

Maneja el inicio y cierre de sesión.

### `login()` — POST

1. Valida que el método sea POST y que los campos no estén vacíos
2. Valida formato de email con `filter_var(FILTER_VALIDATE_EMAIL)`
3. Busca el usuario activo en BD con `Usuario::obtenerPorEmail()`
4. Verifica la contraseña con `password_verify()`. Incluye compatibilidad con texto plano y MD5 (BD legada)
5. Regenera el ID de sesión con `session_regenerate_id(true)` — previene session fixation
6. Guarda datos en `$_SESSION['usuario']`
7. Redirige según el rol:
   - `administrador` → `admin_dashboard.php`
   - `empleado` → `empleado_dashboard.php`
   - `cliente` → `cliente_dashboard.php`

### `logout()` — GET

Destruye la sesión completamente (`session_unset()` + `session_destroy()`) y redirige al login.

**Enrutador:**
```
?accion=logout  → logout()
(default)       → login()
```

---

## `controllers/UsuarioController.php`

**Acceso:** Público — registro de nuevos usuarios (rol `cliente` por defecto)

### `registrar()` — POST

1. Valida campos obligatorios: nombres, apellidos, email, password, confirmar_password
2. Valida formato de email con `FILTER_VALIDATE_EMAIL`
3. Valida que las contraseñas coincidan
4. Valida longitud mínima de contraseña (6 caracteres)
5. Verifica que el correo no esté duplicado con `existeCorreo()`
6. Hashea la contraseña con `password_hash(..., PASSWORD_DEFAULT)`
7. Llama a `Usuario::registrar()` y redirige con alerta de éxito o error

---

## `controllers/AdminUsuarioController.php`

**Acceso:** Solo `administrador`

| Acción (`?accion=`) | Método HTTP | Descripción |
|---------------------|-------------|-------------|
| `crear` | POST | Valida campos, verifica duplicado de correo, hashea contraseña y crea el usuario |
| `editar` | POST | Actualiza datos. Solo actualiza la contraseña si se envía una nueva |
| `toggleEstado` | GET | Invierte el estado activo/inactivo del usuario |
| `eliminar` | GET | Elimina el usuario de la BD |

**Validaciones en `crear()`:**
- Campos obligatorios: nombres, apellidos, email, password
- Formato de email válido
- Correo no duplicado

**Validaciones en `editar()`:**
- Campos obligatorios: id_usuario, nombres, apellidos
- Contraseña solo se actualiza si `$_POST['password']` no está vacío

---

## `controllers/AdminProductoController.php`

**Acceso:** Solo `administrador`

| Acción | Método HTTP | Descripción |
|--------|-------------|-------------|
| `crear` | POST | Valida campos obligatorios, procesa imagen si se subió, crea el producto |
| `editar` | POST | Actualiza el producto. Si se sube nueva imagen, elimina la anterior del servidor |
| `eliminarImagen` | GET | Borra el archivo físico y pone `imagen=NULL` en BD |
| `toggleEstado` | GET | Activa o desactiva el producto |
| `eliminar` | GET | Borra el archivo de imagen físico y elimina el producto de la BD |

### Helper privado `procesarImagen(array $file): array`

Valida y guarda imágenes de productos de forma segura:

```
1. Verifica $file['error'] === UPLOAD_ERR_OK
2. Verifica tamaño <= 3 MB (3 * 1024 * 1024 bytes)
3. Verifica tipo MIME real con finfo_file() — NO solo la extensión declarada
   Permitidos: image/jpeg, image/png, image/webp, image/gif
4. Verifica extensión en lista blanca: jpg, jpeg, png, webp, gif
5. Crea directorio uploads/productos/ si no existe (mkdir 0755)
6. Genera nombre único: uniqid('prod_', true) . '.' . $ext
7. move_uploaded_file($tmp, $destino)
8. Retorna ['ok'=>true, 'ruta'=>'uploads/productos/prod_xxx.jpg']
   o       ['ok'=>false, 'error'=>'Mensaje de error']
```

**Constantes de configuración:**
```php
const UPLOAD_DIR    = __DIR__ . '/../uploads/productos/';
const MAX_SIZE      = 3 * 1024 * 1024;   // 3 MB
const TIPOS_VALIDOS = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const EXTS_VALIDAS  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
```

---

## `controllers/AdminCategoriaController.php`

**Acceso:** Solo `administrador`

| Acción | Método HTTP | Descripción |
|--------|-------------|-------------|
| `crear` | POST | Valida nombre obligatorio y crea la categoría |
| `editar` | POST | Actualiza nombre y descripción |
| `eliminar` | GET | Elimina la categoría (falla si tiene productos asociados) |

---

## `controllers/AdminProveedorController.php`

**Acceso:** Solo `administrador`

| Acción | Método HTTP | Descripción |
|--------|-------------|-------------|
| `crear` | POST | Valida nombre obligatorio y crea el proveedor |
| `editar` | POST | Actualiza todos los datos del proveedor |
| `toggleEstado` | GET | Activa o desactiva el proveedor |
| `eliminar` | GET | Elimina el proveedor (falla si tiene productos o compras) |

---

## `controllers/AdminVentaController.php`

**Acceso:** `administrador` y `empleado`

| Acción | Método HTTP | Descripción |
|--------|-------------|-------------|
| `listar` | GET | Carga ventas, resumen y lista de productos; renderiza `admin_ventas.php` |
| `registrar` | POST | Recibe ítems del carrito como JSON, los valida y llama a `Venta::registrar()` |
| `cancelar` | GET | Cancela una venta por ID y devuelve el stock |
| `detalle` | GET | **Endpoint JSON**: retorna cabecera + ítems de una venta (usado por el modal AJAX) |

**Formato del carrito (JSON en `$_POST['items']`):**
```json
[
  { "id_producto": 1, "cantidad": 2, "precio_unitario": 2800.00 },
  { "id_producto": 3, "cantidad": 1, "precio_unitario": 6500.00 }
]
```

**Validaciones en `registrar()`:**
- Decodifica JSON y verifica que sea un array no vacío
- Por cada ítem: `id > 0`, `cantidad > 0`, `precio > 0`
- Delega la validación de stock a `Venta::registrar()` (transacción)

**Endpoint `detalle` (AJAX):**
```
GET /controllers/AdminVentaController.php?accion=detalle&id=5
Content-Type: application/json

Response:
{
  "venta": { "id_venta": 5, "fecha_venta": "...", "total": 9300, ... },
  "detalles": [
    { "producto_nombre": "Leche Entera", "cantidad": 2, "precio": 2800, "subtotal": 5600 },
    ...
  ]
}
```

---

## `controllers/AdminInventarioController.php`

**Acceso:** `administrador` y `empleado`

| Acción | Método HTTP | Descripción |
|--------|-------------|-------------|
| `registrar` | POST | Valida tipo y cantidad > 0, llama a `Inventario::registrarMovimiento()`, muestra stock anterior y nuevo |
| `stock_producto` | GET | **Endpoint AJAX JSON**: retorna stock actual del producto |

**Endpoint AJAX:**
```
GET /controllers/AdminInventarioController.php?accion=stock_producto&id=3
Content-Type: application/json

Response:
{ "id_producto": 3, "nombre": "Leche Entera (1L)", "stock_actual": 78, "stock_minimo": 20, ... }
```

Redirige a la vista de admin o empleado según el rol del usuario en sesión.

---

## `controllers/AdminReportesController.php`

**Acceso:** Solo `administrador`

No tiene acciones POST. Actúa como **proveedor de datos** que la vista incluye directamente. Instancia el modelo `Reporte` y expone 6 variables:

| Variable PHP | Contenido |
|-------------|-----------|
| `$resumen` | Tarjetas de resumen general (usuarios, productos, ventas, compras) |
| `$ventasMes` | Datos para gráfico de barras por mes del año seleccionado |
| `$topProductos` | Top 10 productos más vendidos |
| `$stockBajo` | Productos con stock bajo o agotado |
| `$ventasRecientes` | Últimas 20 ventas |
| `$comprasProv` | Compras agrupadas por proveedor |

Estas variables se serializan a JavaScript con `json_encode()` para la generación del PDF.

---

## `controllers/RecuperarController.php`

**Acceso:** Público

Flujo completo de recuperación de contraseña en 4 pasos:

| Paso | Acción (`?accion=`) | Método HTTP | Descripción |
|------|---------------------|-------------|-------------|
| 1 | `solicitud` | GET | Muestra el formulario donde el usuario ingresa su correo |
| 2 | `enviar` | POST | Valida el correo, invalida tokens anteriores, genera token hex de 64 chars con `bin2hex(random_bytes(32))`, lo guarda con expiración de 1 hora. En entorno local muestra el enlace directamente en pantalla |
| 3 | `reset` | GET | Valida que el token exista, no esté usado (`usado=0`) y no haya expirado (`expira_en > NOW()`). Muestra formulario de nueva contraseña |
| 4 | `guardar` | POST | Valida contraseñas (mínimo 6 chars, coincidencia), actualiza hash con `PASSWORD_BCRYPT`, marca token como `usado=1` |

**Seguridad anti-enumeración:** Si el correo no existe, el sistema muestra el mismo mensaje de éxito que si existiera, para no revelar qué correos están registrados.

> En producción, el paso 2 debería enviar el enlace por email (SMTP). Actualmente lo muestra en pantalla para entorno local.

---

## `controllers/AdminAsignacionController.php`

> ⚠️ **Código heredado** de un sistema educativo anterior. Gestiona asignaciones de docentes a materias/cursos. No está integrado con el flujo del supermercado. Puede ignorarse.

---

## `controllers/EmpleadoController.php`

> ⚠️ **Código heredado** del sistema educativo. Contiene `DocenteController` que consulta asignaciones de docentes. No está activo en el flujo del supermercado. Puede ignorarse.
