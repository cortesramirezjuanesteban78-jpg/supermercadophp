# Diagramas UML — SuperFresco

> Renderiza estos diagramas en:
> - https://www.plantuml.com/plantuml/uml/
> - https://mermaid.live

---

## 1. Diagrama de Casos de Uso

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle

actor "Administrador" as Admin
actor "Empleado"      as Emp
actor "Cliente"       as Cli
actor "Visitante"     as Guest

rectangle "SuperFresco" {
  usecase "Iniciar Sesión"           as UC_Login
  usecase "Cerrar Sesión"            as UC_Logout
  usecase "Recuperar Contraseña"     as UC_Recuperar
  usecase "Registrarse"              as UC_Registro
  usecase "Ver Landing Page"         as UC_Landing

  usecase "Gestionar Usuarios"       as UC_Usuarios
  usecase "Gestionar Categorías"     as UC_Cats
  usecase "Gestionar Productos"      as UC_Prods
  usecase "Subir Imagen Producto"    as UC_Img
  usecase "Gestionar Proveedores"    as UC_Provs

  usecase "Ver Inventario"           as UC_VerInv
  usecase "Registrar Movimiento"     as UC_Mov
  usecase "Consultar Stock (AJAX)"   as UC_Stock

  usecase "Registrar Venta"          as UC_Venta
  usecase "Cancelar Venta"           as UC_CancelVenta
  usecase "Ver Detalle Venta"        as UC_DetalleVenta

  usecase "Ver Reportes"             as UC_Reportes
  usecase "Descargar PDF"            as UC_PDF
  usecase "Ver Dashboard"            as UC_Dashboard
}

Guest  --> UC_Landing
Guest  --> UC_Login
Guest  --> UC_Recuperar
Guest  --> UC_Registro

Cli    --> UC_Login
Cli    --> UC_Logout
Cli    --> UC_Dashboard

Emp    --> UC_Login
Emp    --> UC_Logout
Emp    --> UC_Dashboard
Emp    --> UC_VerInv
Emp    --> UC_Mov
Emp    --> UC_Stock
Emp    --> UC_Venta
Emp    --> UC_Reportes

Admin  --> UC_Login
Admin  --> UC_Logout
Admin  --> UC_Dashboard
Admin  --> UC_Usuarios
Admin  --> UC_Cats
Admin  --> UC_Prods
Admin  --> UC_Provs
Admin  --> UC_VerInv
Admin  --> UC_Mov
Admin  --> UC_Venta
Admin  --> UC_CancelVenta
Admin  --> UC_DetalleVenta
Admin  --> UC_Reportes
Admin  --> UC_PDF

UC_Prods    ..> UC_Img     : <<extend>>
UC_Reportes ..> UC_PDF     : <<extend>>
@enduml
```

---

## 2. Diagrama de Clases

```plantuml
@startuml
skinparam classAttributeIconSize 0

class Database {
  - host : string
  - port : string
  - db_name : string
  - username : string
  - password : string
  + conn : PDO
  + conectar() : PDO
}

class Usuario {
  - conn : PDO
  - tabla : string
  - col_email : string
  - col_password : string
  - col_nombres : string
  - detectarColumnas() : void
  + obtenerPorEmail(email) : array|null
  + existeCorreo(email) : bool
  + registrar(datos) : bool|string
  + obtenerTodos() : array
  + actualizar(id, datos) : bool|string
  + cambiarEstado(id, estado) : bool|string
  + eliminar(id) : bool|string
}

class Producto {
  - conn : PDO
  - tabla : string
  + obtenerTodos() : array
  + obtenerPorId(id) : array|false
  + crear(datos) : int|string
  + actualizar(id, datos) : bool|string
  + actualizarImagen(id, ruta) : bool|string
  + eliminarImagen(id) : bool|string
  + toggleEstado(id, estado) : bool|string
  + eliminar(id) : bool|string
  + productosStockBajo() : array
}

class Categoria {
  - conn : PDO
  - tabla : string
  + obtenerTodas() : array
  + obtenerPorId(id) : array|false
  + crear(datos) : bool|string
  + actualizar(id, datos) : bool|string
  + eliminar(id) : bool|string
}

class Proveedor {
  - conn : PDO
  - tabla : string
  + obtenerTodos() : array
  + obtenerActivos() : array
  + obtenerPorId(id) : array|false
  + crear(datos) : bool|string
  + actualizar(id, datos) : bool|string
  + toggleEstado(id, estado) : bool|string
  + eliminar(id) : bool|string
}

class Venta {
  - conn : PDO
  + registrar(cabecera, items) : array
  + obtenerTodas(limite, offset) : array
  + obtenerDetalle(id_venta) : array
  + obtenerPorId(id_venta) : array|null
  + resumen() : array
  + cancelar(id_venta, id_usuario) : array
}

class Inventario {
  - conn : PDO
  - tabla : string
  + obtenerMovimientos(limite) : array
  + registrarMovimiento(datos) : array|string
  + resumenStock() : array
  + obtenerStockProducto(id) : array|false
  + obtenerProductosConStock() : array
}

class Reporte {
  - conn : PDO
  + resumenGeneral() : array
  + ventasPorMes(anio) : array
  + productosMasVendidos(limite) : array
  + stockBajo() : array
  + ventasRecientes(limite) : array
  + comprasPorProveedor() : array
}

class AuthController {
  + login() : void
  + logout() : void
}

class UsuarioController {
  + registrar() : void
}

class AdminUsuarioController {
  - usuarioModel : Usuario
  + crear() : void
  + editar() : void
  + toggleEstado() : void
  + eliminar() : void
}

class AdminProductoController {
  - productoModel : Producto
  + {static} UPLOAD_DIR : string
  + {static} MAX_SIZE : int
  + crear() : void
  + editar() : void
  + eliminarImagen() : void
  + toggleEstado() : void
  + eliminar() : void
  - procesarImagen(file) : array
}

class AdminCategoriaController {
  - categoriaModel : Categoria
  + crear() : void
  + editar() : void
  + eliminar() : void
}

class AdminProveedorController {
  - proveedorModel : Proveedor
  + crear() : void
  + editar() : void
  + toggleEstado() : void
  + eliminar() : void
}

class AdminVentaController {
  - ventaModel : Venta
  - db : PDO
  + listar() : void
  + registrar() : void
  + cancelar() : void
  + detalle() : void
}

class AdminInventarioController {
  - inventarioModel : Inventario
  - esAdmin : bool
  + registrarMovimiento() : void
  + stockProducto() : void
}

class AdminReportesController {
  + (sin acciones POST)
}

class RecuperarController {
  - db : PDO
  + mostrarSolicitud() : void
  + procesarSolicitud() : void
  + mostrarReset() : void
  + procesarReset() : void
}

Database <.. AuthController
Database <.. UsuarioController
Database <.. AdminUsuarioController
Database <.. AdminProductoController
Database <.. AdminCategoriaController
Database <.. AdminProveedorController
Database <.. AdminVentaController
Database <.. AdminInventarioController
Database <.. AdminReportesController
Database <.. RecuperarController

AuthController            --> Usuario
UsuarioController         --> Usuario
AdminUsuarioController    --> Usuario
AdminProductoController   --> Producto
AdminCategoriaController  --> Categoria
AdminProveedorController  --> Proveedor
AdminVentaController      --> Venta
AdminVentaController      --> Producto
AdminInventarioController --> Inventario
AdminReportesController   --> Reporte
RecuperarController       --> Usuario
@enduml
```

---

## 3. Diagrama de Secuencia — Registrar Venta

```plantuml
@startuml
actor Usuario
participant "admin_ventas.php\n(Vista JS)" as Vista
participant "AdminVentaController" as Ctrl
participant "Venta (Modelo)" as Model
database "MySQL" as DB

Usuario -> Vista : Agrega productos al carrito
Vista -> Vista : agregarAlCarrito() / renderCarrito()
Usuario -> Vista : Clic "Registrar Venta"
Vista -> Vista : prepararEnvio() → JSON items

Vista -> Ctrl : POST items[] (JSON)
Ctrl -> Ctrl : Decodifica y valida items
Ctrl -> Model : registrar(cabecera, items)

Model -> DB : BEGIN TRANSACTION
loop Por cada producto
  Model -> DB : SELECT stock_actual FOR UPDATE
  DB --> Model : stock disponible
  Model -> Model : Valida stock >= cantidad
end

alt Stock insuficiente
  Model -> DB : ROLLBACK
  Model --> Ctrl : ['ok'=>false, 'error'=>'...']
  Ctrl -> Vista : $_SESSION['alert'] = error
  Vista --> Usuario : SweetAlert2 — Error de stock
else Stock OK
  Model -> DB : INSERT INTO ventas
  DB --> Model : id_venta
  loop Por cada ítem
    Model -> DB : INSERT INTO detalle_ventas
    Model -> DB : UPDATE productos (stock - cant)
    Model -> DB : INSERT movimientos_inventario (salida)
  end
  Model -> DB : COMMIT
  Model --> Ctrl : ['ok'=>true, id_venta, total]
  Ctrl -> Vista : $_SESSION['alert'] = éxito
  Vista --> Usuario : SweetAlert2 — Venta #X registrada
end
@enduml
```

---

## 4. Diagrama de Secuencia — Autenticación

```plantuml
@startuml
actor Usuario
participant "login.php" as Vista
participant "AuthController" as Ctrl
participant "Usuario (Modelo)" as Model
database "MySQL" as DB

Usuario -> Vista : email + password
Vista -> Ctrl : POST

Ctrl -> Ctrl : Valida campos y formato email
Ctrl -> Model : obtenerPorEmail(email)
Model -> DB : SELECT * WHERE email=? AND estado=1
DB --> Model : fila | null

alt No encontrado
  Ctrl --> Vista : $_SESSION['alert'] = error
  Vista --> Usuario : "Usuario no encontrado"
else Encontrado
  Ctrl -> Ctrl : password_verify(password, hash)
  alt Contraseña incorrecta
    Ctrl --> Vista : $_SESSION['alert'] = error
    Vista --> Usuario : "Contraseña incorrecta"
  else Correcta
    Ctrl -> Ctrl : session_regenerate_id(true)
    Ctrl -> Ctrl : $_SESSION['usuario'] = [id, nombres, email, rol]
    alt rol = administrador
      Ctrl --> Vista : Location: admin_dashboard.php
    else rol = empleado
      Ctrl --> Vista : Location: empleado_dashboard.php
    else rol = cliente
      Ctrl --> Vista : Location: cliente_dashboard.php
    end
  end
end
@enduml
```

---

## 5. Diagrama Entidad-Relación

```plantuml
@startuml
entity "roles" {
  * id_rol : INT <<PK>>
  --
  nombre : VARCHAR(100)
  descripcion : VARCHAR(255)
}

entity "usuarios" {
  * id_usuario : INT <<PK>>
  --
  id_rol : INT <<FK>>
  nombres : VARCHAR(100)
  apellidos : VARCHAR(100)
  email : VARCHAR(150) <<UNIQUE>>
  password_hash : VARCHAR(255)
  rol : VARCHAR(50)
  estado : TINYINT(1)
  fecha_creacion : DATETIME
}

entity "password_resets" {
  * id : INT <<PK>>
  --
  email : VARCHAR(150)
  token : VARCHAR(64)
  expira_en : DATETIME
  usado : TINYINT(1)
}

entity "clientes" {
  * id_cliente : INT <<PK>>
  --
  nombre : VARCHAR(255)
  documento : VARCHAR(50)
  telefono : VARCHAR(30)
  correo : VARCHAR(150)
}

entity "categorias" {
  * id_categoria : INT <<PK>>
  --
  nombre : VARCHAR(255)
  descripcion : VARCHAR(255)
}

entity "proveedores" {
  * id_proveedor : INT <<PK>>
  --
  nombre : VARCHAR(255)
  documento : VARCHAR(50)
  estado : TINYINT(1)
}

entity "productos" {
  * id_producto : INT <<PK>>
  --
  id_categoria : INT <<FK>>
  id_proveedor : INT <<FK>>
  codigo : VARCHAR(50)
  nombre : VARCHAR(255)
  precio : DECIMAL(12,2)
  stock_actual : INT
  stock_minimo : INT
  imagen : VARCHAR(255)
  estado : TINYINT(1)
}

entity "ventas" {
  * id_venta : INT <<PK>>
  --
  id_usuario : INT <<FK>>
  id_cliente : INT <<FK>>
  fecha_venta : DATETIME
  metodo_pago : VARCHAR(50)
  estado : VARCHAR(20)
  total : DECIMAL(12,2)
}

entity "detalle_ventas" {
  * id_detalle : INT <<PK>>
  --
  id_venta : INT <<FK>>
  id_producto : INT <<FK>>
  cantidad : INT
  precio : DECIMAL(12,2)
  subtotal : DECIMAL(12,2)
}

entity "compras" {
  * id_compra : INT <<PK>>
  --
  id_proveedor : INT <<FK>>
  id_usuario : INT <<FK>>
  fecha_compra : DATETIME
  estado : VARCHAR(20)
  total : DECIMAL(12,2)
}

entity "detalle_compras" {
  * id_detalle : INT <<PK>>
  --
  id_compra : INT <<FK>>
  id_producto : INT <<FK>>
  cantidad : INT
  subtotal : DECIMAL(12,2)
}

entity "movimientos_inventario" {
  * id_movimiento : INT <<PK>>
  --
  id_producto : INT <<FK>>
  id_usuario : INT <<FK>>
  tipo_movimiento : VARCHAR(20)
  cantidad : INT
  fecha_movimiento : DATETIME
  observacion : VARCHAR(255)
}

roles           ||--o{ usuarios
categorias      ||--o{ productos
proveedores     ||--o{ productos
proveedores     ||--o{ compras
usuarios        ||--o{ ventas
usuarios        ||--o{ compras
usuarios        ||--o{ movimientos_inventario
clientes        ||--o{ ventas
ventas          ||--|{ detalle_ventas
compras         ||--|{ detalle_compras
productos       ||--o{ detalle_ventas
productos       ||--o{ detalle_compras
productos       ||--o{ movimientos_inventario
@enduml
```

---

## 6. Diagrama de Componentes

```plantuml
@startuml
package "Navegador (Cliente)" {
  [HTML + Tailwind CSS]
  [JavaScript (carrito, AJAX, PDF)]
  [SweetAlert2]
  [jsPDF + AutoTable]
}

package "Servidor (PHP 8 / Apache)" {
  package "Controllers" {
    [AuthController]
    [AdminVentaController]
    [AdminInventarioController]
    [AdminProductoController]
    [AdminReportesController]
    [RecuperarController]
    [AdminUsuarioController]
    [AdminCategoriaController]
    [AdminProveedorController]
  }
  package "Models" {
    [Usuario]
    [Producto]
    [Categoria]
    [Proveedor]
    [Venta]
    [Inventario]
    [Reporte]
  }
  package "Views" {
    [views/usuarios/]
    [views/dashboard/admin_*]
    [views/dashboard/empleado_*]
    [views/layouts/]
    [public/index.php]
  }
  [Database (PDO)]
}

database "MySQL\nbdsupermercado" {
  [roles]
  [usuarios]
  [productos]
  [ventas]
  [detalle_ventas]
  [movimientos_inventario]
  [password_resets]
}

[HTML + Tailwind CSS] --> [Controllers] : HTTP Request
[Controllers] --> [Models] : instancia y llama métodos
[Models] --> [Database (PDO)] : queries PDO preparadas
[Database (PDO)] --> [MySQL\nbdsupermercado] : TCP/IP puerto 3320
[Controllers] --> [Views] : include / render
[Views] --> [HTML + Tailwind CSS] : HTTP Response
[JavaScript (carrito, AJAX, PDF)] --> [Controllers] : fetch() AJAX
@enduml
```
