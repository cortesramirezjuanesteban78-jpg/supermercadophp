<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'empleado') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Reporte.php';
require_once __DIR__ . '/../../models/Inventario.php';
require_once __DIR__ . '/../../models/Producto.php';

$db      = (new Database())->conectar();
$reporte = new Reporte($db);

$anio         = (int)($_GET['anio'] ?? date('Y'));
$resumen      = $reporte->resumenGeneral();
$ventasMes    = $reporte->ventasPorMes($anio);
$topProductos = $reporte->productosMasVendidos(10);
$stockBajo    = $reporte->stockBajo();
$resumenStock = (new Inventario($db))->resumenStock();

// Movimientos recientes del empleado actual
$movimientos = (new Inventario($db))->obtenerMovimientos(20);

$titulo = 'Reportes'; $pagina = 'reportes';
include __DIR__ . '/../layouts/navbar_empleado.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Reportes</h1>
        <p class="text-gray-400 text-sm mt-0.5">Estadísticas y estado del inventario</p>
    </div>
    <form method="GET" class="flex items-center gap-2 bg-white rounded-xl px-4 py-2 shadow-sm border border-gray-200">
        <i class="fas fa-calendar text-gray-400 text-sm"></i>
        <label class="text-sm text-gray-500 font-medium">Año:</label>
        <select name="anio" onchange="this.form.submit()"
                class="border-0 text-sm font-bold text-gray-700 focus:ring-0 outline-none bg-transparent">
            <?php for ($y = date('Y'); $y >= date('Y')-4; $y--): ?>
            <option value="<?= $y ?>" <?= $y === $anio ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </form>
</div>

<!-- Tarjetas resumen -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-2xl p-5 border border-sky-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-sky-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-box-open text-sky-500 text-lg"></i></div>
        <div><p class="text-2xl font-extrabold text-gray-700"><?= $resumen['total_productos'] ?? 0 ?></p><p class="text-xs text-gray-400 font-semibold">Productos</p></div>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-emerald-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-cubes text-emerald-500 text-lg"></i></div>
        <div><p class="text-2xl font-extrabold text-gray-700"><?= number_format($resumenStock['total_unidades'] ?? 0) ?></p><p class="text-xs text-gray-400 font-semibold">Unidades</p></div>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-amber-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-triangle-exclamation text-amber-500 text-lg"></i></div>
        <div><p class="text-2xl font-extrabold text-gray-700"><?= $resumenStock['stock_bajo'] ?? 0 ?></p><p class="text-xs text-gray-400 font-semibold">Stock Bajo</p></div>
    </div>
    <div class="bg-white rounded-2xl p-5 border border-violet-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl bg-violet-100 flex items-center justify-center flex-shrink-0"><i class="fas fa-dollar-sign text-violet-500 text-lg"></i></div>
        <div><p class="text-lg font-extrabold text-gray-700">$<?= number_format($resumenStock['valor_inventario'] ?? 0, 0, ',', '.') ?></p><p class="text-xs text-gray-400 font-semibold">Valor Inventario</p></div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">

    <!-- Ventas por mes -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
            <span class="w-8 h-8 bg-sky-100 rounded-lg flex items-center justify-center text-sky-500 text-sm"><i class="fas fa-chart-line"></i></span>
            Ventas por Mes — <?= $anio ?>
        </h2>
        <?php if (empty($ventasMes)): ?>
            <div class="text-center py-10"><i class="fas fa-chart-bar text-4xl text-gray-200 mb-3 block"></i><p class="text-gray-400 text-sm">Sin datos de ventas para este año.</p></div>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $maxVenta = max(array_column($ventasMes, 'total')) ?: 1;
            $colors   = ['from-sky-400 to-blue-500','from-emerald-400 to-teal-500','from-violet-400 to-purple-500','from-amber-400 to-orange-500','from-rose-400 to-pink-500','from-teal-400 to-cyan-500'];
            foreach ($ventasMes as $vi => $v):
                $pct = round(($v['total'] / $maxVenta) * 100);
                $col = $colors[$vi % count($colors)];
            ?>
            <div>
                <div class="flex justify-between text-xs text-gray-600 mb-1.5">
                    <span class="font-semibold"><?= htmlspecialchars($v['mes_nombre']) ?></span>
                    <span class="font-bold text-gray-800">$<?= number_format($v['total'], 0, ',', '.') ?> <span class="text-gray-400 font-normal">(<?= $v['cantidad'] ?>)</span></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5">
                    <div class="bg-gradient-to-r <?= $col ?> h-2.5 rounded-full" style="width:<?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Top productos -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
            <span class="w-8 h-8 bg-violet-100 rounded-lg flex items-center justify-center text-violet-500 text-sm"><i class="fas fa-trophy"></i></span>
            Top 10 Más Vendidos
        </h2>
        <?php if (empty($topProductos)): ?>
            <div class="text-center py-10"><i class="fas fa-box-open text-4xl text-gray-200 mb-3 block"></i><p class="text-gray-400 text-sm">Sin datos de ventas aún.</p></div>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $maxVendido = max(array_column($topProductos, 'total_vendido')) ?: 1;
            $medals = ['🥇','🥈','🥉'];
            foreach ($topProductos as $pi => $p):
                $pct = round(($p['total_vendido'] / $maxVendido) * 100);
            ?>
            <div class="flex items-center gap-3">
                <span class="text-sm w-6 text-center flex-shrink-0"><?= $medals[$pi] ?? '<span class="text-xs font-bold text-gray-400">'.($pi+1).'</span>' ?></span>
                <div class="flex-1">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span class="font-semibold truncate"><?= htmlspecialchars($p['nombre']) ?></span>
                        <span class="font-bold text-gray-800 ml-2 flex-shrink-0"><?= $p['total_vendido'] ?> uds.</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-gradient-to-r from-violet-400 to-purple-500 h-2 rounded-full" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Stock bajo -->
<?php if (!empty($stockBajo)): ?>
<div class="bg-white rounded-2xl shadow-sm p-6 border border-amber-100 mb-6">
    <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
        <span class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center text-amber-500 text-sm"><i class="fas fa-triangle-exclamation"></i></span>
        Productos con Stock Bajo
        <span class="ml-auto bg-amber-100 text-amber-700 text-xs font-bold px-2.5 py-1 rounded-full"><?= count($stockBajo) ?> productos</span>
    </h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <?php foreach ($stockBajo as $p):
            $esCritico = $p['stock_actual'] == 0;
        ?>
        <div class="flex items-center justify-between p-3 <?= $esCritico ? 'bg-red-50 border border-red-100' : 'bg-amber-50 border border-amber-100' ?> rounded-xl">
            <div>
                <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($p['nombre']) ?></p>
                <p class="text-xs text-gray-500"><?= htmlspecialchars($p['categoria_nombre'] ?? '—') ?></p>
            </div>
            <div class="text-right flex-shrink-0 ml-3">
                <span class="text-lg font-extrabold <?= $esCritico ? 'text-red-600' : 'text-amber-600' ?>"><?= $p['stock_actual'] ?></span>
                <p class="text-xs text-gray-400">mín: <?= $p['stock_minimo'] ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
<div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 mb-6 flex items-center gap-3">
    <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center flex-shrink-0">
        <i class="fas fa-check-circle text-emerald-500 text-xl"></i>
    </div>
    <div>
        <p class="font-bold text-emerald-700">¡Todo el stock está en orden!</p>
        <p class="text-xs text-emerald-600">Ningún producto está por debajo del mínimo.</p>
    </div>
</div>
<?php endif; ?>

<!-- Mis movimientos recientes -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-2">
        <span class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-500 text-sm"><i class="fas fa-clock-rotate-left"></i></span>
        <h2 class="font-bold text-gray-700">Movimientos Recientes</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">Fecha</th>
                    <th class="px-5 py-3.5 text-left font-bold">Producto</th>
                    <th class="px-5 py-3.5 text-left font-bold">Tipo</th>
                    <th class="px-5 py-3.5 text-left font-bold">Cantidad</th>
                    <th class="px-5 py-3.5 text-left font-bold">Observación</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
            <?php if (empty($movimientos)): ?>
                <tr><td colspan="5" class="px-5 py-10 text-center text-gray-300">Sin movimientos registrados.</td></tr>
            <?php else: foreach ($movimientos as $m): ?>
                <tr class="hover:bg-sky-50/30 transition-colors">
                    <td class="px-5 py-3.5 text-gray-400 text-xs font-mono"><?= date('d/m/Y H:i', strtotime($m['fecha_movimiento'])) ?></td>
                    <td class="px-5 py-3.5 font-semibold text-gray-700"><?= htmlspecialchars($m['producto_nombre'] ?? '—') ?></td>
                    <td class="px-5 py-3.5">
                        <?php
                        $tipos = ['entrada'=>'bg-emerald-100 text-emerald-600','salida'=>'bg-rose-100 text-rose-500','ajuste'=>'bg-sky-100 text-sky-600'];
                        $cls   = $tipos[$m['tipo_movimiento']] ?? 'bg-gray-100 text-gray-500';
                        ?>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full <?= $cls ?>"><?= ucfirst($m['tipo_movimiento']) ?></span>
                    </td>
                    <td class="px-5 py-3.5 font-bold <?= $m['tipo_movimiento']==='salida' ? 'text-rose-400' : 'text-emerald-500' ?>">
                        <?= $m['tipo_movimiento']==='salida' ? '−' : '+' ?><?= $m['cantidad'] ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-400 text-xs"><?= htmlspecialchars($m['observacion'] ?: '—') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer_empleado.php'; ?>
