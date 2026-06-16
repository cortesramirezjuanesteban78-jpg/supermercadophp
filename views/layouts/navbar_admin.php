<?php
$admin  = $_SESSION['usuario'];
$pagina = $pagina ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperFresco | <?= htmlspecialchars($titulo ?? 'Admin') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: #f0fdf4; }

        /* Sidebar */
        .sidebar { background: #ffffff; border-right: 1px solid #d1fae5; }
        .nav-active {
            background: linear-gradient(90deg, #bbf7d0, #a7f3d0);
            color: #065f46 !important;
            font-weight: 700;
            border-left: 3px solid #10b981;
        }
        .nav-active i { color: #059669 !important; }
        .nav-item { color: #6b7280; border-left: 3px solid transparent; }
        .nav-item:hover { background: #f0fdf4; color: #065f46; }

        /* Cards pastel */
        .card-mint    { background: linear-gradient(135deg, #d1fae5, #a7f3d0); }
        .card-sky     { background: linear-gradient(135deg, #dbeafe, #bfdbfe); }
        .card-lavender{ background: linear-gradient(135deg, #ede9fe, #ddd6fe); }
        .card-peach   { background: linear-gradient(135deg, #ffedd5, #fed7aa); }
        .card-rose    { background: linear-gradient(135deg, #ffe4e6, #fecdd3); }
        .card-lemon   { background: linear-gradient(135deg, #fef9c3, #fef08a); }
        .card-teal    { background: linear-gradient(135deg, #ccfbf1, #99f6e4); }
        .card-lilac   { background: linear-gradient(135deg, #fae8ff, #f5d0fe); }

        /* Texto en cards pastel */
        .card-mint    .card-icon, .card-mint    .card-val { color: #065f46; }
        .card-sky     .card-icon, .card-sky     .card-val { color: #1e40af; }
        .card-lavender .card-icon,.card-lavender .card-val{ color: #5b21b6; }
        .card-peach   .card-icon, .card-peach   .card-val { color: #9a3412; }
        .card-rose    .card-icon, .card-rose    .card-val { color: #9f1239; }
        .card-lemon   .card-icon, .card-lemon   .card-val { color: #713f12; }
        .card-teal    .card-icon, .card-teal    .card-val { color: #134e4a; }
        .card-lilac   .card-icon, .card-lilac   .card-val { color: #701a75; }

        /* Thead pastel */
        .thead-pastel { background: linear-gradient(90deg, #bbf7d0, #bfdbfe); }
        .thead-pastel th { color: #374151; }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #f0fdf4; }
        ::-webkit-scrollbar-thumb { background: #6ee7b7; border-radius: 10px; }
    </style>
</head>
<body class="min-h-screen">

<div class="flex">
    <!-- ── Sidebar ── -->
    <aside class="sidebar hidden lg:flex flex-col w-64 min-h-screen fixed top-0 left-0 z-40 shadow-sm">

        <!-- Logo -->
        <div class="flex items-center gap-3 px-6 py-5 border-b border-emerald-100">
            <div class="w-10 h-10 rounded-2xl bg-emerald-100 flex items-center justify-center shadow-sm">
                <i class="fas fa-shopping-cart text-emerald-600 text-lg"></i>
            </div>
            <div>
                <span class="font-extrabold text-xl text-gray-800">Super<span class="text-emerald-500">Fresco</span></span>
                <p class="text-xs text-gray-400 -mt-0.5">Panel Admin</p>
            </div>
        </div>

        <!-- Nav -->
        <nav class="flex-1 px-3 py-5 space-y-0.5 overflow-y-auto">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest px-4 mb-3">Menú</p>
            <?php
            $items = [
                ['href'=>'admin_dashboard.php',  'icon'=>'fa-gauge',        'label'=>'Dashboard',   'key'=>'dashboard'],
                ['href'=>'admin_usuarios.php',    'icon'=>'fa-users',        'label'=>'Usuarios',    'key'=>'usuarios'],
                ['href'=>'admin_categorias.php',  'icon'=>'fa-tags',         'label'=>'Categorías',  'key'=>'categorias'],
                ['href'=>'admin_productos.php',   'icon'=>'fa-box-open',     'label'=>'Productos',   'key'=>'productos'],
                ['href'=>'admin_inventario.php',  'icon'=>'fa-warehouse',    'label'=>'Inventario',  'key'=>'inventario'],
                ['href'=>'admin_ventas.php',      'icon'=>'fa-cash-register','label'=>'Ventas',      'key'=>'ventas'],
                ['href'=>'admin_proveedores.php', 'icon'=>'fa-truck',        'label'=>'Proveedores', 'key'=>'proveedores'],
                ['href'=>'admin_reportes.php',    'icon'=>'fa-chart-bar',    'label'=>'Reportes',    'key'=>'reportes'],
            ];
            foreach ($items as $item):
                $activo = $pagina === $item['key'] ? 'nav-active' : 'nav-item';
            ?>
            <a href="<?= $item['href'] ?>"
               class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-150 text-sm <?= $activo ?>">
                <i class="fas <?= $item['icon'] ?> w-4 text-center"></i>
                <span><?= $item['label'] ?></span>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- User -->
        <div class="px-3 py-4 border-t border-emerald-100">
            <div class="flex items-center gap-3 px-3 py-3 rounded-2xl bg-emerald-50 mb-2">
                <div class="w-9 h-9 rounded-full bg-emerald-200 flex items-center justify-center font-bold text-emerald-700 text-sm flex-shrink-0">
                    <?= strtoupper(mb_substr($admin['nombres'], 0, 1)) ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-bold text-gray-700 truncate"><?= htmlspecialchars($admin['nombres']) ?></p>
                    <p class="text-xs text-gray-400 truncate"><?= htmlspecialchars($admin['email']) ?></p>
                </div>
            </div>
            <a href="../../controllers/AuthController.php?accion=logout"
               class="flex items-center gap-2 w-full px-4 py-2.5 text-sm text-rose-500 hover:bg-rose-50 rounded-xl transition font-medium">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
            </a>
        </div>
    </aside>

    <!-- ── Topbar móvil ── -->
    <div class="lg:hidden fixed top-0 left-0 right-0 z-50 bg-white border-b border-emerald-100 shadow-sm flex items-center justify-between px-4 h-14">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl bg-emerald-100 flex items-center justify-center">
                <i class="fas fa-shopping-cart text-emerald-600 text-sm"></i>
            </div>
            <span class="font-extrabold text-lg text-gray-800">Super<span class="text-emerald-500">Fresco</span></span>
        </div>
        <button onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="text-gray-500 text-xl p-1">
            <i class="fas fa-bars"></i>
        </button>
    </div>

    <div id="mobileMenu" class="hidden lg:hidden fixed top-14 left-0 right-0 z-40 bg-white shadow-lg border-b border-emerald-100 px-3 py-4 space-y-0.5">
        <?php foreach ($items as $item): ?>
        <a href="<?= $item['href'] ?>" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-gray-600 hover:bg-emerald-50 transition text-sm">
            <i class="fas <?= $item['icon'] ?> w-4 text-center text-gray-400"></i>
            <span><?= $item['label'] ?></span>
        </a>
        <?php endforeach; ?>
        <a href="../../controllers/AuthController.php?accion=logout"
           class="flex items-center gap-2 px-4 py-2.5 text-rose-500 hover:bg-rose-50 rounded-xl transition text-sm">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </a>
    </div>

    <!-- ── Contenido ── -->
    <main class="flex-1 lg:ml-64 pt-14 lg:pt-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
