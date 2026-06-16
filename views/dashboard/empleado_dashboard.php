<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'empleado') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Producto.php';
require_once __DIR__ . '/../../models/Inventario.php';

$db        = (new Database())->conectar();
$productos = (new Producto($db))->obtenerTodos();
$resumen   = (new Inventario($db))->resumenStock();

$activos     = count(array_filter($productos, fn($p) => $p['estado']));
$stockCritico= array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] == 0);
$stockBajo   = array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] > 0 && $p['stock_actual'] <= $p['stock_minimo']);
$alertas     = count($stockCritico) + count($stockBajo);

$titulo = 'Inicio'; $pagina = 'dashboard';
include __DIR__ . '/../layouts/navbar_empleado.php';
?>

<!-- Header -->
<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">
            ¡Hola, <?= htmlspecialchars($_SESSION['usuario']['nombres']) ?>! 👋
        </h1>
        <p class="text-gray-400 text-sm mt-1"><?= date('l, d \d\e F \d\e Y') ?> — Panel de Empleado</p>
    </div>
    <?php if ($alertas > 0): ?>
    <div class="hidden sm:flex items-center gap-2 bg-amber-50 border border-amber-200 rounded-2xl px-4 py-2">
        <i class="fas fa-triangle-exclamation text-amber-500 animate-pulse"></i>
        <span class="text-sm text-amber-700 font-bold"><?= $alertas ?> alerta(s) de stock</span>
    </div>
    <?php else: ?>
    <div class="hidden sm:flex items-center gap-2 bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
        <span class="text-sm text-emerald-700 font-semibold">Todo en orden</span>
    </div>
    <?php endif; ?>
</div>

<!-- Alertas urgentes -->
<?php if (!empty($stockCritico)): ?>
<div class="bg-red-50 border-l-4 border-red-400 rounded-2xl p-4 mb-4 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-circle-xmark text-red-500 text-lg"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-red-700 text-sm">¡Productos agotados! — Requieren reposición urgente</p>
        <div class="flex flex-wrap gap-2 mt-2">
            <?php foreach ($stockCritico as $p): ?>
            <span class="bg-red-100 text-red-600 text-xs font-semibold px-2.5 py-1 rounded-full border border-red-200">
                <?= htmlspecialchars($p['nombre']) ?>
            </span>
            <?php endforeach; ?>
        </div>
    </div>
    <button onclick="this.parentElement.style.display='none'" class="text-red-300 hover:text-red-500"><i class="fas fa-times"></i></button>
</div>
<?php endif; ?>

<?php if (!empty($stockBajo)): ?>
<div class="bg-amber-50 border-l-4 border-amber-400 rounded-2xl p-4 mb-6 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-triangle-exclamation text-amber-500 text-lg"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-amber-700 text-sm">Stock bajo — <?= count($stockBajo) ?> producto(s) por debajo del mínimo</p>
        <div class="flex flex-wrap gap-2 mt-2">
            <?php foreach ($stockBajo as $p): ?>
            <span class="bg-amber-100 text-amber-700 text-xs font-semibold px-2.5 py-1 rounded-full border border-amber-200">
                <?= htmlspecialchars($p['nombre']) ?> (<?= $p['stock_actual'] ?> uds.)
            </span>
            <?php endforeach; ?>
        </div>
    </div>
    <button onclick="this.parentElement.style.display='none'" class="text-amber-300 hover:text-amber-500"><i class="fas fa-times"></i></button>
</div>
<?php endif; ?>

<!-- Tarjetas resumen -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-sky-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-box-open text-sky-500 text-lg"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= count($productos) ?></p>
            <p class="text-xs text-gray-400 font-semibold">Productos</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-check-circle text-emerald-500 text-lg"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= $activos ?></p>
            <p class="text-xs text-gray-400 font-semibold">Activos</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-<?= count($stockCritico) > 0 ? 'red' : 'amber' ?>-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-<?= count($stockCritico) > 0 ? 'red' : 'amber' ?>-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-triangle-exclamation text-<?= count($stockCritico) > 0 ? 'red' : 'amber' ?>-500 text-lg"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= count($stockBajo) + count($stockCritico) ?></p>
            <p class="text-xs text-gray-400 font-semibold">Stock Bajo</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-violet-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-dollar-sign text-violet-500 text-lg"></i>
        </div>
        <div>
            <p class="text-lg font-extrabold text-gray-700">$<?= number_format($resumen['valor_inventario'] ?? 0, 0, ',', '.') ?></p>
            <p class="text-xs text-gray-400 font-semibold">Valor Inventario</p>
        </div>
    </div>
</div>

<!-- Accesos rápidos -->
<h2 class="text-sm font-bold text-gray-500 uppercase tracking-widest mb-4">Mis Herramientas</h2>
<div class="grid sm:grid-cols-3 gap-4">
    <?php
    $accesos = [
        ['href'=>'empleado_productos.php',  'icon'=>'fa-box-open',  'label'=>'Productos',  'desc'=>'Ver y consultar el catálogo',       'bg'=>'bg-sky-100',     'ic'=>'text-sky-600'],
        ['href'=>'empleado_inventario.php', 'icon'=>'fa-warehouse', 'label'=>'Inventario', 'desc'=>'Registrar entradas y salidas',      'bg'=>'bg-emerald-100', 'ic'=>'text-emerald-600'],
        ['href'=>'empleado_reportes.php',   'icon'=>'fa-chart-bar', 'label'=>'Reportes',   'desc'=>'Ver estadísticas y stock bajo',     'bg'=>'bg-violet-100',  'ic'=>'text-violet-600'],
    ];
    foreach ($accesos as $a):
    ?>
    <a href="<?= $a['href'] ?>"
       class="group bg-white rounded-2xl shadow-sm p-5 flex items-center gap-4 border border-gray-100 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
        <div class="<?= $a['bg'] ?> w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0">
            <i class="fas <?= $a['icon'] ?> <?= $a['ic'] ?> text-xl"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="font-bold text-gray-700"><?= $a['label'] ?></p>
            <p class="text-xs text-gray-400 truncate"><?= $a['desc'] ?></p>
        </div>
        <i class="fas fa-chevron-right text-gray-300 group-hover:text-blue-400 transition-colors text-xs"></i>
    </a>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../layouts/footer_empleado.php'; ?>
