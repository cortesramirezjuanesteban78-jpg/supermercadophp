<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Producto.php';
require_once __DIR__ . '/../../models/Categoria.php';
require_once __DIR__ . '/../../models/Proveedor.php';

$db          = (new Database())->conectar();
$productos   = (new Producto($db))->obtenerTodos();
$categorias  = (new Categoria($db))->obtenerTodas();
$proveedores = (new Proveedor($db))->obtenerActivos();
$activos     = count(array_filter($productos, fn($p) => $p['estado']));
$inactivos   = count(array_filter($productos, fn($p) => !$p['estado']));

// Clasificar niveles de stock
$stockCritico = []; // stock = 0
$stockBajo    = []; // stock > 0 pero <= minimo
$stockOk      = [];
foreach ($productos as $p) {
    if (!$p['estado']) continue;
    if ($p['stock_actual'] == 0)                          $stockCritico[] = $p;
    elseif ($p['stock_actual'] <= $p['stock_minimo'])     $stockBajo[]    = $p;
    else                                                   $stockOk[]      = $p;
}
$stockBajoN = count($stockCritico) + count($stockBajo);

// Filtro de categoría activo
$filtroCategoria = $_GET['cat'] ?? '';

$titulo = 'Productos'; $pagina = 'productos';

// ── Helper de URL base para imágenes ────────────────────────────────
// Detecta automáticamente la ruta del proyecto en el servidor
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])); // /supermercado_php/views/dashboard
$partes     = explode('/', trim($scriptDir, '/'));
// Subir 2 niveles desde views/dashboard → raíz del proyecto
$baseUrl    = '/' . implode('/', array_slice($partes, 0, count($partes) - 2)); // /supermercado_php
if ($baseUrl === '/') $baseUrl = '';

include __DIR__ . '/../layouts/navbar_admin.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Productos</h1>
        <p class="text-gray-400 text-sm mt-0.5"><?= count($productos) ?> productos en catálogo</p>
    </div>
    <button onclick="document.getElementById('modalCrear').classList.remove('hidden')"
            class="flex items-center gap-2 bg-violet-400 hover:bg-violet-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-violet-200">
        <i class="fas fa-plus"></i> Nuevo Producto
    </button>
</div>

<!-- ── ALERTAS DE STOCK ─────────────────────────────────────────────── -->
<?php if (!empty($stockCritico)): ?>
<div class="bg-red-50 border-l-4 border-red-400 rounded-2xl p-4 mb-4 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0 mt-0.5">
        <i class="fas fa-circle-xmark text-red-500 text-lg"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p class="font-bold text-red-700 text-sm">¡Sin stock! — <?= count($stockCritico) ?> producto(s) agotado(s)</p>
        <div class="flex flex-wrap gap-2 mt-2">
            <?php foreach ($stockCritico as $p): ?>
            <span class="bg-red-100 text-red-600 text-xs font-semibold px-2.5 py-1 rounded-full border border-red-200">
                <i class="fas fa-box-open mr-1"></i><?= htmlspecialchars($p['nombre']) ?>
            </span>
            <?php endforeach; ?>
        </div>
    </div>
    <button onclick="this.parentElement.style.display='none'" class="text-red-300 hover:text-red-500 flex-shrink-0 mt-0.5">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php endif; ?>

<?php if (!empty($stockBajo)): ?>
<div class="bg-amber-50 border-l-4 border-amber-400 rounded-2xl p-4 mb-4 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0 mt-0.5">
        <i class="fas fa-triangle-exclamation text-amber-500 text-lg"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p class="font-bold text-amber-700 text-sm">Stock bajo — <?= count($stockBajo) ?> producto(s) por debajo del mínimo</p>
        <div class="flex flex-wrap gap-2 mt-2">
            <?php foreach ($stockBajo as $p): ?>
            <span class="bg-amber-100 text-amber-700 text-xs font-semibold px-2.5 py-1 rounded-full border border-amber-200">
                <i class="fas fa-cubes mr-1"></i><?= htmlspecialchars($p['nombre']) ?> (<?= $p['stock_actual'] ?> uds.)
            </span>
            <?php endforeach; ?>
        </div>
    </div>
    <button onclick="this.parentElement.style.display='none'" class="text-amber-300 hover:text-amber-500 flex-shrink-0 mt-0.5">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php endif; ?>

<?php if ($inactivos > 0): ?>
<div class="bg-slate-50 border-l-4 border-slate-300 rounded-2xl p-4 mb-4 flex items-start gap-3">
    <div class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center flex-shrink-0 mt-0.5">
        <i class="fas fa-eye-slash text-slate-400 text-lg"></i>
    </div>
    <div class="flex-1">
        <p class="font-bold text-slate-600 text-sm"><?= $inactivos ?> producto(s) inactivo(s) — no visibles en la tienda</p>
    </div>
    <button onclick="this.parentElement.style.display='none'" class="text-slate-300 hover:text-slate-500 flex-shrink-0 mt-0.5">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php endif; ?>

<!-- ── MINI STATS ───────────────────────────────────────────────────── -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-box-open text-violet-500"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= count($productos) ?></p>
            <p class="text-xs text-gray-400 font-semibold">Total</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-check-circle text-emerald-500"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= $activos ?></p>
            <p class="text-xs text-gray-400 font-semibold">Activos</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-<?= count($stockCritico) > 0 ? 'red' : 'amber' ?>-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-<?= count($stockCritico) > 0 ? 'red' : 'amber' ?>-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-triangle-exclamation text-<?= count($stockCritico) > 0 ? 'red' : 'amber' ?>-500"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= $stockBajoN ?></p>
            <p class="text-xs text-gray-400 font-semibold">Stock Bajo</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-circle-xmark text-red-400"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= count($stockCritico) ?></p>
            <p class="text-xs text-gray-400 font-semibold">Agotados</p>
        </div>
    </div>
</div>

<!-- ── BUSCADOR Y FILTRO ────────────────────────────────────────────── -->
<div class="flex flex-col sm:flex-row gap-3 mb-6">
    <div class="relative flex-1">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
        <input type="text" id="buscarCard" placeholder="Buscar producto por nombre, código o categoría..."
               oninput="filtrarTarjetas()"
               class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-violet-300 bg-white">
    </div>
    <select id="filtroEstado" onchange="filtrarTarjetas()"
            class="border border-gray-200 rounded-2xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-300 bg-white text-gray-600 font-medium">
        <option value="">Todos los estados</option>
        <option value="activo">Solo activos</option>
        <option value="inactivo">Solo inactivos</option>
        <option value="bajo">Stock bajo</option>
        <option value="agotado">Agotados</option>
    </select>
    <select id="filtroCategoria" onchange="filtrarTarjetas()"
            class="border border-gray-200 rounded-2xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-300 bg-white text-gray-600 font-medium">
        <option value="">Todas las categorías</option>
        <?php foreach ($categorias as $cat): ?>
        <option value="<?= htmlspecialchars($cat['nombre']) ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<!-- ── TARJETAS DE PRODUCTOS ────────────────────────────────────────── -->
<?php if (empty($productos)): ?>
<div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-16 text-center">
    <div class="w-16 h-16 rounded-2xl bg-violet-100 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-box-open text-violet-400 text-2xl"></i>
    </div>
    <p class="text-gray-400 font-medium mb-4">No hay productos registrados.</p>
    <button onclick="document.getElementById('modalCrear').classList.remove('hidden')"
            class="inline-flex items-center gap-2 bg-violet-400 hover:bg-violet-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition">
        <i class="fas fa-plus"></i> Agregar primer producto
    </button>
</div>
<?php else: ?>

<div id="gridProductos" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    <?php foreach ($productos as $p):
        $esCritico = $p['estado'] && $p['stock_actual'] == 0;
        $esBajo    = $p['estado'] && $p['stock_actual'] > 0 && $p['stock_actual'] <= $p['stock_minimo'];
        $esOk      = $p['estado'] && $p['stock_actual'] > $p['stock_minimo'];

        // Badge de categoría — colores rotativos pastel
        $catColors = [
            'bg-emerald-100 text-emerald-700',
            'bg-sky-100 text-sky-700',
            'bg-violet-100 text-violet-700',
            'bg-amber-100 text-amber-700',
            'bg-rose-100 text-rose-600',
            'bg-teal-100 text-teal-700',
            'bg-orange-100 text-orange-700',
            'bg-pink-100 text-pink-700',
        ];
        $catIdx   = $p['id_categoria'] ? (($p['id_categoria'] - 1) % count($catColors)) : 0;
        $catColor = $catColors[$catIdx];

        // Borde de la tarjeta según estado de stock
        if ($esCritico)       $borde = 'border-red-200 bg-red-50/30';
        elseif ($esBajo)      $borde = 'border-amber-200 bg-amber-50/20';
        elseif (!$p['estado'])$borde = 'border-gray-200 bg-gray-50/50 opacity-70';
        else                  $borde = 'border-gray-100 bg-white';
    ?>
    <div class="producto-card rounded-2xl border shadow-sm flex flex-col hover:shadow-md transition-shadow <?= $borde ?>"
         data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?>"
         data-codigo="<?= strtolower(htmlspecialchars($p['codigo'] ?? '')) ?>"
         data-categoria="<?= strtolower(htmlspecialchars($p['categoria_nombre'] ?? '')) ?>"
         data-estado="<?= $p['estado'] ? 'activo' : 'inactivo' ?>"
         data-stock="<?= $esCritico ? 'agotado' : ($esBajo ? 'bajo' : 'ok') ?>">

        <!-- ── Imagen del producto ── -->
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
                <div class="hidden w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-violet-50 to-gray-100 absolute inset-0">
                    <i class="fas fa-image text-3xl text-violet-200 mb-1"></i>
                    <span class="text-xs text-gray-400">Sin imagen</span>
                </div>
            <?php else: ?>
                <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-violet-50 to-gray-100">
                    <i class="fas fa-image text-3xl text-violet-200 mb-1"></i>
                    <span class="text-xs text-gray-400">Sin imagen</span>
                </div>
            <?php endif; ?>

            <!-- Badge estado stock sobre la imagen -->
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

            <!-- Botón subir/cambiar imagen -->
            <label for="img-<?= $p['id_producto'] ?>"
                   class="absolute bottom-2 right-2 w-8 h-8 rounded-xl bg-white/90 hover:bg-white text-gray-500 hover:text-violet-600 flex items-center justify-center cursor-pointer shadow-sm transition"
                   title="<?= empty($p['imagen']) ? 'Subir imagen' : 'Cambiar imagen' ?>">
                <i class="fas fa-camera text-xs"></i>
            </label>
            <form id="formImg-<?= $p['id_producto'] ?>"
                  action="../../controllers/AdminProductoController.php?accion=editar"
                  method="POST" enctype="multipart/form-data" class="hidden">
                <input type="hidden" name="id_producto"   value="<?= $p['id_producto'] ?>">
                <input type="hidden" name="id_categoria"  value="<?= $p['id_categoria'] ?>">
                <input type="hidden" name="id_proveedor"  value="<?= $p['id_proveedor'] ?>">
                <input type="hidden" name="codigo"        value="<?= htmlspecialchars($p['codigo'] ?? '') ?>">
                <input type="hidden" name="nombre"        value="<?= htmlspecialchars($p['nombre']) ?>">
                <input type="hidden" name="descripcion"   value="<?= htmlspecialchars($p['descripcion'] ?? '') ?>">
                <input type="hidden" name="precio"        value="<?= $p['precio'] ?>">
                <input type="hidden" name="stock_actual"  value="<?= $p['stock_actual'] ?>">
                <input type="hidden" name="stock_minimo"  value="<?= $p['stock_minimo'] ?>">
                <input type="hidden" name="imagen_actual" value="<?= htmlspecialchars($p['imagen'] ?? '') ?>">
                <input type="file" id="img-<?= $p['id_producto'] ?>" name="imagen"
                       accept="image/jpeg,image/png,image/webp,image/gif"
                       onchange="subirImagenDirecta(this, <?= $p['id_producto'] ?>)">
            </form>

            <!-- Botón eliminar imagen (solo si tiene) -->
            <?php if (!empty($p['imagen'])): ?>
            <a href="../../controllers/AdminProductoController.php?accion=eliminarImagen&id=<?= $p['id_producto'] ?>&img=<?= urlencode($p['imagen']) ?>"
               onclick="return confirm('¿Eliminar la imagen de este producto?')"
               class="absolute bottom-2 left-2 w-8 h-8 rounded-xl bg-white/90 hover:bg-rose-100 text-gray-400 hover:text-rose-500 flex items-center justify-center shadow-sm transition"
               title="Eliminar imagen">
                <i class="fas fa-trash text-xs"></i>
            </a>
            <?php endif; ?>
        </div>

        <!-- ── Contenido de la tarjeta ── -->
        <div class="p-4 flex flex-col gap-2.5 flex-1">

            <!-- Nombre -->
            <h3 class="font-extrabold text-gray-800 text-sm leading-tight"><?= htmlspecialchars($p['nombre']) ?></h3>

            <!-- Badge categoría -->
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full w-fit <?= $catColor ?>">
                <?= htmlspecialchars($p['categoria_nombre'] ?: 'Sin categoría') ?>
            </span>

            <!-- Stock -->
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

            <!-- Barra de stock -->
            <?php if ($p['stock_minimo'] > 0):
                $pctStock = min(100, round(($p['stock_actual'] / max($p['stock_minimo'] * 2, 1)) * 100));
                $barColor = $esCritico ? 'bg-red-400' : ($esBajo ? 'bg-amber-400' : 'bg-emerald-400');
            ?>
            <div class="w-full bg-gray-100 rounded-full h-1.5">
                <div class="<?= $barColor ?> h-1.5 rounded-full" style="width:<?= $pctStock ?>%"></div>
            </div>
            <?php endif; ?>

            <!-- Precio -->
            <div class="flex items-baseline gap-1.5 mt-auto">
                <span class="text-xs text-gray-400 font-semibold uppercase tracking-wide">Precio:</span>
                <span class="text-lg font-extrabold text-emerald-600">$<?= number_format($p['precio'], 0, ',', '.') ?></span>
            </div>

            <?php if ($p['codigo']): ?>
            <p class="text-xs text-gray-300 font-mono -mt-1"><?= htmlspecialchars($p['codigo']) ?></p>
            <?php endif; ?>

            <!-- Acciones -->
            <div class="border-t border-gray-100 pt-3 flex items-center gap-2">
                <button onclick='abrirEditar(<?= json_encode($p) ?>)'
                        class="flex-1 flex items-center justify-center gap-1.5 bg-white border border-gray-200 text-emerald-600 hover:bg-emerald-50 hover:border-emerald-300 font-bold text-xs py-2 rounded-xl transition">
                    <i class="fas fa-pen text-xs"></i> Editar
                </button>
                <a href="../../controllers/AdminProductoController.php?accion=toggleEstado&id=<?= $p['id_producto'] ?>&estado=<?= $p['estado'] ?>"
                   class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200 text-amber-500 hover:bg-amber-100 flex items-center justify-center transition flex-shrink-0"
                   title="<?= $p['estado'] ? 'Desactivar' : 'Activar' ?>">
                    <i class="fas <?= $p['estado'] ? 'fa-toggle-on' : 'fa-toggle-off' ?> text-sm"></i>
                </a>
                <a href="../../controllers/AdminProductoController.php?accion=eliminar&id=<?= $p['id_producto'] ?>"
                   onclick="return confirm('¿Eliminar <?= addslashes(htmlspecialchars($p['nombre'])) ?>?')"
                   class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-200 text-rose-400 hover:bg-rose-100 flex items-center justify-center transition flex-shrink-0"
                   title="Eliminar">
                    <i class="fas fa-trash text-xs"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Mensaje sin resultados del filtro -->
<div id="sinResultados" class="hidden text-center py-14">
    <i class="fas fa-search text-4xl text-gray-200 mb-3 block"></i>
    <p class="text-gray-400 font-medium">No se encontraron productos con ese filtro.</p>
</div>

<?php endif; ?>

<!-- Modal Crear -->
<div id="modalCrear" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="bg-violet-50 border-b border-violet-100 px-6 py-4 rounded-t-2xl flex items-center justify-between sticky top-0">
            <div class="flex items-center gap-3 text-violet-700"><i class="fas fa-box-open text-lg"></i><h3 class="font-bold text-lg">Nuevo Producto</h3></div>
            <button onclick="document.getElementById('modalCrear').classList.add('hidden')" class="text-violet-400 hover:text-violet-700 text-xl"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminProductoController.php?accion=crear" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Nombre *</label>
                    <input type="text" name="nombre" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Código</label>
                    <input type="text" name="codigo" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Precio *</label>
                    <input type="number" name="precio" step="0.01" min="0" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Categoría *</label>
                    <select name="id_categoria" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50">
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Proveedor</label>
                    <select name="id_proveedor" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50">
                        <option value="">Sin proveedor</option>
                        <?php foreach ($proveedores as $prov): ?>
                        <option value="<?= $prov['id_proveedor'] ?>"><?= htmlspecialchars($prov['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Stock Actual</label>
                    <input type="number" name="stock_actual" min="0" value="0" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Stock Mínimo</label>
                    <input type="number" name="stock_minimo" min="0" value="5" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div class="col-span-2">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Descripción</label>
                    <textarea name="descripcion" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-400 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
                </div>
                <!-- Imagen -->
                <div class="col-span-2">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">
                        <i class="fas fa-image text-violet-400 mr-1"></i>Imagen del Producto
                    </label>
                    <div id="dropZonaCrear"
                         class="border-2 border-dashed border-violet-200 rounded-2xl p-5 text-center cursor-pointer hover:border-violet-400 hover:bg-violet-50/30 transition"
                         onclick="document.getElementById('imgCrear').click()"
                         ondragover="event.preventDefault(); this.classList.add('border-violet-400','bg-violet-50/30')"
                         ondragleave="this.classList.remove('border-violet-400','bg-violet-50/30')"
                         ondrop="soltarImagen(event,'imgCrear','prevCrear','dropZonaCrear')">
                        <img id="prevCrear" src="" alt="" class="hidden w-full max-h-36 object-contain rounded-xl mb-2 mx-auto">
                        <div id="textoCrear">
                            <i class="fas fa-cloud-arrow-up text-2xl text-violet-300 mb-1 block"></i>
                            <p class="text-xs text-gray-500 font-medium">Arrastra una imagen o <span class="text-violet-500 font-bold">haz clic</span></p>
                            <p class="text-xs text-gray-400 mt-0.5">JPG, PNG, WEBP, GIF — máx. 3 MB</p>
                        </div>
                        <input type="file" id="imgCrear" name="imagen" accept="image/*" class="hidden"
                               onchange="previsualizarImagen(this,'prevCrear','textoCrear')">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalCrear').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-600 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm card-lavender text-violet-800 rounded-xl font-bold hover:opacity-90 shadow-lg shadow-violet-100">Crear Producto</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div id="modalEditar" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="bg-sky-50 border-b border-sky-100 px-6 py-4 rounded-t-2xl flex items-center justify-between sticky top-0">
            <div class="flex items-center gap-3 text-sky-700"><i class="fas fa-pen text-lg"></i><h3 class="font-bold text-lg">Editar Producto</h3></div>
            <button onclick="document.getElementById('modalEditar').classList.add('hidden')" class="text-sky-400 hover:text-sky-700 text-xl"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminProductoController.php?accion=editar" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            <input type="hidden" name="id_producto"   id="ep_id">
            <input type="hidden" name="imagen_actual" id="ep_imagen_actual">
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Nombre *</label>
                    <input type="text" name="nombre" id="ep_nombre" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Código</label>
                    <input type="text" name="codigo" id="ep_codigo" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Precio *</label>
                    <input type="number" name="precio" id="ep_precio" step="0.01" min="0" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Categoría *</label>
                    <select name="id_categoria" id="ep_categoria" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50">
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Proveedor</label>
                    <select name="id_proveedor" id="ep_proveedor" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50">
                        <option value="">Sin proveedor</option>
                        <?php foreach ($proveedores as $prov): ?>
                        <option value="<?= $prov['id_proveedor'] ?>"><?= htmlspecialchars($prov['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Stock Actual</label>
                    <input type="number" name="stock_actual" id="ep_stock_actual" min="0" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Stock Mínimo</label>
                    <input type="number" name="stock_minimo" id="ep_stock_minimo" min="0" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div class="col-span-2">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">Descripción</label>
                    <textarea name="descripcion" id="ep_descripcion" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-400 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
                </div>
                <!-- Imagen -->
                <div class="col-span-2">
                    <label class="text-xs font-bold text-gray-600 block mb-1.5">
                        <i class="fas fa-image text-sky-400 mr-1"></i>Imagen del Producto
                    </label>
                    <!-- Preview imagen actual -->
                    <div id="ep_img_actual_wrap" class="hidden mb-3 relative w-full">
                        <img id="ep_img_actual" src="" alt="Imagen actual"
                             class="w-full max-h-36 object-contain rounded-2xl border border-gray-200 bg-gray-50">
                        <span class="absolute top-2 left-2 bg-sky-100 text-sky-600 text-[10px] font-bold px-2 py-0.5 rounded-full">Imagen actual</span>
                    </div>
                    <!-- Zona de drop para nueva imagen -->
                    <div id="dropZonaEditar"
                         class="border-2 border-dashed border-sky-200 rounded-2xl p-5 text-center cursor-pointer hover:border-sky-400 hover:bg-sky-50/30 transition"
                         onclick="document.getElementById('imgEditar').click()"
                         ondragover="event.preventDefault(); this.classList.add('border-sky-400','bg-sky-50/30')"
                         ondragleave="this.classList.remove('border-sky-400','bg-sky-50/30')"
                         ondrop="soltarImagen(event,'imgEditar','prevEditar','dropZonaEditar')">
                        <img id="prevEditar" src="" alt="" class="hidden w-full max-h-36 object-contain rounded-xl mb-2 mx-auto">
                        <div id="textoEditar">
                            <i class="fas fa-arrow-up-from-bracket text-xl text-sky-300 mb-1 block"></i>
                            <p class="text-xs text-gray-500 font-medium">Arrastra o <span class="text-sky-500 font-bold">haz clic</span> para cambiar la imagen</p>
                            <p class="text-xs text-gray-400 mt-0.5">JPG, PNG, WEBP, GIF — máx. 3 MB</p>
                        </div>
                        <input type="file" id="imgEditar" name="imagen" accept="image/*" class="hidden"
                               onchange="previsualizarImagen(this,'prevEditar','textoEditar')">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalEditar').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-600 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm card-sky text-blue-800 rounded-xl font-bold hover:opacity-90 shadow-lg shadow-sky-100">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Filtrado de tarjetas ─────────────────────────────────────────────
function filtrarTarjetas() {
    const q       = document.getElementById('buscarCard').value.toLowerCase().trim();
    const estado  = document.getElementById('filtroEstado').value;
    const catFilt = document.getElementById('filtroCategoria').value.toLowerCase();
    const cards   = document.querySelectorAll('.producto-card');
    let visibles  = 0;

    cards.forEach(card => {
        const nombre    = card.dataset.nombre    || '';
        const codigo    = card.dataset.codigo    || '';
        const categoria = card.dataset.categoria || '';
        const cardEst   = card.dataset.estado    || '';
        const cardStock = card.dataset.stock     || '';

        const matchQ   = !q      || nombre.includes(q) || codigo.includes(q) || categoria.includes(q);
        const matchCat = !catFilt || categoria === catFilt;
        let   matchEst = true;

        if (estado === 'activo')   matchEst = cardEst   === 'activo';
        if (estado === 'inactivo') matchEst = cardEst   === 'inactivo';
        if (estado === 'bajo')     matchEst = cardStock  === 'bajo';
        if (estado === 'agotado')  matchEst = cardStock  === 'agotado';

        const visible = matchQ && matchCat && matchEst;
        card.style.display = visible ? '' : 'none';
        if (visible) visibles++;
    });

    const sinRes = document.getElementById('sinResultados');
    if (sinRes) sinRes.classList.toggle('hidden', visibles > 0);
}

// ── Abrir modal editar ───────────────────────────────────────────────
function abrirEditar(p) {
    document.getElementById('ep_id').value           = p.id_producto;
    document.getElementById('ep_nombre').value       = p.nombre;
    document.getElementById('ep_codigo').value       = p.codigo || '';
    document.getElementById('ep_precio').value       = p.precio;
    document.getElementById('ep_categoria').value    = p.id_categoria || '';
    document.getElementById('ep_proveedor').value    = p.id_proveedor || '';
    document.getElementById('ep_stock_actual').value = p.stock_actual;
    document.getElementById('ep_stock_minimo').value = p.stock_minimo;
    document.getElementById('ep_descripcion').value  = p.descripcion || '';
    document.getElementById('ep_imagen_actual').value = p.imagen || '';

    // Mostrar imagen actual si existe
    const wrap   = document.getElementById('ep_img_actual_wrap');
    const imgEl  = document.getElementById('ep_img_actual');
    if (p.imagen) {
        imgEl.src = '../../' + p.imagen;
        wrap.classList.remove('hidden');
    } else {
        wrap.classList.add('hidden');
        imgEl.src = '';
    }

    // Limpiar preview de nueva imagen
    const prev  = document.getElementById('prevEditar');
    const texto = document.getElementById('textoEditar');
    prev.classList.add('hidden');
    prev.src = '';
    texto.classList.remove('hidden');
    document.getElementById('imgEditar').value = '';

    document.getElementById('modalEditar').classList.remove('hidden');
}

// ── Previsualizar imagen seleccionada ────────────────────────────────
function previsualizarImagen(input, prevId, textoId) {
    const file = input.files[0];
    if (!file) return;

    // Validar tamaño en el cliente (3 MB)
    if (file.size > 3 * 1024 * 1024) {
        Swal.fire({
            icon: 'warning', title: 'Imagen muy grande',
            text: 'La imagen no puede superar 3 MB.',
            confirmButtonColor: '#a78bfa', customClass: { popup: 'rounded-3xl' }
        });
        input.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = e => {
        const prev  = document.getElementById(prevId);
        const texto = document.getElementById(textoId);
        prev.src = e.target.result;
        prev.classList.remove('hidden');
        texto.classList.add('hidden');
    };
    reader.readAsDataURL(file);
}

// ── Drag & drop de imagen ────────────────────────────────────────────
function soltarImagen(event, inputId, prevId, zonaId) {
    event.preventDefault();
    document.getElementById(zonaId).classList.remove('border-violet-400','bg-violet-50/30','border-sky-400','bg-sky-50/30');
    const file = event.dataTransfer.files[0];
    if (!file || !file.type.startsWith('image/')) return;
    const input    = document.getElementById(inputId);
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
    previsualizarImagen(input, prevId, inputId === 'imgCrear' ? 'textoCrear' : 'textoEditar');
}

// ── Subir imagen directamente desde el botón de la tarjeta ──────────
function subirImagenDirecta(input, idProducto) {
    if (!input.files[0]) return;
    if (input.files[0].size > 3 * 1024 * 1024) {
        Swal.fire({ icon:'warning', title:'Imagen muy grande', text:'Máximo 3 MB.', confirmButtonColor:'#a78bfa', customClass:{popup:'rounded-3xl'} });
        input.value = '';
        return;
    }
    // Enviar el formulario oculto de la tarjeta
    document.getElementById('formImg-' + idProducto).submit();
}

// ── Alertas automáticas al cargar ────────────────────────────────────
<?php
$criticos = array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] == 0);
$bajos    = array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] > 0 && $p['stock_actual'] <= $p['stock_minimo']);
?>

<?php if (!empty($criticos)): ?>
window.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: 'error',
        title: '🚨 ¡Productos Agotados!',
        html: `
            <p class="text-gray-600 mb-3">Los siguientes productos tienen <strong>stock = 0</strong>:</p>
            <ul class="text-left text-sm space-y-1">
                <?php foreach ($criticos as $p): ?>
                <li class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-red-500 flex-shrink-0"></span>
                    <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                </li>
                <?php endforeach; ?>
            </ul>
        `,
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#f87171',
        customClass: { popup: 'rounded-3xl text-left' }
    });
});
<?php elseif (!empty($bajos)): ?>
window.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: 'warning',
        title: '⚠️ Stock Bajo',
        html: `
            <p class="text-gray-600 mb-3">Estos productos están por debajo del mínimo:</p>
            <ul class="text-left text-sm space-y-1">
                <?php foreach ($bajos as $p): ?>
                <li class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                    <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                    <span class="text-gray-400">(<?= $p['stock_actual'] ?> uds.)</span>
                </li>
                <?php endforeach; ?>
            </ul>
        `,
        confirmButtonText: 'Revisar',
        confirmButtonColor: '#fbbf24',
        customClass: { popup: 'rounded-3xl text-left' }
    });
});
<?php endif; ?>
</script>
<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
