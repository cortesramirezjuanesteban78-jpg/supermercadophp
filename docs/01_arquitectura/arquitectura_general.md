# Arquitectura General — SuperFresco

## Patrón MVC

El proyecto implementa **Modelo-Vista-Controlador** manualmente en PHP puro, sin framework.

```
supermercadophp/
├── config/
│   └── database.php          → Conexión PDO a MySQL
├── controllers/              → Lógica de negocio + enrutamiento por ?accion=
├── models/                   → Acceso a datos (PDO con prepared statements)
├── views/
│   ├── dashboard/            → Paneles admin, empleado y cliente
│   ├── layouts/              → Navbar y footer reutilizables (include)
│   └── usuarios/             → Login, registro, recuperación de contraseña
├── uploads/productos/        → Imágenes subidas por el admin
├── img/productos/            → Imágenes estáticas de ejemplo
├── sql/                      → Script SQL completo de la BD
├── docs/                     → Esta documentación
└── public/
    └── index.php             → Landing page pública
```

---

## Flujo de una petición

```
Navegador
   │
   │  GET /controllers/AdminProductoController.php?accion=crear
   ▼
[Controlador]
   │  1. Verifica $_SESSION['usuario'] y rol
   │  2. Instancia el modelo correspondiente
   │  3. Ejecuta la acción
   ▼
[Modelo] ──── PDO ────► MySQL (bdsupermercado)
   │
   │  Resultado
   ▼
[Controlador]
   │  $_SESSION['alert'] = ['icon'=>..., 'title'=>..., 'text'=>...]
   │  header("Location: vista.php")
   ▼
[Vista PHP]
   │  HTML + Tailwind CSS + SweetAlert2
   ▼
Navegador
```

---

## Enrutamiento

Cada controlador actúa como su propio enrutador con `match()`:

```php
$ctrl   = new AdminProductoController();
$accion = $_GET['accion'] ?? '';

match ($accion) {
    'crear'        => $ctrl->crear(),
    'editar'       => $ctrl->editar(),
    'toggleEstado' => $ctrl->toggleEstado(),
    'eliminar'     => $ctrl->eliminar(),
    default        => header("Location: ../views/dashboard/admin_productos.php") && exit,
};
```

---

## Sistema de alertas (Post-Redirect-Get)

Los controladores almacenan mensajes en sesión antes de redirigir. Las vistas los leen y los muestran con **SweetAlert2**, luego los destruyen:

```php
// En el controlador — antes del redirect:
$_SESSION['alert'] = [
    'icon'  => 'success',   // success | error | warning | info
    'title' => 'Éxito',
    'text'  => 'Producto creado correctamente.',
];
header("Location: admin_productos.php");
```

```php
// En footer_admin.php — al renderizar la vista:
<?php if (!empty($_SESSION['alert'])): ?>
<?php $alert = $_SESSION['alert']; unset($_SESSION['alert']); ?>
<script>
Swal.fire({
    icon:  '<?= $alert['icon'] ?>',
    title: '<?= $alert['title'] ?>',
    text:  '<?= $alert['text'] ?>',
    confirmButtonColor: '#16a34a',
});
</script>
<?php endif; ?>
```

---

## Protección de rutas

Cada controlador y vista protegida verifica la sesión al inicio del archivo, **antes** de definir la clase:

```php
// Ejemplo en AdminProductoController.php
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}
```

---

## Stack tecnológico

| Capa | Tecnología | Versión mínima |
|------|-----------|----------------|
| Backend | PHP (sin framework) | 8.0 |
| Base de datos | MySQL / MariaDB vía PDO | 5.7 / 10.3 |
| Servidor web | Apache (Laragon) | 2.4 |
| Frontend CSS | Tailwind CSS (CDN) | 3.x |
| Iconos | Font Awesome (CDN) | 6.0 |
| Alertas | SweetAlert2 (CDN) | 11 |
| PDF | jsPDF + jsPDF-AutoTable (CDN) | 2.5 / 3.8 |
| Patrón | MVC manual | — |

---

## Configuración de conexión — `config/database.php`

```php
class Database {
    private $host     = "127.0.0.1";
    private $port     = "3320";          // Puerto de Laragon
    private $db_name  = "bdsupermercado";
    private $username = "root";
    private $password = "";

    public function conectar(): PDO {
        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset=utf8mb4";
        $conn = new PDO($dsn, $this->username, $this->password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $conn;
    }
}
```

- Usa `charset=utf8mb4` para soporte completo de Unicode
- Activa `ERRMODE_EXCEPTION` para que los errores SQL lancen excepciones capturables
- Si la conexión falla, detiene la ejecución con `die()`

---

## Roles de usuario

| Rol | Acceso |
|-----|--------|
| `administrador` | Panel completo: usuarios, productos, categorías, proveedores, ventas, inventario, reportes |
| `empleado` | Ventas, inventario y reportes |
| `cliente` | Dashboard básico de cuenta |

La sesión almacena:
```php
$_SESSION['usuario'] = [
    'id_usuario' => 1,
    'nombres'    => 'Admin',
    'apellidos'  => 'SuperFresco',
    'email'      => 'admin@superfresco.com',
    'rol'        => 'administrador',
];
```
