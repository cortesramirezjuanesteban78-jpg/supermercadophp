<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Usuario.php';
require_once __DIR__ . '/../../models/Producto.php';
require_once __DIR__ . '/../../models/Categoria.php';
require_once __DIR__ . '/../../models/Proveedor.php';

$db          = (new Database())->conectar();
$usuarios    = (new Usuario($db))->obtenerTodos();
$productos   = (new Producto($db))->obtenerTodos();
$categorias  = (new Categoria($db))->obtenerTodas();
$proveedores = (new Proveedor($db))->obtenerActivos();
$stockBajo   = (new Producto($db))->productosStockBajo();

$titulo = 'Dashboard'; $pagina = 'dashboard';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<!-- Header -->
<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">¡Hola, <?= htmlspecialchars($_SESSION['usuario']['nombres']) ?>! 👋</h1>
        <p class="text-gray-400 text-sm mt-1"><?= date('l, d \d\e F \d\e Y') ?></p>
    </div>
    <div class="hidden sm:flex items-center gap-2 bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
        <span class="text-sm text-emerald-700 font-semibold">Sistema activo</span>
    </div>
</div>

<!-- Tarjetas pastel -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php
    $cards = [
        ['label'=>'Usuarios',    'value'=>count($usuarios),    'icon'=>'fa-users',    'card'=>'card-mint',     'sub'=>'registrados',  'color'=>'text-emerald-800'],
        ['label'=>'Productos',   'value'=>count($productos),   'icon'=>'fa-box-open', 'card'=>'card-sky',      'sub'=>'en catálogo',  'color'=>'text-blue-800'],
        ['label'=>'Categorías',  'value'=>count($categorias),  'icon'=>'fa-tags',     'card'=>'card-lavender', 'sub'=>'activas',      'color'=>'text-violet-800'],
        ['label'=>'Proveedores', 'value'=>count($proveedores), 'icon'=>'fa-truck',    'card'=>'card-peach',    'sub'=>'activos',      'color'=>'text-orange-800'],
    ];
    foreach ($cards as $c):
    ?>
    <div class="<?= $c['card'] ?> rounded-2xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-3 -bottom-3 w-16 h-16 rounded-full bg-white/40"></div>
        <div class="relative z-10">
            <div class="w-10 h-10 rounded-xl bg-white/60 flex items-center justify-center mb-3">
                <i class="fas <?= $c['icon'] ?> <?= $c['color'] ?> text-lg"></i>
            </div>
            <p class="text-3xl font-extrabold <?= $c['color'] ?>"><?= $c['value'] ?></p>
            <p class="text-sm font-semibold <?= $c['color'] ?> opacity-90"><?= $c['label'] ?></p>
            <p class="text-xs <?= $c['color'] ?> opacity-70"><?= $c['sub'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Alerta stock bajo -->
<?php if (!empty($stockBajo)): ?>
<div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 mb-8">
    <div class="flex items-center gap-3 mb-4">
        <div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-triangle-exclamation text-amber-500"></i>
        </div>
        <div>
            <h3 class="font-bold text-amber-800 text-sm">Stock Bajo — <?= count($stockBajo) ?> producto(s)</h3>
            <p class="text-xs text-amber-600">Estos productos están por debajo del mínimo</p>
        </div>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
        <?php foreach (array_slice($stockBajo, 0, 6) as $p): ?>
        <div class="bg-white rounded-xl px-4 py-2.5 flex justify-between items-center border border-amber-100">
            <span class="text-sm font-medium text-gray-700 truncate"><?= htmlspecialchars($p['nombre']) ?></span>
            <span class="text-xs font-bold text-rose-500 bg-rose-50 px-2 py-0.5 rounded-lg ml-2 flex-shrink-0"><?= $p['stock_actual'] ?> uds.</span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Accesos rápidos -->
<h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest mb-4">Accesos Rápidos</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php
    $accesos = [
        ['href'=>'admin_usuarios.php',    'icon'=>'fa-users',     'label'=>'Usuarios',    'desc'=>'Ver y gestionar cuentas',     'card'=>'card-mint',     'text'=>'text-emerald-700'],
        ['href'=>'admin_categorias.php',  'icon'=>'fa-tags',      'label'=>'Categorías',  'desc'=>'Organiza tu catálogo',        'card'=>'card-sky',      'text'=>'text-blue-700'],
        ['href'=>'admin_productos.php',   'icon'=>'fa-box-open',  'label'=>'Productos',   'desc'=>'Gestión de productos',        'card'=>'card-lavender', 'text'=>'text-violet-700'],
        ['href'=>'admin_inventario.php',  'icon'=>'fa-warehouse', 'label'=>'Inventario',  'desc'=>'Entradas y salidas de stock', 'card'=>'card-peach',    'text'=>'text-orange-700'],
        ['href'=>'admin_proveedores.php', 'icon'=>'fa-truck',     'label'=>'Proveedores', 'desc'=>'Gestión de proveedores',      'card'=>'card-teal',     'text'=>'text-teal-700'],
        ['href'=>'admin_reportes.php',    'icon'=>'fa-chart-bar', 'label'=>'Reportes',    'desc'=>'Estadísticas y análisis',     'card'=>'card-lilac',    'text'=>'text-purple-700'],
    ];
    foreach ($accesos as $a):
    ?>
    <a href="<?= $a['href'] ?>"
       class="group bg-white rounded-2xl shadow-sm p-5 flex items-center gap-4 border border-gray-100 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
        <div class="<?= $a['card'] ?> w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0">
            <i class="fas <?= $a['icon'] ?> <?= $a['text'] ?> text-lg"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-bold text-gray-700"><?= $a['label'] ?></p>
            <p class="text-xs text-gray-500 truncate"><?= $a['desc'] ?></p>
        </div>
        <i class="fas fa-chevron-right text-gray-300 group-hover:text-emerald-400 transition-colors text-xs"></i>
    </a>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
