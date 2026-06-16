<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'empleado') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Producto.php';
require_once __DIR__ . '/../../models/Categoria.php';

$db         = (new Database())->conectar();
$productos  = (new Producto($db))->obtenerTodos();
$categorias = (new Categoria($db))->obtenerTodas();

$stockCritico = array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] == 0);
$stockBajo    = array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] > 0 && $p['stock_actual'] <= $p['stock_minimo']);

$titulo = 'Productos'; $pagina = 'productos';

// ── Helper URL base ──────────────────────────────────────────────────
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$partes    = explode('/', trim($scriptDir, '/'));
$baseUrl   = '/' . implode('/', array_slice($partes, 0, count($partes) - 2));
if ($baseUrl === '/') $baseUrl = '';

include __DIR__ . '/../layouts/navbar_empleado.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Productos</h1>
        <p class="text-gray-400 text-sm mt-0.5"><?= count($productos) ?> productos en catálogo</p>
    </div>
    <span class="bg-sky-100 text-sky-700 text-xs font-bold px-3 py-1.5 rounded-full border border-sky-200">
        <i class="fas fa-eye mr-1"></i>Solo lectura
    </span>
</div>

<!-- Alertas -->
<?php if (!empty($stockCritico)): ?>
<div class="bg-red-50 border-l-4 border-red-400 rounded-2xl p-4 mb-4 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-circle-xmark text-red-500 text-lg"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-red-700 text-sm">¡Sin stock! — <?= count($stockCritico) ?> producto(s) agotado(s)</p>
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

<!-- Buscador y filtro -->
<div class="flex flex-col sm:flex-row gap-3 mb-6">
    <div class="relative flex-1">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
        <input type="text" id="buscarCard" placeholder="Buscar por nombre, código o categoría..."
               oninput="filtrarTarjetas()"
               class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-sky-300 bg-white">
    </div>
    <select id="filtroEstado" onchange="filtrarTarjetas()"
            class="border border-gray-200 rounded-2xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300 bg-white text-gray-600 font-medium">
        <option value="">Todos</option>
        <option value="activo">Activos</option>
        <option value="bajo">Stock bajo</option>
        <option value="agotado">Agotados</option>
    </select>
    <select id="filtroCategoria" onchange="filtrarTarjetas()"
            class="border border-gray-200 rounded-2xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300 bg-white text-gray-600 font-medium">
        <option value="">Todas las categorías</option>
        <?php foreach ($categorias as $cat): ?>
        <option value="<?= htmlspecialchars($cat['nombre']) ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<!-- Tarjetas (solo lectura — sin botones de editar/eliminar) -->
<?php if (empty($productos)): ?>
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-16 text-center">
    <div class="w-16 h-16 rounded-2xl bg-sky-100 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-box-open text-sky-400 text-2xl"></i>
    </div>
    <p class="text-gray-400 font-medium">No hay productos registrados.</p>
</div>
<?php else: ?>
<div id="gridProductos" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    <?php foreach ($productos as $p):
        $esCritico = $p['estado'] && $p['stock_actual'] == 0;
        $esBajo    = $p['estado'] && $p['stock_actual'] > 0 && $p['stock_actual'] <= $p['stock_minimo'];

        $catColors = ['bg-emerald-100 text-emerald-700','bg-sky-100 text-sky-700','bg-violet-100 text-violet-700','bg-amber-100 text-amber-700','bg-rose-100 text-rose-600','bg-teal-100 text-teal-700','bg-orange-100 text-orange-700','bg-pink-100 text-pink-700'];
        $catColor  = $catColors[($p['id_categoria'] ? ($p['id_categoria']-1) % count($catColors) : 0)];

        if ($esCritico)        $borde = 'border-red-200 bg-red-50/30';
        elseif ($esBajo)       $borde = 'border-amber-200 bg-amber-50/20';
        elseif (!$p['estado']) $borde = 'border-gray-200 bg-gray-50/50 opacity-60';
        else                   $borde = 'border-gray-100 bg-white';
    ?>
    <div class="producto-card rounded-2xl border shadow-sm flex flex-col <?= $borde ?>"
         data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?>"
         data-codigo="<?= strtolower(htmlspecialchars($p['codigo'] ?? '')) ?>"
         data-categoria="<?= strtolower(htmlspecialchars($p['categoria_nombre'] ?? '')) ?>"
         data-estado="<?= $p['estado'] ? 'activo' : 'inactivo' ?>"
         data-stock="<?= $esCritico ? 'agotado' : ($esBajo ? 'bajo' : 'ok') ?>">

        <!-- ── Imagen ── -->
        <div class="relative w-full h-44 rounded-t-2xl overflow-hidden bg-gray-100 flex-shrink-0">
            <?php
            $imgRuta  = $p['imagen'] ?? '';
            $imgFull  = __DIR__ . '/../../' . ltrim($imgRuta, '/');
            $tieneImg = !empty($imgRuta) && file_exists($imgFull);
            $imgUrl   = $tieneImg ? $baseUrl . '/' . ltrim($imgRuta, '/') : '';
            ?>
            <?php if ($tieneImg): ?>
                <img src="<?= htmlspecialchars($imgUrl) ?>?v=<?= filemtime($imgFull) ?>"
                     alt="<?= htmlspecialchars($p['nombre']) ?>"
                     class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
                <div class="hidden w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-sky-50 to-gray-100 absolute inset-0">
                    <i class="fas fa-image text-3xl text-sky-200 mb-1"></i>
                    <span class="text-xs text-gray-400">Sin imagen</span>
                </div>
            <?php else: ?>
                <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-sky-50 to-gray-100">
                    <i class="fas fa-image text-3xl text-sky-200 mb-1"></i>
                    <span class="text-xs text-gray-400">Sin imagen</span>
                </div>
            <?php endif; ?>

            <!-- Badge estado sobre la imagen -->
            <?php if ($esCritico): ?>
                <span class="absolute top-2 right-2 bg-red-100 text-red-600 text-[10px] font-bold px-2 py-0.5 rounded-full border border-red-200 shadow-sm">
                    <i class="fas fa-circle-xmark mr-0.5"></i>Agotado
                </span>
            <?php elseif ($esBajo): ?>
                <span class="absolute top-2 right-2 bg-amber-100 text-amber-600 text-[10px] font-bold px-2 py-0.5 rounded-full border border-amber-200 shadow-sm">
                    <i class="fas fa-triangle-exclamation mr-0.5"></i>Stock bajo
                </span>
            <?php elseif (!$p['estado']): ?>
                <span class="absolute top-2 right-2 bg-gray-100 text-gray-500 text-[10px] font-bold px-2 py-0.5 rounded-full border border-gray-200 shadow-sm">
                    Inactivo
                </span>
            <?php endif; ?>
        </div>

        <!-- ── Contenido ── -->
        <div class="p-4 flex flex-col gap-2.5 flex-1">

            <h3 class="font-extrabold text-gray-800 text-sm leading-tight"><?= htmlspecialchars($p['nombre']) ?></h3>

            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full w-fit <?= $catColor ?>">
                <?= htmlspecialchars($p['categoria_nombre'] ?: 'Sin categoría') ?>
            </span>

            <div class="flex items-center gap-1.5 text-xs">
                <i class="fas fa-cubes <?= $esCritico ? 'text-red-400' : ($esBajo ? 'text-amber-400' : 'text-emerald-400') ?>"></i>
                <span class="text-gray-500">Stock:</span>
                <span class="font-bold <?= $esCritico ? 'text-red-600' : ($esBajo ? 'text-amber-600' : 'text-gray-700') ?>">
                    <?= $p['stock_actual'] ?> uds.
                </span>
                <?php if ($p['stock_minimo'] > 0): ?>
                <span class="text-gray-300">/ mín. <?= $p['stock_minimo'] ?></span>
                <?php endif; ?>
            </div>

            <?php if ($p['stock_minimo'] > 0):
                $pct = min(100, round(($p['stock_actual'] / max($p['stock_minimo'] * 2, 1)) * 100));
                $bar = $esCritico ? 'bg-red-400' : ($esBajo ? 'bg-amber-400' : 'bg-emerald-400');
            ?>
            <div class="w-full bg-gray-100 rounded-full h-1.5">
                <div class="<?= $bar ?> h-1.5 rounded-full" style="width:<?= $pct ?>%"></div>
            </div>
            <?php endif; ?>

            <div class="flex items-baseline gap-1.5 mt-auto">
                <span class="text-xs text-gray-400 font-semibold uppercase tracking-wide">Precio:</span>
                <span class="text-lg font-extrabold text-emerald-600">$<?= number_format($p['precio'], 0, ',', '.') ?></span>
            </div>

            <?php if ($p['codigo']): ?>
            <p class="text-xs text-gray-300 font-mono -mt-1"><?= htmlspecialchars($p['codigo']) ?></p>
            <?php endif; ?>

            <?php if ($p['descripcion']): ?>
            <p class="text-xs text-gray-400 leading-relaxed border-t border-gray-100 pt-2">
                <?= htmlspecialchars(mb_substr($p['descripcion'], 0, 80)) ?><?= mb_strlen($p['descripcion']) > 80 ? '…' : '' ?>
            </p>
            <?php endif; ?>

        </div>
    </div>
    <?php endforeach; ?>
</div>
<div id="sinResultados" class="hidden text-center py-14">
    <i class="fas fa-search text-4xl text-gray-200 mb-3 block"></i>
    <p class="text-gray-400 font-medium">No se encontraron productos.</p>
</div>
<?php endif; ?>

<script>
function filtrarTarjetas() {
    const q       = document.getElementById('buscarCard').value.toLowerCase().trim();
    const estado  = document.getElementById('filtroEstado').value;
    const catFilt = document.getElementById('filtroCategoria').value.toLowerCase();
    const cards   = document.querySelectorAll('.producto-card');
    let visibles  = 0;
    cards.forEach(card => {
        const matchQ   = !q      || card.dataset.nombre.includes(q) || card.dataset.codigo.includes(q) || card.dataset.categoria.includes(q);
        const matchCat = !catFilt || card.dataset.categoria === catFilt;
        let   matchEst = true;
        if (estado === 'activo')  matchEst = card.dataset.estado === 'activo';
        if (estado === 'bajo')    matchEst = card.dataset.stock  === 'bajo';
        if (estado === 'agotado') matchEst = card.dataset.stock  === 'agotado';
        const visible = matchQ && matchCat && matchEst;
        card.style.display = visible ? '' : 'none';
        if (visible) visibles++;
    });
    const sinRes = document.getElementById('sinResultados');
    if (sinRes) sinRes.classList.toggle('hidden', visibles > 0);
}
</script>

<?php include __DIR__ . '/../layouts/footer_empleado.php'; ?>
