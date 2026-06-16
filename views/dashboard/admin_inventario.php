<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Inventario.php';
require_once __DIR__ . '/../../models/Producto.php';

$db              = (new Database())->conectar();
$inventario      = new Inventario($db);
$movimientos     = $inventario->obtenerMovimientos(100);
$resumen         = $inventario->resumenStock();
$productosStock  = $inventario->obtenerProductosConStock();   // productos con estado_stock
$productos       = (new Producto($db))->obtenerTodos();       // para el select del modal

$titulo = 'Inventario'; $pagina = 'inventario';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Inventario</h1>
        <p class="text-gray-400 text-sm mt-0.5">Stock en tiempo real — cada movimiento actualiza los productos automáticamente</p>
    </div>
    <button onclick="document.getElementById('modalMovimiento').classList.remove('hidden')"
            class="flex items-center gap-2 bg-orange-300 hover:bg-orange-400 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-orange-200">
        <i class="fas fa-plus"></i> Registrar Movimiento
    </button>
</div>

<!-- Tarjetas resumen pastel -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card-sky rounded-2xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-3 -bottom-3 w-14 h-14 rounded-full bg-white/40"></div>
        <div class="relative z-10">
            <div class="w-9 h-9 rounded-xl bg-white/60 flex items-center justify-center mb-2"><i class="fas fa-box-open text-blue-700"></i></div>
            <p class="text-2xl font-extrabold text-blue-800"><?= $resumen['total_productos'] ?? 0 ?></p>
            <p class="text-xs text-blue-700 font-semibold">Productos Activos</p>
        </div>
    </div>
    <div class="card-mint rounded-2xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-3 -bottom-3 w-14 h-14 rounded-full bg-white/40"></div>
        <div class="relative z-10">
            <div class="w-9 h-9 rounded-xl bg-white/60 flex items-center justify-center mb-2"><i class="fas fa-cubes text-emerald-700"></i></div>
            <p class="text-2xl font-extrabold text-emerald-800"><?= number_format($resumen['total_unidades'] ?? 0) ?></p>
            <p class="text-xs text-emerald-700 font-semibold">Total Unidades</p>
        </div>
    </div>
    <div class="<?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'card-rose' : 'card-teal' ?> rounded-2xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-3 -bottom-3 w-14 h-14 rounded-full bg-white/40"></div>
        <div class="relative z-10">
            <div class="w-9 h-9 rounded-xl bg-white/60 flex items-center justify-center mb-2">
                <i class="fas fa-triangle-exclamation <?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'text-rose-700' : 'text-teal-700' ?>"></i>
            </div>
            <p class="text-2xl font-extrabold <?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'text-rose-800' : 'text-teal-800' ?>"><?= $resumen['stock_bajo'] ?? 0 ?></p>
            <p class="text-xs <?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'text-rose-700' : 'text-teal-700' ?> font-semibold">Stock Bajo</p>
        </div>
    </div>
    <div class="card-lavender rounded-2xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-3 -bottom-3 w-14 h-14 rounded-full bg-white/40"></div>
        <div class="relative z-10">
            <div class="w-9 h-9 rounded-xl bg-white/60 flex items-center justify-center mb-2"><i class="fas fa-dollar-sign text-violet-700"></i></div>
            <p class="text-xl font-extrabold text-violet-800">$<?= number_format($resumen['valor_inventario'] ?? 0, 0) ?></p>
            <p class="text-xs text-violet-700 font-semibold">Valor Total</p>
        </div>
    </div>
</div>

<!-- ── STOCK POR PRODUCTO ─────────────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100 mb-6">
    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="font-bold text-gray-700 flex items-center gap-2">
            <i class="fas fa-boxes-stacked text-orange-400"></i>
            Stock Actual por Producto
        </h2>
        <div class="relative max-w-xs">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscarStock" placeholder="Buscar producto..."
                   oninput="filtrarStock()"
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-300 bg-gray-50 focus:bg-white transition">
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">Producto</th>
                    <th class="px-5 py-3.5 text-left font-bold">Categoría</th>
                    <th class="px-5 py-3.5 text-left font-bold">Código</th>
                    <th class="px-5 py-3.5 text-left font-bold">Stock Actual</th>
                    <th class="px-5 py-3.5 text-left font-bold">Mínimo</th>
                    <th class="px-5 py-3.5 text-left font-bold">Nivel</th>
                    <th class="px-5 py-3.5 text-left font-bold">Precio Unit.</th>
                    <th class="px-5 py-3.5 text-left font-bold">Valor Stock</th>
                    <th class="px-5 py-3.5 text-left font-bold">Acción</th>
                </tr>
            </thead>
            <tbody id="tablaStock" class="divide-y divide-gray-50">
            <?php if (empty($productosStock)): ?>
                <tr><td colspan="9" class="px-5 py-10 text-center text-gray-300">No hay productos activos.</td></tr>
            <?php else: foreach ($productosStock as $p):
                $esCritico = $p['estado_stock'] === 'agotado';
                $esBajo    = $p['estado_stock'] === 'bajo';
                $pct       = $p['stock_minimo'] > 0
                    ? min(100, round(($p['stock_actual'] / max($p['stock_minimo'] * 2, 1)) * 100))
                    : 100;
                $barColor  = $esCritico ? 'bg-red-400' : ($esBajo ? 'bg-amber-400' : 'bg-emerald-400');
                $rowBg     = $esCritico ? 'bg-red-50/40' : ($esBajo ? 'bg-amber-50/30' : '');
            ?>
                <tr class="hover:bg-orange-50/30 transition-colors <?= $rowBg ?>" data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?>">
                    <td class="px-5 py-3.5 font-semibold text-gray-800"><?= htmlspecialchars($p['nombre']) ?></td>
                    <td class="px-5 py-3.5">
                        <span class="bg-sky-100 text-sky-700 text-xs font-bold px-2 py-0.5 rounded-full"><?= htmlspecialchars($p['categoria_nombre'] ?: '—') ?></span>
                    </td>
                    <td class="px-5 py-3.5 text-gray-400 font-mono text-xs"><?= htmlspecialchars($p['codigo'] ?: '—') ?></td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-2">
                            <span id="stock-<?= $p['id_producto'] ?>" class="text-lg font-extrabold <?= $esCritico ? 'text-red-600' : ($esBajo ? 'text-amber-600' : 'text-emerald-600') ?>">
                                <?= $p['stock_actual'] ?>
                            </span>
                            <span class="text-xs text-gray-400">uds.</span>
                        </div>
                        <div class="w-24 bg-gray-100 rounded-full h-1.5 mt-1">
                            <div id="bar-<?= $p['id_producto'] ?>" class="<?= $barColor ?> h-1.5 rounded-full transition-all duration-500" style="width:<?= $pct ?>%"></div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-gray-500 text-sm"><?= $p['stock_minimo'] ?> uds.</td>
                    <td class="px-5 py-3.5">
                        <?php if ($esCritico): ?>
                            <span class="inline-flex items-center gap-1 bg-red-100 text-red-600 text-xs font-bold px-2.5 py-1 rounded-full">
                                <i class="fas fa-circle-xmark text-[10px]"></i> Agotado
                            </span>
                        <?php elseif ($esBajo): ?>
                            <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-600 text-xs font-bold px-2.5 py-1 rounded-full">
                                <i class="fas fa-triangle-exclamation text-[10px]"></i> Bajo
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-600 text-xs font-bold px-2.5 py-1 rounded-full">
                                <i class="fas fa-check text-[10px]"></i> OK
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-600 font-semibold">$<?= number_format($p['precio'], 0, ',', '.') ?></td>
                    <td class="px-5 py-3.5 font-bold text-gray-700">$<?= number_format($p['precio'] * $p['stock_actual'], 0, ',', '.') ?></td>
                    <td class="px-5 py-3.5">
                        <button onclick="abrirMovimientoRapido(<?= $p['id_producto'] ?>, '<?= addslashes(htmlspecialchars($p['nombre'])) ?>', <?= $p['stock_actual'] ?>)"
                                class="flex items-center gap-1.5 bg-orange-100 text-orange-600 hover:bg-orange-200 text-xs font-bold px-3 py-1.5 rounded-xl transition">
                            <i class="fas fa-arrows-up-down text-xs"></i> Mover
                        </button>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── HISTORIAL DE MOVIMIENTOS ──────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="font-bold text-gray-600 text-sm flex items-center gap-2">
            <i class="fas fa-clock-rotate-left text-orange-400"></i> Historial de Movimientos
        </h2>
        <div class="relative max-w-xs">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscar" placeholder="Buscar..." onkeyup="filtrar('tablaBody','buscar')"
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-300 bg-gray-50 focus:bg-white transition">
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">Fecha</th>
                    <th class="px-5 py-3.5 text-left font-bold">Producto</th>
                    <th class="px-5 py-3.5 text-left font-bold">Tipo</th>
                    <th class="px-5 py-3.5 text-left font-bold">Cantidad</th>
                    <th class="px-5 py-3.5 text-left font-bold">Usuario</th>
                    <th class="px-5 py-3.5 text-left font-bold">Observación</th>
                </tr>
            </thead>
            <tbody id="tablaBody" class="divide-y divide-gray-50">
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="6" class="px-5 py-14 text-center text-gray-400"><i class="fas fa-warehouse text-4xl mb-3 block opacity-30"></i>No hay movimientos registrados.</td></tr>
            <?php else: foreach ($movimientos as $m): ?>
                <tr class="hover:bg-orange-50/40 transition-colors">
                    <td class="px-5 py-3.5 text-gray-500 text-xs font-mono"><?= date('d/m/Y H:i', strtotime($m['fecha_movimiento'])) ?></td>
                    <td class="px-5 py-3.5 font-semibold text-gray-700">
                        <?= htmlspecialchars($m['producto_nombre'] ?? '—') ?>
                        <?php if ($m['producto_codigo']): ?>
                        <span class="text-xs text-gray-400 font-mono ml-1">(<?= htmlspecialchars($m['producto_codigo']) ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <?php
                        $tipos = [
                            'entrada' => 'bg-emerald-100 text-emerald-700',
                            'salida'  => 'bg-rose-100 text-rose-600',
                            'ajuste'  => 'bg-sky-100 text-sky-700',
                        ];
                        $cls = $tipos[$m['tipo_movimiento']] ?? 'bg-gray-100 text-gray-600';
                        ?>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full <?= $cls ?>">
                            <?= ucfirst($m['tipo_movimiento']) ?>
                        </span>
                    </td>
                    <td class="px-5 py-3.5 font-bold text-base <?= $m['tipo_movimiento']==='salida' ? 'text-rose-500' : 'text-emerald-600' ?>">
                        <?= $m['tipo_movimiento']==='salida' ? '−' : '+' ?><?= $m['cantidad'] ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-600"><?= htmlspecialchars(($m['usuario_nombres']??'').' '.($m['usuario_apellidos']??'')) ?></td>
                    <td class="px-5 py-3.5 text-gray-500 text-xs"><?= htmlspecialchars($m['observacion'] ?: '—') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Movimiento -->
<div id="modalMovimiento" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-md border border-orange-100">
        <div class="bg-orange-50 border-b border-orange-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-orange-200 flex items-center justify-center"><i class="fas fa-warehouse text-orange-700"></i></div>
                <div>
                    <h3 class="font-bold text-gray-700">Registrar Movimiento</h3>
                    <p id="modalSubtitulo" class="text-xs text-gray-400"></p>
                </div>
            </div>
            <button onclick="cerrarModal()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminInventarioController.php?accion=registrar" method="POST" class="p-6 space-y-4">
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Producto *</label>
                <select name="id_producto" id="selectProducto" required
                        onchange="actualizarStockInfo(this.value)"
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-orange-300 outline-none bg-gray-50">
                    <option value="">Seleccionar producto...</option>
                    <?php foreach ($productos as $p): ?>
                    <option value="<?= $p['id_producto'] ?>"
                            data-stock="<?= $p['stock_actual'] ?>"
                            data-minimo="<?= $p['stock_minimo'] ?>">
                        <?= htmlspecialchars($p['nombre']) ?> — Stock: <?= $p['stock_actual'] ?> uds.
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Info de stock actual del producto seleccionado -->
            <div id="infoStock" class="hidden bg-gray-50 rounded-2xl p-4 border border-gray-200">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-gray-500">Stock actual</span>
                    <span id="infoStockValor" class="text-xl font-extrabold text-gray-700">— uds.</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div id="infoStockBarra" class="bg-emerald-400 h-2 rounded-full transition-all duration-300" style="width:0%"></div>
                </div>
                <div class="flex justify-between mt-1">
                    <span class="text-xs text-gray-400">0</span>
                    <span id="infoStockMinimo" class="text-xs text-gray-400">mín: —</span>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold text-gray-500 block mb-2">Tipo de Movimiento *</label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_movimiento" value="entrada" id="tipoEntrada" class="sr-only peer" required onchange="actualizarPreview()">
                        <div class="peer-checked:bg-emerald-100 peer-checked:border-emerald-400 peer-checked:text-emerald-700 border-2 border-gray-200 rounded-2xl p-3 text-center text-xs font-bold text-gray-500 hover:border-emerald-200 transition">
                            <i class="fas fa-arrow-down block mb-1 text-base text-emerald-500"></i>Entrada
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_movimiento" value="salida" id="tipoSalida" class="sr-only peer" onchange="actualizarPreview()">
                        <div class="peer-checked:bg-rose-100 peer-checked:border-rose-400 peer-checked:text-rose-600 border-2 border-gray-200 rounded-2xl p-3 text-center text-xs font-bold text-gray-500 hover:border-rose-200 transition">
                            <i class="fas fa-arrow-up block mb-1 text-base text-rose-500"></i>Salida
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_movimiento" value="ajuste" id="tipoAjuste" class="sr-only peer" onchange="actualizarPreview()">
                        <div class="peer-checked:bg-sky-100 peer-checked:border-sky-400 peer-checked:text-sky-600 border-2 border-gray-200 rounded-2xl p-3 text-center text-xs font-bold text-gray-500 hover:border-sky-200 transition">
                            <i class="fas fa-sliders block mb-1 text-base text-sky-500"></i>Ajuste
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Cantidad *</label>
                <input type="number" name="cantidad" id="inputCantidad" min="1" required
                       oninput="actualizarPreview()"
                       class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-orange-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>

            <!-- Preview del resultado -->
            <div id="previewResultado" class="hidden bg-blue-50 border border-blue-200 rounded-2xl p-3 text-center">
                <p class="text-xs text-blue-600 font-semibold">Resultado estimado</p>
                <p class="text-lg font-extrabold text-blue-700 mt-1" id="previewTexto">—</p>
            </div>

            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Observación</label>
                <textarea name="observacion" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-orange-300 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="cerrarModal()" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-orange-300 hover:bg-orange-400 text-white rounded-xl font-bold transition shadow-sm">
                    <i class="fas fa-check mr-1"></i> Registrar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Filtros de tabla ─────────────────────────────────────────────────
function filtrar(tbodyId, inputId) {
    const q = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll('#'+tbodyId+' tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
function filtrarStock() {
    const q = document.getElementById('buscarStock').value.toLowerCase();
    document.querySelectorAll('#tablaStock tr').forEach(tr => {
        tr.style.display = (tr.dataset.nombre || '').includes(q) ? '' : 'none';
    });
}

// ── Modal ────────────────────────────────────────────────────────────
function cerrarModal() {
    document.getElementById('modalMovimiento').classList.add('hidden');
    document.getElementById('infoStock').classList.add('hidden');
    document.getElementById('previewResultado').classList.add('hidden');
    document.getElementById('selectProducto').value = '';
    document.getElementById('inputCantidad').value  = '';
    document.querySelectorAll('input[name="tipo_movimiento"]').forEach(r => r.checked = false);
}

// Abrir modal con producto preseleccionado (desde botón "Mover" en la tabla)
function abrirMovimientoRapido(idProducto, nombre, stockActual) {
    document.getElementById('modalMovimiento').classList.remove('hidden');
    document.getElementById('selectProducto').value = idProducto;
    document.getElementById('modalSubtitulo').textContent = nombre;
    actualizarStockInfo(idProducto);
}

// Actualizar info de stock al cambiar producto en el select
function actualizarStockInfo(idProducto) {
    if (!idProducto) {
        document.getElementById('infoStock').classList.add('hidden');
        return;
    }
    const opt    = document.querySelector(`#selectProducto option[value="${idProducto}"]`);
    const stock  = parseInt(opt?.dataset.stock  ?? 0);
    const minimo = parseInt(opt?.dataset.minimo ?? 0);

    document.getElementById('infoStock').classList.remove('hidden');
    document.getElementById('infoStockValor').textContent  = stock + ' uds.';
    document.getElementById('infoStockMinimo').textContent = 'mín: ' + minimo;

    const pct      = minimo > 0 ? Math.min(100, Math.round((stock / (minimo * 2)) * 100)) : 100;
    const barColor = stock === 0 ? 'bg-red-400' : (stock <= minimo ? 'bg-amber-400' : 'bg-emerald-400');
    const barra    = document.getElementById('infoStockBarra');
    barra.className = barColor + ' h-2 rounded-full transition-all duration-300';
    barra.style.width = pct + '%';

    actualizarPreview();
}

// Preview del stock resultante
function actualizarPreview() {
    const idProducto = document.getElementById('selectProducto').value;
    const cantidad   = parseInt(document.getElementById('inputCantidad').value) || 0;
    const tipo       = document.querySelector('input[name="tipo_movimiento"]:checked')?.value;
    const preview    = document.getElementById('previewResultado');
    const texto      = document.getElementById('previewTexto');

    if (!idProducto || !cantidad || !tipo) {
        preview.classList.add('hidden');
        return;
    }

    const opt   = document.querySelector(`#selectProducto option[value="${idProducto}"]`);
    const stock = parseInt(opt?.dataset.stock ?? 0);
    let   nuevo, color, icono;

    if (tipo === 'entrada') {
        nuevo = stock + cantidad;
        color = 'text-emerald-700';
        icono = '📦 +' + cantidad + ' →';
    } else if (tipo === 'salida') {
        nuevo = stock - cantidad;
        color = nuevo < 0 ? 'text-red-600' : 'text-rose-600';
        icono = '📤 −' + cantidad + ' →';
        if (nuevo < 0) {
            texto.textContent = '⚠️ Stock insuficiente (' + stock + ' disponibles)';
            texto.className   = 'text-base font-extrabold text-red-600 mt-1';
            preview.classList.remove('hidden');
            return;
        }
    } else {
        nuevo = cantidad;
        color = 'text-sky-700';
        icono = '🔧 Ajuste →';
    }

    texto.textContent = icono + ' ' + nuevo + ' uds.';
    texto.className   = 'text-lg font-extrabold mt-1 ' + color;
    preview.classList.remove('hidden');
}
</script>
<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
