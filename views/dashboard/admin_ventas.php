<?php
// Vista autónoma — carga sus propios datos
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['usuario']['rol'], ['administrador','empleado'])) {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Venta.php';
require_once __DIR__ . '/../../models/Producto.php';

$db        = (new Database())->conectar();
$ventaM    = new Venta($db);
$ventas    = $ventaM->obtenerTodas(100);
$resumen   = $ventaM->resumen();
$productos = (new Producto($db))->obtenerTodos();

// URL base para el fetch del detalle
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$partes    = explode('/', trim($scriptDir, '/'));
$baseUrl   = '/' . implode('/', array_slice($partes, 0, count($partes) - 2));
if ($baseUrl === '/') $baseUrl = '';

$titulo = 'Ventas'; $pagina = 'ventas';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<!-- ── HEADER ──────────────────────────────────────────────────────── -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Ventas</h1>
        <p class="text-gray-400 text-sm mt-0.5">Registra ventas y consulta el historial</p>
    </div>
    <button onclick="document.getElementById('modalNuevaVenta').classList.remove('hidden')"
            class="flex items-center gap-2 bg-emerald-400 hover:bg-emerald-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-emerald-200">
        <i class="fas fa-plus"></i> Nueva Venta
    </button>
</div>

<!-- ── TARJETAS RESUMEN ─────────────────────────────────────────────── -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-4 border border-emerald-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-receipt text-emerald-500"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= $resumen['total_ventas'] ?? 0 ?></p>
            <p class="text-xs text-gray-400 font-semibold">Total Ventas</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-sky-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-calendar-day text-sky-500"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-gray-700"><?= $resumen['ventas_hoy'] ?? 0 ?></p>
            <p class="text-xs text-gray-400 font-semibold">Ventas Hoy</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-violet-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-dollar-sign text-violet-500"></i>
        </div>
        <div>
            <p class="text-lg font-extrabold text-gray-700">$<?= number_format($resumen['ingresos_hoy'] ?? 0, 0, ',', '.') ?></p>
            <p class="text-xs text-gray-400 font-semibold">Ingresos Hoy</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-teal-100 shadow-sm flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-teal-100 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-coins text-teal-500"></i>
        </div>
        <div>
            <p class="text-lg font-extrabold text-gray-700">$<?= number_format($resumen['ingresos_total'] ?? 0, 0, ',', '.') ?></p>
            <p class="text-xs text-gray-400 font-semibold">Total Ingresos</p>
        </div>
    </div>
</div>

<!-- ── HISTORIAL DE VENTAS ──────────────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="font-bold text-gray-600 text-sm flex items-center gap-2">
            <i class="fas fa-clock-rotate-left text-emerald-400"></i> Historial de Ventas
        </h2>
        <div class="relative max-w-xs">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscarVenta" placeholder="Buscar venta..."
                   oninput="filtrarTabla()"
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-300 bg-gray-50 focus:bg-white transition">
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">#</th>
                    <th class="px-5 py-3.5 text-left font-bold">Fecha</th>
                    <th class="px-5 py-3.5 text-left font-bold">Cajero</th>
                    <th class="px-5 py-3.5 text-left font-bold">Cliente</th>
                    <th class="px-5 py-3.5 text-left font-bold">Método Pago</th>
                    <th class="px-5 py-3.5 text-left font-bold">Estado</th>
                    <th class="px-5 py-3.5 text-right font-bold">Total</th>
                    <th class="px-5 py-3.5 text-left font-bold">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaVentas" class="divide-y divide-gray-50">
            <?php if (empty($ventas)): ?>
                <tr>
                    <td colspan="8" class="px-5 py-14 text-center text-gray-300">
                        <i class="fas fa-receipt text-4xl mb-3 block"></i>
                        No hay ventas registradas aún.
                    </td>
                </tr>
            <?php else: foreach ($ventas as $v):
                $esCompletada = $v['estado'] === 'completada';
                $esCancelada  = $v['estado'] === 'cancelada';
            ?>
                <tr class="hover:bg-emerald-50/30 transition-colors <?= $esCancelada ? 'opacity-60' : '' ?>">
                    <td class="px-5 py-3.5 font-mono text-xs text-gray-400">#<?= $v['id_venta'] ?></td>
                    <td class="px-5 py-3.5 text-gray-500 text-xs"><?= date('d/m/Y H:i', strtotime($v['fecha_venta'])) ?></td>
                    <td class="px-5 py-3.5 text-gray-700 font-medium"><?= htmlspecialchars(($v['cajero_nombres'] ?? '') . ' ' . ($v['cajero_apellidos'] ?? '')) ?></td>
                    <td class="px-5 py-3.5 text-gray-500"><?= htmlspecialchars($v['cliente_nombre'] ?? 'Consumidor final') ?></td>
                    <td class="px-5 py-3.5">
                        <span class="bg-sky-100 text-sky-700 text-xs font-bold px-2.5 py-1 rounded-full capitalize">
                            <?= htmlspecialchars($v['metodo_pago'] ?? '—') ?>
                        </span>
                    </td>
                    <td class="px-5 py-3.5">
                        <?php if ($esCompletada): ?>
                            <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-full">
                                <i class="fas fa-check text-[10px] mr-0.5"></i>Completada
                            </span>
                        <?php elseif ($esCancelada): ?>
                            <span class="bg-red-100 text-red-500 text-xs font-bold px-2.5 py-1 rounded-full">
                                <i class="fas fa-times text-[10px] mr-0.5"></i>Cancelada
                            </span>
                        <?php else: ?>
                            <span class="bg-amber-100 text-amber-600 text-xs font-bold px-2.5 py-1 rounded-full">
                                <?= ucfirst($v['estado']) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 text-right font-extrabold <?= $esCancelada ? 'text-gray-400 line-through' : 'text-emerald-600' ?>">
                        $<?= number_format($v['total'], 0, ',', '.') ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-1.5">
                            <!-- Ver detalle -->
                            <button onclick="verDetalle(<?= $v['id_venta'] ?>)"
                                    class="w-8 h-8 rounded-xl bg-sky-100 text-sky-500 hover:bg-sky-200 transition flex items-center justify-center"
                                    title="Ver detalle">
                                <i class="fas fa-eye text-xs"></i>
                            </button>
                            <!-- Cancelar (solo completadas) -->
                            <?php if ($esCompletada): ?>
                            <a href="<?= $baseUrl ?>/controllers/AdminVentaController.php?accion=cancelar&id=<?= $v['id_venta'] ?>"
                               onclick="return confirm('¿Cancelar venta #<?= $v['id_venta'] ?>? El stock será devuelto al inventario.')"
                               class="w-8 h-8 rounded-xl bg-rose-100 text-rose-400 hover:bg-rose-200 transition flex items-center justify-center"
                               title="Cancelar venta">
                                <i class="fas fa-ban text-xs"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════
     MODAL NUEVA VENTA — Carrito dinámico
═══════════════════════════════════════════════════════════════════ -->
<div id="modalNuevaVenta" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm p-3">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-5xl h-[90vh] flex flex-col border border-emerald-100">

        <!-- Header modal -->
        <div class="bg-gradient-to-r from-emerald-100 to-teal-100 px-6 py-4 rounded-t-3xl flex items-center justify-between flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/70 flex items-center justify-center">
                    <i class="fas fa-cash-register text-emerald-600"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-gray-700">Nueva Venta</h3>
                    <p class="text-xs text-gray-500">Selecciona productos y ajusta cantidades</p>
                </div>
            </div>
            <button onclick="cerrarModalVenta()" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-white/50 flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Cuerpo: dos columnas fijas con scroll propio -->
        <div class="flex flex-1 overflow-hidden min-h-0">

            <!-- ── Panel izquierdo: catálogo de productos ── -->
            <div class="w-3/5 flex flex-col border-r border-gray-100 min-h-0">

                <!-- Buscador fijo -->
                <div class="px-5 pt-4 pb-3 flex-shrink-0 border-b border-gray-100">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-2">Catálogo de Productos</p>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
                        <input type="text" id="buscarProductoVenta" placeholder="Buscar por nombre o categoría..."
                               oninput="filtrarProductosVenta()"
                               class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-300 bg-gray-50 focus:bg-white transition">
                    </div>
                </div>

                <!-- Lista scrolleable -->
                <div id="listaProductosVenta" class="flex-1 overflow-y-auto p-4 space-y-2">
                    <?php foreach ($productos as $p):
                        if (!$p['estado']) continue;
                        $sinStock = $p['stock_actual'] <= 0;
                        $idP      = $p['id_producto'];
                        $nombreJs = addslashes(htmlspecialchars($p['nombre']));
                    ?>
                    <div class="producto-venta-item rounded-xl border <?= $sinStock ? 'border-red-100 bg-red-50/30 opacity-55' : 'border-gray-200 bg-white hover:border-emerald-300 hover:shadow-sm' ?> transition-all"
                         data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?> <?= strtolower(htmlspecialchars($p['categoria_nombre'] ?? '')) ?>">

                        <div class="flex items-center gap-3 px-3 py-2.5">
                            <!-- Icono categoría -->
                            <div class="w-9 h-9 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-box text-emerald-400 text-sm"></i>
                            </div>

                            <!-- Info -->
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-800 text-sm truncate"><?= htmlspecialchars($p['nombre']) ?></p>
                                <p class="text-xs text-gray-400"><?= htmlspecialchars($p['categoria_nombre'] ?? '—') ?></p>
                            </div>

                            <!-- Precio y stock -->
                            <div class="text-right flex-shrink-0">
                                <p class="font-extrabold text-emerald-600 text-sm">$<?= number_format($p['precio'], 0, ',', '.') ?></p>
                                <?php if ($sinStock): ?>
                                    <span class="text-xs text-red-500 font-bold">Agotado</span>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400"><?= $p['stock_actual'] ?> disp.</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!$sinStock): ?>
                            <!-- Selector cantidad + botón -->
                            <div class="flex items-center gap-1.5 flex-shrink-0 ml-1">
                                <div class="flex items-center bg-gray-100 rounded-lg overflow-hidden">
                                    <button type="button"
                                            onclick="stepQty('qty_<?= $idP ?>', -1, <?= $p['stock_actual'] ?>)"
                                            class="w-7 h-7 flex items-center justify-center text-gray-500 hover:bg-gray-200 font-bold transition text-base leading-none">−</button>
                                    <input  type="number" id="qty_<?= $idP ?>"
                                            value="1" min="1" max="<?= $p['stock_actual'] ?>"
                                            onclick="this.select()"
                                            class="w-9 text-center text-sm font-bold text-gray-700 bg-transparent border-0 outline-none py-1">
                                    <button type="button"
                                            onclick="stepQty('qty_<?= $idP ?>', 1, <?= $p['stock_actual'] ?>)"
                                            class="w-7 h-7 flex items-center justify-center text-gray-500 hover:bg-gray-200 font-bold transition text-base leading-none">+</button>
                                </div>
                                <button type="button"
                                        id="btnAdd_<?= $idP ?>"
                                        onclick="agregarAlCarrito(<?= $idP ?>, '<?= $nombreJs ?>', <?= $p['precio'] ?>, <?= $p['stock_actual'] ?>, document.getElementById('qty_<?= $idP ?>').value)"
                                        class="h-7 px-3 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-lg transition flex items-center gap-1 whitespace-nowrap">
                                    <i class="fas fa-plus text-[10px]"></i> Agregar
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <!-- Mensaje sin resultados -->
                    <div id="sinResultados" class="hidden text-center py-10 text-gray-300">
                        <i class="fas fa-search text-3xl mb-2 block"></i>
                        <p class="text-sm">Sin productos que coincidan</p>
                    </div>
                </div>
            </div>

            <!-- ── Panel derecho: carrito + pago ── -->
            <div class="w-2/5 flex flex-col min-h-0">

                <!-- Cabecera carrito -->
                <div class="px-5 pt-4 pb-3 flex-shrink-0 border-b border-gray-100 flex items-center justify-between">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">
                        Carrito
                        <span id="contadorCarrito" class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full ml-1 font-extrabold">0</span>
                    </p>
                    <button onclick="vaciarCarrito()" class="text-xs text-rose-400 hover:text-rose-600 font-semibold transition hidden" id="btnVaciar">
                        <i class="fas fa-trash-can mr-1"></i>Vaciar
                    </button>
                </div>

                <!-- Items del carrito (scrolleable) -->
                <div id="carritoItems" class="flex-1 overflow-y-auto p-4 space-y-2" style="min-height:0; max-height:100%;">
                </div>
                <!-- Estado vacío (fuera del contenedor dinámico) -->
                <div id="carritoVacio" class="flex flex-col items-center justify-center py-10 text-gray-300">
                    <i class="fas fa-cart-shopping text-4xl mb-2"></i>
                    <p class="text-xs">El carrito está vacío</p>
                    <p class="text-xs mt-1 text-gray-200">Agrega productos desde el catálogo</p>
                </div>

                <!-- Zona inferior fija: errores + total + formulario -->
                <div class="flex-shrink-0 px-5 pb-5 pt-3 border-t border-gray-100 space-y-3">

                    <!-- Errores de stock -->
                    <div id="erroresStock" class="hidden bg-red-50 border border-red-200 rounded-xl p-3">
                        <p class="text-xs font-bold text-red-600 flex items-center gap-1 mb-1">
                            <i class="fas fa-triangle-exclamation"></i> Problemas de stock:
                        </p>
                        <ul id="listaErrores" class="text-xs text-red-500 space-y-0.5 list-disc list-inside"></ul>
                    </div>

                    <!-- Total -->
                    <div class="bg-emerald-50 rounded-2xl px-4 py-3 flex justify-between items-center border border-emerald-200">
                        <span class="text-sm font-bold text-gray-600">Total a cobrar:</span>
                        <span id="totalVenta" class="text-2xl font-extrabold text-emerald-600">$0</span>
                    </div>

                    <!-- Formulario de pago -->
                    <form id="formVenta" action="<?= $baseUrl ?>/controllers/AdminVentaController.php?accion=registrar"
                          method="POST" onsubmit="return prepararEnvio()" class="space-y-3">
                        <input type="hidden" name="items" id="inputItems">

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-xs font-bold text-gray-500 block mb-1">Método de Pago</label>
                                <select name="metodo_pago" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50">
                                    <option value="efectivo">💵 Efectivo</option>
                                    <option value="tarjeta">💳 Tarjeta</option>
                                    <option value="transferencia">🏦 Transferencia</option>
                                    <option value="nequi">📱 Nequi</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-bold text-gray-500 block mb-1">Cliente (opcional)</label>
                                <input type="text" name="id_cliente" placeholder="ID cliente"
                                       class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50">
                            </div>
                        </div>

                        <button type="submit" id="btnRegistrarVenta" disabled
                                class="w-full bg-emerald-500 hover:bg-emerald-600 disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed text-white font-extrabold py-3 rounded-2xl transition text-sm shadow-sm">
                            <i class="fas fa-check mr-2"></i> Registrar Venta
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── MODAL DETALLE VENTA ──────────────────────────────────────────── -->
<div id="modalDetalle" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg border border-sky-100">
        <div class="bg-sky-50 border-b border-sky-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-200 flex items-center justify-center">
                    <i class="fas fa-receipt text-sky-600"></i>
                </div>
                <h3 class="font-bold text-gray-700" id="tituloDetalle">Detalle de Venta</h3>
            </div>
            <button onclick="document.getElementById('modalDetalle').classList.add('hidden')"
                    class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="contenidoDetalle" class="p-6">
            <div class="text-center py-8 text-gray-300">
                <i class="fas fa-spinner fa-spin text-3xl"></i>
            </div>
        </div>
    </div>
</div>

<script>
// ── Estado del carrito ───────────────────────────────────────────────
const carrito = {};   // { id_producto: { nombre, precio, cantidad, stock } }

// ── Filtrar tabla historial ──────────────────────────────────────────
function filtrarTabla() {
    const q = document.getElementById('buscarVenta').value.toLowerCase();
    document.querySelectorAll('#tablaVentas tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// ── Filtrar lista de productos en el modal ───────────────────────────
function filtrarProductosVenta() {
    const q = document.getElementById('buscarProductoVenta').value.toLowerCase().trim();
    let visibles = 0;
    document.querySelectorAll('.producto-venta-item').forEach(el => {
        const coincide = el.dataset.nombre.includes(q);
        el.style.display = coincide ? '' : 'none';
        if (coincide) visibles++;
    });
    const sinRes = document.getElementById('sinResultados');
    if (sinRes) sinRes.classList.toggle('hidden', visibles > 0 || q === '');
}

// ── Agregar producto al carrito ──────────────────────────────────────
function agregarAlCarrito(id, nombre, precio, stock, cantInput) {
    const cant = Math.max(1, parseInt(cantInput) || 1);
    const yaEnCarrito = carrito[id] ? carrito[id].cantidad : 0;
    const nuevaCant   = yaEnCarrito + cant;

    if (nuevaCant > stock) {
        const disponible = stock - yaEnCarrito;
        if (disponible <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Stock insuficiente',
                text: `"${nombre}" ya está al máximo (${stock} uds.) en el carrito.`,
                confirmButtonColor: '#34d399',
                customClass: { popup: 'rounded-3xl' }
            });
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Stock insuficiente',
                text: `Solo puedes agregar ${disponible} uds. más de "${nombre}" (stock: ${stock}).`,
                confirmButtonColor: '#34d399',
                customClass: { popup: 'rounded-3xl' }
            });
        }
        return;
    }

    if (carrito[id]) {
        carrito[id].cantidad = nuevaCant;
    } else {
        carrito[id] = { nombre, precio: parseFloat(precio), cantidad: cant, stock: parseInt(stock) };
    }

    // Resetear el input de cantidad del producto a 1
    const inputEl = document.getElementById('qty_' + id);
    if (inputEl) inputEl.value = 1;

    renderCarrito();

    // Feedback visual breve en el botón
    const btn = document.getElementById('btnAdd_' + id);
    if (btn) {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-[10px]"></i> ¡Listo!';
        btn.classList.replace('bg-emerald-500', 'bg-emerald-700');
        setTimeout(() => {
            btn.innerHTML = orig;
            btn.classList.replace('bg-emerald-700', 'bg-emerald-500');
        }, 700);
    }
}

// ── Incrementar/decrementar input de cantidad en la lista ────────────
function stepQty(inputId, delta, maxStock) {
    const el  = document.getElementById(inputId);
    if (!el) return;
    const val = Math.min(maxStock, Math.max(1, (parseInt(el.value) || 1) + delta));
    el.value  = val;
}

// ── Cambiar cantidad en el carrito ───────────────────────────────────
function cambiarCantidad(id, delta) {
    if (!carrito[id]) return;
    const nueva = carrito[id].cantidad + delta;
    if (nueva <= 0) {
        delete carrito[id];
    } else if (nueva > carrito[id].stock) {
        Swal.fire({
            icon: 'warning', title: 'Límite de stock',
            text: `Máximo ${carrito[id].stock} uds. disponibles.`,
            confirmButtonColor: '#34d399', customClass: { popup: 'rounded-3xl' }
        });
        return;
    } else {
        carrito[id].cantidad = nueva;
    }
    renderCarrito();
}

// ── Establecer cantidad directamente desde el input del carrito ───────
function setCantidad(id, valor) {
    if (!carrito[id]) return;
    const nueva = parseInt(valor) || 1;
    if (nueva <= 0) {
        delete carrito[id];
    } else if (nueva > carrito[id].stock) {
        Swal.fire({
            icon: 'warning', title: 'Límite de stock',
            text: `Máximo ${carrito[id].stock} uds. disponibles de "${carrito[id].nombre}".`,
            confirmButtonColor: '#34d399', customClass: { popup: 'rounded-3xl' }
        });
        carrito[id].cantidad = carrito[id].stock;
    } else {
        carrito[id].cantidad = nueva;
    }
    renderCarrito();
}

// ── Renderizar carrito ───────────────────────────────────────────────
function renderCarrito() {
    const container  = document.getElementById('carritoItems');
    const vacio      = document.getElementById('carritoVacio');
    const contador   = document.getElementById('contadorCarrito');
    const btnReg     = document.getElementById('btnRegistrarVenta');
    const errDiv     = document.getElementById('erroresStock');
    const btnVaciar  = document.getElementById('btnVaciar');

    const ids = Object.keys(carrito);
    contador.textContent = ids.length;
    btnVaciar.classList.toggle('hidden', ids.length === 0);

    if (ids.length === 0) {
        container.innerHTML = '';
        container.style.display = 'none';
        vacio.style.display     = 'flex';
        document.getElementById('totalVenta').textContent = '$0';
        btnReg.disabled = true;
        errDiv.classList.add('hidden');
        return;
    }

    // Hay items: ocultar estado vacío, mostrar contenedor
    vacio.style.display     = 'none';
    container.style.display = '';

    let total   = 0;
    let errores = [];
    let html    = '';

    ids.forEach(id => {
        const item = carrito[id];
        const sub  = item.precio * item.cantidad;
        total += sub;
        const excede = item.cantidad > item.stock;
        if (excede) errores.push(`"${item.nombre}": solicitado ${item.cantidad}, disponible ${item.stock}`);

        html += `
        <div class="flex items-center gap-2 p-2.5 rounded-xl border ${excede ? 'border-red-200 bg-red-50' : 'border-gray-200 bg-white hover:border-emerald-200'} transition">
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-gray-800 text-xs truncate">${item.nombre}</p>
                <p class="text-xs text-gray-400">$${item.precio.toLocaleString('es-CO')} c/u</p>
            </div>
            <div class="flex items-center bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                <button type="button" onclick="cambiarCantidad(${id}, -1)"
                        class="w-6 h-6 flex items-center justify-center text-gray-500 hover:bg-rose-200 font-bold transition text-base leading-none">−</button>
                <input  type="number"
                        value="${item.cantidad}"
                        min="1" max="${item.stock}"
                        onchange="setCantidad(${id}, this.value)"
                        onclick="this.select()"
                        class="w-9 text-center text-sm font-extrabold bg-transparent border-0 outline-none py-0.5 ${excede ? 'text-red-600' : 'text-gray-700'}">
                <button type="button" onclick="cambiarCantidad(${id}, 1)"
                        class="w-6 h-6 flex items-center justify-center text-gray-500 hover:bg-emerald-200 font-bold transition text-base leading-none">+</button>
            </div>
            <p class="font-extrabold text-emerald-600 text-sm flex-shrink-0 w-16 text-right">
                $${sub.toLocaleString('es-CO')}
            </p>
            <button type="button" onclick="eliminarDelCarrito(${id})"
                    class="w-6 h-6 rounded-lg bg-rose-100 text-rose-400 hover:bg-rose-200 flex items-center justify-center flex-shrink-0 transition"
                    title="Eliminar">
                <i class="fas fa-trash text-[10px]"></i>
            </button>
        </div>`;
    });

    container.innerHTML = html;
    document.getElementById('totalVenta').textContent = '$' + total.toLocaleString('es-CO');
    btnReg.disabled = errores.length > 0;

    if (errores.length > 0) {
        errDiv.classList.remove('hidden');
        document.getElementById('listaErrores').innerHTML = errores.map(e => `<li>${e}</li>`).join('');
    } else {
        errDiv.classList.add('hidden');
    }
}

// ── Eliminar un producto del carrito ─────────────────────────────────
function eliminarDelCarrito(id) {
    delete carrito[id];
    renderCarrito();
}

// ── Vaciar todo el carrito ────────────────────────────────────────────
function vaciarCarrito() {
    if (Object.keys(carrito).length === 0) return;
    Swal.fire({
        icon: 'question',
        title: '¿Vaciar carrito?',
        text: 'Se eliminarán todos los productos agregados.',
        showCancelButton: true,
        confirmButtonText: 'Sí, vaciar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#f43f5e',
        cancelButtonColor: '#6b7280',
        customClass: { popup: 'rounded-3xl' }
    }).then(result => {
        if (result.isConfirmed) {
            Object.keys(carrito).forEach(k => delete carrito[k]);
            renderCarrito();
        }
    });
}

// ── Preparar envío del formulario ────────────────────────────────────
function prepararEnvio() {
    const ids = Object.keys(carrito);
    if (ids.length === 0) {
        Swal.fire({ icon:'warning', title:'Carrito vacío', text:'Agrega productos antes de registrar.', confirmButtonColor:'#34d399', customClass:{popup:'rounded-3xl'} });
        return false;
    }

    const items = ids.map(id => ({
        id_producto:     parseInt(id),
        cantidad:        carrito[id].cantidad,
        precio_unitario: carrito[id].precio,
    }));

    document.getElementById('inputItems').value = JSON.stringify(items);
    return true;
}

// ── Cerrar modal y limpiar carrito ───────────────────────────────────
function cerrarModalVenta() {
    document.getElementById('modalNuevaVenta').classList.add('hidden');
    // Limpiar carrito
    Object.keys(carrito).forEach(k => delete carrito[k]);
    renderCarrito();
    // Resetear buscador y mostrar todos los productos
    const buscador = document.getElementById('buscarProductoVenta');
    if (buscador) { buscador.value = ''; filtrarProductosVenta(); }
    // Resetear todos los inputs de cantidad a 1
    document.querySelectorAll('[id^="qty_"]').forEach(el => el.value = 1);
}

// ── Ver detalle de una venta ─────────────────────────────────────────
function verDetalle(id) {
    document.getElementById('modalDetalle').classList.remove('hidden');
    document.getElementById('tituloDetalle').textContent = `Venta #${id}`;
    document.getElementById('contenidoDetalle').innerHTML =
        '<div class="text-center py-8 text-gray-300"><i class="fas fa-spinner fa-spin text-3xl"></i></div>';

    fetch(`../../controllers/AdminVentaController.php?accion=detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                document.getElementById('contenidoDetalle').innerHTML =
                    `<p class="text-red-500 text-center">${data.error}</p>`;
                return;
            }
            const v = data.venta;
            const d = data.detalles;

            let filas = d.map(item => `
                <tr class="border-b border-gray-50">
                    <td class="py-2.5 text-gray-700 font-medium">${item.producto_nombre ?? '—'}</td>
                    <td class="py-2.5 text-center text-gray-600">${item.cantidad}</td>
                    <td class="py-2.5 text-right text-gray-600">$${parseFloat(item.precio).toLocaleString('es-CO')}</td>
                    <td class="py-2.5 text-right font-bold text-emerald-600">$${parseFloat(item.subtotal).toLocaleString('es-CO')}</td>
                </tr>`).join('');

            const estadoColor = v.estado === 'completada'
                ? 'bg-emerald-100 text-emerald-700'
                : 'bg-red-100 text-red-500';

            document.getElementById('contenidoDetalle').innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div class="bg-gray-50 rounded-xl p-3">
                            <p class="text-xs text-gray-400 font-semibold">Fecha</p>
                            <p class="font-bold text-gray-700">${new Date(v.fecha_venta).toLocaleString('es-CO')}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-3">
                            <p class="text-xs text-gray-400 font-semibold">Estado</p>
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full ${estadoColor}">${v.estado}</span>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-3">
                            <p class="text-xs text-gray-400 font-semibold">Cajero</p>
                            <p class="font-bold text-gray-700">${(v.cajero_nombres ?? '') + ' ' + (v.cajero_apellidos ?? '')}</p>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-3">
                            <p class="text-xs text-gray-400 font-semibold">Método de Pago</p>
                            <p class="font-bold text-gray-700 capitalize">${v.metodo_pago ?? '—'}</p>
                        </div>
                    </div>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-xs text-gray-400 uppercase tracking-wider border-b border-gray-100">
                                <th class="pb-2 text-left">Producto</th>
                                <th class="pb-2 text-center">Cant.</th>
                                <th class="pb-2 text-right">Precio</th>
                                <th class="pb-2 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>${filas}</tbody>
                    </table>
                    <div class="bg-emerald-50 rounded-2xl p-4 flex justify-between items-center border border-emerald-200">
                        <span class="font-bold text-gray-600">Total</span>
                        <span class="text-2xl font-extrabold text-emerald-600">$${parseFloat(v.total).toLocaleString('es-CO')}</span>
                    </div>
                </div>`;
        })
        .catch(() => {
            document.getElementById('contenidoDetalle').innerHTML =
                '<p class="text-red-500 text-center text-sm">Error al cargar el detalle.</p>';
        });
}
</script>

<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
