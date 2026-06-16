# SuperFresco — Sistema de Gestión de Supermercado

Sistema web de gestión para supermercado desarrollado en **PHP puro** con arquitectura **MVC**, **MySQL** y **Tailwind CSS**.

---

## Tecnologías

| Capa | Tecnología |
|------|-----------|
| Backend | PHP 8+ (sin framework) |
| Base de datos | MySQL / MariaDB vía PDO |
| Frontend | Tailwind CSS (CDN), Font Awesome, SweetAlert2 |
| PDF | jsPDF + jsPDF-AutoTable (CDN, generación en navegador) |
| Servidor local | Laragon (Apache + MySQL en puerto 3320) |

---

## Módulos del sistema

| Módulo | Roles con acceso | Descripción |
|--------|-----------------|-------------|
| Autenticación | Todos | Login, logout y recuperación de contraseña |
| Usuarios | Administrador | CRUD completo de usuarios con roles |
| Productos | Administrador | CRUD con subida de imágenes, toggle de estado |
| Categorías | Administrador | CRUD de categorías de productos |
| Proveedores | Administrador | CRUD con toggle de estado |
| Ventas | Admin, Empleado | Registro de ventas con carrito dinámico, historial y cancelación |
| Inventario | Admin, Empleado | Movimientos manuales (entrada/salida/ajuste) y consulta de stock |
| Reportes | Administrador | Dashboard analítico con descarga de PDF |
| Landing page | Público | Página de inicio con catálogo visual |

---

## Instalación rápida

1. Clonar o copiar el proyecto en `laragon/www/supermercadophp`
2. Importar `sql/bdsupermercado.sql` en MySQL
3. Verificar credenciales en `config/database.php` (host, puerto, usuario, contraseña)
4. Acceder a `http://localhost/supermercadophp/public/`

---

## Estructura de carpetas

```
supermercadophp/
├── config/          → Conexión PDO a MySQL
├── controllers/     → Lógica de negocio y enrutamiento
├── models/          → Consultas SQL (PDO preparado)
├── views/
│   ├── dashboard/   → Vistas del panel admin y empleado
│   ├── layouts/     → Navbar y footer reutilizables
│   └── usuarios/    → Login, registro, recuperación
├── uploads/         → Imágenes subidas (productos)
├── img/             → Imágenes estáticas
├── sql/             → Script de base de datos
├── docs/            → Documentación técnica
└── public/          → Landing page pública
```

---

## Documentación técnica

La documentación completa del proyecto está en [`docs/DOCUMENTACION.md`](docs/DOCUMENTACION.md).

Incluye:
- Arquitectura MVC y flujo de peticiones
- Descripción de cada modelo y sus métodos
- Descripción de cada controlador y sus acciones
- Flujo detallado de ventas e inventario con transacciones
- Módulo de reportes y generación de PDF
- Esquema de base de datos

---

## Roles de usuario

| Rol | Acceso |
|-----|--------|
| `administrador` | Panel completo: usuarios, productos, categorías, proveedores, ventas, inventario, reportes |
| `empleado` | Ventas, inventario y reportes básicos |
| `cliente` | Dashboard de cliente (vista pública) |
