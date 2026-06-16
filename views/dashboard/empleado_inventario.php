<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'empleado') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Inventario.php';
require_once __DIR__ . '/../../models/Producto.php';

$db          = (new Database())->conectar();
$inventario  = new Inventario($db);
$movimientos = $inventario->obtenerMovimientos(100);
$resumen     = $inventario->resumenStock();
$productos   = (new Producto($db))->obtenerTodos();

$titulo = 'Inventario'; $pagina = 'inventario';
include __DIR__ . '/../layouts/navbar_empleado.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Inventario</h1>
        <p class="text-gray-400 text-sm mt-0.5">Registra entradas, salidas y ajustes de stock</p>
    </div>
    <button onclick="document.getElementById('modalMovimiento').classList.remove('hidden')"
            class="flex items-center gap-2 bg-emerald-400 hover:bg-emerald-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-emerald-200">
        <i class="fas fa-plus"></i> Registrar Movimiento
    </button>
</div>

<!-- Tarjetas resumen -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-4 border border-sky-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-box-open text-sky-500"></i></div>
        <div><p class="text-2xl font-extrabold text-gray-700"><?= $resumen['total_productos'] ?? 0 ?></p><p class="text-xs text-gray-400 font-semibold">Productos</p></div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-emerald-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-cubes text-emerald-500"></i></div>
        <div><p class="text-2xl font-extrabold text-gray-700"><?= number_format($resumen['total_unidades'] ?? 0) ?></p><p class="text-xs text-gray-400 font-semibold">Unidades</p></div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-<?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'red' : 'teal' ?>-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-<?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'red' : 'teal' ?>-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-triangle-exclamation text-<?= ($resumen['stock_bajo'] ?? 0) > 0 ? 'red' : 'teal' ?>-500"></i>
        </div>
        <div><p class="text-2xl font-extrabold text-gray-700"><?= $resumen['stock_bajo'] ?? 0 ?></p><p class="text-xs text-gray-400 font-semibold">Stock Bajo</p></div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-violet-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-dollar-sign text-violet-500"></i></div>
        <div><p class="text-lg font-extrabold text-gray-700">$<?= number_format($resumen['valor_inventario'] ?? 0, 0, ',', '.') ?></p><p class="text-xs text-gray-400 font-semibold">Valor Total</p></div>
    </div>
</div>

<!-- Tabla movimientos -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="font-bold text-gray-600 text-sm flex items-center gap-2">
            <i class="fas fa-clock-rotate-left text-emerald-400"></i> Últimos Movimientos
        </h2>
        <div class="relative max-w-xs">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscar" placeholder="Buscar..." onkeyup="filtrar()"
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-300 bg-gray-50 focus:bg-white transition">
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
                    <th class="px-5 py-3.5 text-left font-bold">Registrado por</th>
                    <th class="px-5 py-3.5 text-left font-bold">Observación</th>
                </tr>
            </thead>
            <tbody id="tablaBody" class="divide-y divide-gray-50">
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="6" class="px-5 py-14 text-center text-gray-300"><i class="fas fa-warehouse text-4xl mb-3 block"></i>No hay movimientos registrados.</td></tr>
            <?php else: foreach ($movimientos as $m): ?>
                <tr class="hover:bg-emerald-50/40 transition-colors">
                    <td class="px-5 py-3.5 text-gray-400 text-xs font-mono"><?= date('d/m/Y H:i', strtotime($m['fecha_movimiento'])) ?></td>
                    <td class="px-5 py-3.5 font-semibold text-gray-700">
                        <?= htmlspecialchars($m['producto_nombre'] ?? '—') ?>
                        <?php if ($m['producto_codigo']): ?>
                        <span class="text-xs text-gray-300 font-mono ml-1">(<?= htmlspecialchars($m['producto_codigo']) ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <?php
                        $tipos = ['entrada'=>'bg-emerald-100 text-emerald-600','salida'=>'bg-rose-100 text-rose-500','ajuste'=>'bg-sky-100 text-sky-600'];
                        $cls   = $tipos[$m['tipo_movimiento']] ?? 'bg-gray-100 text-gray-500';
                        ?>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full <?= $cls ?>"><?= ucfirst($m['tipo_movimiento']) ?></span>
                    </td>
                    <td class="px-5 py-3.5 font-bold text-base <?= $m['tipo_movimiento']==='salida' ? 'text-rose-400' : 'text-emerald-500' ?>">
                        <?= $m['tipo_movimiento']==='salida' ? '−' : '+' ?><?= $m['cantidad'] ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-500 text-sm"><?= htmlspecialchars(($m['usuario_nombres']??'').' '.($m['usuario_apellidos']??'')) ?></td>
                    <td class="px-5 py-3.5 text-gray-400 text-xs"><?= htmlspecialchars($m['observacion'] ?: '—') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Registrar Movimiento -->
<div id="modalMovimiento" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-md border border-emerald-100">
        <div class="bg-emerald-50 border-b border-emerald-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-200 flex items-center justify-center"><i class="fas fa-warehouse text-emerald-600"></i></div>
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
                        class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50">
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

            <!-- Info stock actual -->
            <div id="infoStock" class="hidden bg-gray-50 rounded-2xl p-4 border border-gray-200">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-gray-500">Stock actual</span>
                    <span id="infoStockValor" class="text-xl font-extrabold text-gray-700">—</span>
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
                        <input type="radio" name="tipo_movimiento" value="entrada" class="sr-only peer" required onchange="actualizarPreview()">
                        <div class="peer-checked:bg-emerald-100 peer-checked:border-emerald-300 peer-checked:text-emerald-700 border-2 border-gray-200 rounded-2xl p-3 text-center text-xs font-bold text-gray-500 hover:border-emerald-200 transition">
                            <i class="fas fa-arrow-down block mb-1 text-base text-emerald-500"></i>Entrada
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_movimiento" value="salida" class="sr-only peer" onchange="actualizarPreview()">
                        <div class="peer-checked:bg-rose-100 peer-checked:border-rose-300 peer-checked:text-rose-600 border-2 border-gray-200 rounded-2xl p-3 text-center text-xs font-bold text-gray-500 hover:border-rose-200 transition">
                            <i class="fas fa-arrow-up block mb-1 text-base text-rose-500"></i>Salida
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_movimiento" value="ajuste" class="sr-only peer" onchange="actualizarPreview()">
                        <div class="peer-checked:bg-sky-100 peer-checked:border-sky-300 peer-checked:text-sky-600 border-2 border-gray-200 rounded-2xl p-3 text-center text-xs font-bold text-gray-500 hover:border-sky-200 transition">
                            <i class="fas fa-sliders block mb-1 text-base text-sky-500"></i>Ajuste
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Cantidad *</label>
                <input type="number" name="cantidad" id="inputCantidad" min="1" required
                       oninput="actualizarPreview()"
                       class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>

            <!-- Preview resultado -->
            <div id="previewResultado" class="hidden bg-blue-50 border border-blue-200 rounded-2xl p-3 text-center">
                <p class="text-xs text-blue-600 font-semibold">Resultado estimado</p>
                <p class="text-lg font-extrabold text-blue-700 mt-1" id="previewTexto">—</p>
            </div>

            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Observación</label>
                <textarea name="observacion" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="cerrarModal()" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-emerald-400 hover:bg-emerald-500 text-white rounded-xl font-bold transition shadow-sm">
                    <i class="fas fa-check mr-1"></i> Registrar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function filtrar() {
    const q = document.getElementById('buscar').value.toLowerCase();
    document.querySelectorAll('#tablaBody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
function cerrarModal() {
    document.getElementById('modalMovimiento').classList.add('hidden');
    document.getElementById('infoStock').classList.add('hidden');
    document.getElementById('previewResultado').classList.add('hidden');
    document.getElementById('selectProducto').value = '';
    document.getElementById('inputCantidad').value  = '';
    document.querySelectorAll('input[name="tipo_movimiento"]').forEach(r => r.checked = false);
}
function actualizarStockInfo(idProducto) {
    if (!idProducto) { document.getElementById('infoStock').classList.add('hidden'); return; }
    const opt    = document.querySelector(`#selectProducto option[value="${idProducto}"]`);
    const stock  = parseInt(opt?.dataset.stock  ?? 0);
    const minimo = parseInt(opt?.dataset.minimo ?? 0);
    document.getElementById('infoStock').classList.remove('hidden');
    document.getElementById('infoStockValor').textContent  = stock + ' uds.';
    document.getElementById('infoStockMinimo').textContent = 'mín: ' + minimo;
    const pct   = minimo > 0 ? Math.min(100, Math.round((stock / (minimo * 2)) * 100)) : 100;
    const color = stock === 0 ? 'bg-red-400' : (stock <= minimo ? 'bg-amber-400' : 'bg-emerald-400');
    const barra = document.getElementById('infoStockBarra');
    barra.className   = color + ' h-2 rounded-full transition-all duration-300';
    barra.style.width = pct + '%';
    actualizarPreview();
}
function actualizarPreview() {
    const idProducto = document.getElementById('selectProducto').value;
    const cantidad   = parseInt(document.getElementById('inputCantidad').value) || 0;
    const tipo       = document.querySelector('input[name="tipo_movimiento"]:checked')?.value;
    const preview    = document.getElementById('previewResultado');
    const texto      = document.getElementById('previewTexto');
    if (!idProducto || !cantidad || !tipo) { preview.classList.add('hidden'); return; }
    const opt   = document.querySelector(`#selectProducto option[value="${idProducto}"]`);
    const stock = parseInt(opt?.dataset.stock ?? 0);
    let nuevo, color, icono;
    if (tipo === 'entrada') {
        nuevo = stock + cantidad; color = 'text-emerald-700'; icono = '📦 +' + cantidad + ' →';
    } else if (tipo === 'salida') {
        nuevo = stock - cantidad;
        if (nuevo < 0) {
            texto.textContent = '⚠️ Stock insuficiente (' + stock + ' disponibles)';
            texto.className   = 'text-base font-extrabold text-red-600 mt-1';
            preview.classList.remove('hidden'); return;
        }
        color = 'text-rose-600'; icono = '📤 −' + cantidad + ' →';
    } else {
        nuevo = cantidad; color = 'text-sky-700'; icono = '🔧 Ajuste →';
    }
    texto.textContent = icono + ' ' + nuevo + ' uds.';
    texto.className   = 'text-lg font-extrabold mt-1 ' + color;
    preview.classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/../layouts/footer_empleado.php'; ?>
