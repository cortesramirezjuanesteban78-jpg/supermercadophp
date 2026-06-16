# Flujos del Sistema — SuperFresco

---

## Flujo 1: Autenticación (Login)

```
[login.php]
    │  POST email + password
    ▼
AuthController::login()
    │
    ├─ Valida campos no vacíos
    ├─ Valida formato email (FILTER_VALIDATE_EMAIL)
    │
    ├─ Usuario::obtenerPorEmail(email)
    │       └─ SELECT * FROM usuarios WHERE email=? AND estado=1
    │
    ├─ Si no existe → $_SESSION['alert'] = error → redirect login
    │
    ├─ password_verify(password, hash)
    │       Compatibilidad: bcrypt | texto plano | MD5
    │
    ├─ Si falla → $_SESSION['alert'] = error → redirect login
    │
    ├─ session_regenerate_id(true)  ← previene session fixation
    ├─ $_SESSION['usuario'] = [id, nombres, apellidos, email, rol]
    │
    └─ Redirige según rol:
           administrador → admin_dashboard.php
           empleado      → empleado_dashboard.php
           cliente       → cliente_dashboard.php
```

---

## Flujo 2: Registro de Usuario

```
[registre.php]
    │  POST nombres, apellidos, email, password, confirmar_password, telefono
    ▼
UsuarioController::registrar()
    │
    ├─ Valida campos obligatorios
    ├─ Valida formato email
    ├─ Valida que passwords coincidan
    ├─ Valida longitud >= 6 caracteres
    ├─ Usuario::existeCorreo(email) → si existe → error
    │
    ├─ password_hash(password, PASSWORD_DEFAULT)
    ├─ Usuario::registrar($datos)  [rol='cliente' fijo]
    │
    └─ Éxito → SweetAlert2 redirige a login.php
       Error  → SweetAlert2 muestra el error
```

---

## Flujo 3: Registro de Venta (el más complejo)

```
[admin_ventas.php — Modal Nueva Venta]
    │
    │  Usuario busca productos en el catálogo (panel izquierdo)
    │  Ajusta cantidades con − / input / +
    │  Clic "Agregar" → agregarAlCarrito()
    │  carrito{} se actualiza en memoria JS
    │  renderCarrito() muestra ítems en panel derecho
    │
    │  Usuario selecciona método de pago (opcional: ID cliente)
    │  Clic "Registrar Venta"
    │
    ├─ prepararEnvio()
    │       JSON.stringify(carrito) → input#inputItems
    │
    ▼
POST → AdminVentaController::registrar()
    │
    ├─ Decodifica JSON de ítems
    ├─ Valida que no esté vacío
    ├─ Limpia cada ítem: id > 0, cantidad > 0, precio > 0
    │
    ▼
Venta::registrar($cabecera, $items)
    │
    ├─ beginTransaction()
    │
    ├─ [1] Por cada producto:
    │       SELECT nombre, stock_actual FROM productos
    │       WHERE id_producto = :id AND estado = 1 FOR UPDATE
    │       Si stock < cantidad → acumula error
    │
    ├─ Si hay errores → rollBack()
    │       return ['ok'=>false, 'error'=>'«Leche»: stock 5, solicitado 10']
    │
    ├─ [2] Calcula total = Σ(precio_unitario × cantidad)
    │
    ├─ [3] INSERT INTO ventas
    │       (id_usuario, id_cliente, fecha_venta, metodo_pago, estado='completada', total)
    │       → obtiene id_venta
    │
    ├─ [4] Por cada ítem:
    │       INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio, subtotal)
    │       UPDATE productos SET stock_actual = stock_actual - cantidad
    │       INSERT INTO movimientos_inventario (tipo='salida', obs='Venta #X')
    │
    └─ commit()
           return ['ok'=>true, 'id_venta'=>X, 'total'=>Y]
                │
                ▼
        $_SESSION['alert'] = "✅ Venta #X registrada — Total: $Y"
        Redirect → admin_ventas.php
```

---

## Flujo 4: Cancelación de Venta

```
[admin_ventas.php — Botón cancelar]
    │  GET ?accion=cancelar&id=X
    │  confirm() en el navegador
    ▼
AdminVentaController::cancelar()
    │
    ▼
Venta::cancelar($id_venta, $id_usuario)
    │
    ├─ beginTransaction()
    ├─ Obtiene venta → verifica que no esté ya cancelada
    ├─ Obtiene detalles (ítems de la venta)
    │
    ├─ Por cada ítem:
    │       UPDATE productos SET stock_actual = stock_actual + cantidad
    │       INSERT INTO movimientos_inventario
    │           (tipo='entrada', obs='Cancelación venta #X')
    │
    ├─ UPDATE ventas SET estado = 'cancelada'
    └─ commit()
           $_SESSION['alert'] = "Venta #X cancelada. Stock devuelto."
```

---

## Flujo 5: Movimiento de Inventario Manual

```
[admin_inventario.php o empleado_inventario.php — Modal]
    │  POST id_producto, tipo_movimiento, cantidad, observacion
    ▼
AdminInventarioController::registrarMovimiento()
    │
    ├─ Valida tipo ∈ {entrada, salida, ajuste}
    ├─ Valida cantidad > 0
    │
    ▼
Inventario::registrarMovimiento($datos)
    │
    ├─ beginTransaction()
    ├─ SELECT stock_actual, nombre FROM productos FOR UPDATE
    │
    ├─ Si tipo='salida' y stock < cantidad:
    │       rollBack()
    │       return "Stock insuficiente. Stock actual: X uds."
    │
    ├─ Calcula nuevo stock:
    │       entrada → stock + cantidad
    │       salida  → stock - cantidad
    │       ajuste  → cantidad (reemplaza)
    │
    ├─ INSERT INTO movimientos_inventario
    ├─ UPDATE productos SET stock_actual = nuevo_stock
    └─ commit()
           return ['ok'=>true, 'stock_anterior'=>X, 'stock_nuevo'=>Y, 'nombre'=>'...']
                │
                ▼
        $_SESSION['alert'] = "📦 Movimiento registrado — Leche: 80 → 95 uds."
```

---

## Flujo 6: Recuperación de Contraseña

```
[Paso 1] recuperar_solicitud.php
    │  POST email
    ▼
RecuperarController::procesarSolicitud()
    │
    ├─ Valida formato email
    ├─ Usuario::existeCorreo(email)
    │       Si no existe → mensaje genérico (anti-enumeración)
    │
    ├─ UPDATE password_resets SET usado=1 WHERE email=? AND usado=0
    │       (invalida tokens anteriores)
    │
    ├─ token = bin2hex(random_bytes(32))  → 64 chars hex
    ├─ expira_en = NOW() + 1 hora
    ├─ INSERT INTO password_resets (email, token, expira_en)
    │
    └─ $_SESSION['reset_link'] = enlace completo
       Redirect → recuperar_solicitud.php?enviado=1
       (muestra el enlace en pantalla — entorno local)

[Paso 2] recuperar_reset.php?token=XXX
    │  GET token
    ▼
RecuperarController::mostrarReset()
    │
    ├─ SELECT * FROM password_resets
    │   WHERE token=? AND usado=0 AND expira_en > NOW()
    │
    ├─ Si inválido/expirado → error → redirect solicitud
    └─ Muestra formulario nueva contraseña

[Paso 3] POST nueva contraseña
    ▼
RecuperarController::procesarReset()
    │
    ├─ Valida longitud >= 6 y coincidencia
    ├─ Valida token nuevamente (doble verificación)
    │
    ├─ UPDATE usuarios SET password_hash = bcrypt(nueva_password)
    │   WHERE email = reset.email
    │
    ├─ UPDATE password_resets SET usado=1 WHERE token=?
    └─ Redirect → login.php con alerta de éxito
```

---

## Flujo 7: Subida de imagen de producto

```
[admin_productos.php — Modal crear/editar o botón cámara]
    │  $_FILES['imagen']
    ▼
AdminProductoController::procesarImagen($file)
    │
    ├─ Verifica $file['error'] === UPLOAD_ERR_OK
    ├─ Verifica $file['size'] <= 3 MB
    │
    ├─ finfo_open(FILEINFO_MIME_TYPE)
    │   finfo_file($tmp_name) → MIME real
    │   Permitidos: image/jpeg, image/png, image/webp, image/gif
    │
    ├─ Verifica extensión en lista blanca
    │
    ├─ mkdir(uploads/productos/, 0755) si no existe
    ├─ $nombre = uniqid('prod_', true) . '.' . $ext
    ├─ move_uploaded_file($tmp, uploads/productos/$nombre)
    │
    └─ return ['ok'=>true, 'ruta'=>'uploads/productos/prod_xxx.jpg']

Si editar y había imagen anterior:
    @unlink(UPLOAD_DIR . basename($imagenAnterior))
```

---

## Flujo 8: Generación de PDF de reportes

```
[admin_reportes.php — Botón "Descargar PDF"]
    │
    │  PHP serializa datos a JS:
    │  const reporteData = {
    │      resumen, ventasMes, topProductos,
    │      stockBajo, ventasRecientes, comprasProv,
    │      gananciasPerd, totalIngresos, totalEgresos, gananciaNeta  ← nuevo
    │  };
    │
    ▼
descargarReportePDF() — JavaScript con jsPDF + jsPDF-AutoTable
    │
    ├─ new jsPDF({ orientation:'portrait', format:'a4' })
    ├─ Encabezado verde con nombre y fecha
    ├─ autoTable() → Resumen general
    ├─ autoTable() → Ganancias y Pérdidas  ← nuevo (después del resumen)
    │       Filas en rojo/verde según ganancia individual
    │       Fila de totales con fondo verde o rojo según resultado del año
    ├─ autoTable() → Ventas por mes
    ├─ Si y > 220mm → addPage()
    ├─ autoTable() → Top 10 productos
    ├─ autoTable() → Stock bajo (stock=0 en rojo)
    ├─ autoTable() → Compras por proveedor
    ├─ addPage() → autoTable() → Ventas recientes
    │
    ├─ Pie de página en TODAS las páginas:
    │   "SuperFresco — Reporte 2026 | Página X de Y"
    │
    └─ doc.save('reporte_superfresco_2026.pdf')
       → Descarga automática en el navegador
```

---

## Flujo 9: Cálculo automático de Ganancias y Pérdidas *(nuevo)*

```
[admin_reportes.php — al cargar la página]
    │
    │  $gananciasPerd = $reporte->gananciasYPerdidas($anio)
    │
    ▼
Reporte::gananciasYPerdidas($anio)
    │
    ├─ Consulta 1: ventas por mes del año
    │       SELECT MONTH(fecha_venta), MONTHNAME, SUM(total) AS ingresos
    │       FROM ventas WHERE YEAR=:anio AND estado!='cancelada'
    │       GROUP BY MONTH
    │
    ├─ Consulta 2: compras por mes del año
    │       SELECT MONTH(fecha_compra), SUM(total) AS egresos
    │       FROM compras WHERE YEAR=:anio AND estado!='cancelada'
    │       GROUP BY MONTH
    │
    ├─ Indexa egresos por número de mes
    ├─ Une ambos conjuntos (todos los meses con actividad)
    ├─ Ordena por mes ASC
    │
    ├─ Por cada mes:
    │       ganancia  = ingresos - egresos
    │       acumulado += ganancia  (progresivo)
    │
    └─ Retorna array de filas con:
           [mes, mes_nombre, ingresos, egresos, ganancia, acumulado]

    ▼
Vista admin_reportes.php calcula totales:
    $totalIngresos = array_sum(array_column($gananciasPerd, 'ingresos'))
    $totalEgresos  = array_sum(array_column($gananciasPerd, 'egresos'))
    $gananciaNeta  = $totalIngresos - $totalEgresos

    ▼
Tabla HTML muestra:
    ├─ Por cada mes: ingresos (verde), egresos (rojo), ganancia/pérdida (↑↓), acumulado, mini-barra
    ├─ Filas con pérdida → fondo rojo suave
    └─ Fila de totales → fondo verde si $gananciaNeta >= 0, rojo si negativo
```
