# 📚 Documentación — SuperFresco

Sistema de gestión para supermercado desarrollado en **PHP 8+ MVC**, **MySQL** y **Tailwind CSS**.

---

## Índice de documentación

| # | Archivo | Contenido |
|---|---------|-----------|
| 1 | [01_arquitectura/arquitectura_general.md](01_arquitectura/arquitectura_general.md) | Patrón MVC, flujo de peticiones, enrutamiento, stack tecnológico |
| 2 | [02_base_de_datos/esquema_bd.md](02_base_de_datos/esquema_bd.md) | 12 tablas, columnas, índices, FK, estados, datos de ejemplo |
| 3 | [03_modelos/modelos.md](03_modelos/modelos.md) | Los 7 modelos PHP con todos sus métodos documentados |
| 4 | [04_controladores/controladores.md](04_controladores/controladores.md) | Los 10 controladores con acciones, validaciones y flujos |
| 5 | [05_vistas/vistas.md](05_vistas/vistas.md) | Todas las vistas, layouts y lógica JavaScript del carrito |
| 6 | [06_flujos/flujos.md](06_flujos/flujos.md) | Flujos paso a paso: login, venta, inventario, PDF, recuperación |
| 7 | [07_diagramas_uml/diagramas_uml.md](07_diagramas_uml/diagramas_uml.md) | Casos de uso, clases, secuencia, ER, componentes (PlantUML) |
| 8 | [08_requisitos/requisitos.md](08_requisitos/requisitos.md) | RF, RNF y casos de uso detallados |

---

## Instalación rápida

```bash
# 1. Copiar en laragon/www/
# 2. Importar la BD
mysql -u root bdsupermercado < sql/bdsupermercado.sql
# 3. Verificar config/database.php (host, puerto 3320, usuario, contraseña)
# 4. Acceder a:
http://localhost/supermercadophp/public/
```

**Credenciales de desarrollo:**

| Rol | Email | Contraseña |
|-----|-------|------------|
| Administrador | admin@superfresco.com | admin123 |
| Empleado | empleado@superfresco.com | admin123 |

---

## Módulos del sistema

| Módulo | Roles | Descripción |
|--------|-------|-------------|
| Autenticación | Todos | Login, logout, recuperación de contraseña |
| Usuarios | Admin | CRUD completo con roles |
| Categorías | Admin | CRUD de categorías de productos |
| Productos | Admin | CRUD con imágenes, stock, toggle estado |
| Proveedores | Admin | CRUD con toggle estado |
| Ventas | Admin, Empleado | Carrito dinámico JS, historial, cancelación |
| Inventario | Admin, Empleado | Movimientos entrada/salida/ajuste, AJAX stock |
| Reportes | Admin | Dashboard analítico + descarga PDF |
| Landing page | Público | Página de inicio con catálogo visual |
