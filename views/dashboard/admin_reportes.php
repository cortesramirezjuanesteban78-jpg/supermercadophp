<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Reporte.php';

$db      = (new Database())->conectar();
$reporte = new Reporte($db);

$anio            = (int)($_GET['anio'] ?? date('Y'));
$resumen         = $reporte->resumenGeneral();
$ventasMes       = $reporte->ventasPorMes($anio);
$topProductos    = $reporte->productosMasVendidos(10);
$stockBajo       = $reporte->stockBajo();
$ventasRecientes = $reporte->ventasRecientes(20);
$comprasProv     = $reporte->comprasPorProveedor();
$gananciasPerd   = $reporte->gananciasYPerdidas($anio);

// Totales de ganancias/pérdidas del año
$totalIngresos  = array_sum(array_column($gananciasPerd, 'ingresos'));
$totalEgresos   = array_sum(array_column($gananciasPerd, 'egresos'));
$gananciaNeta   = $totalIngresos - $totalEgresos;

$titulo = 'Reportes'; $pagina = 'reportes';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Reportes</h1>
        <p class="text-gray-400 text-sm mt-0.5">Estadísticas y análisis del negocio</p>
    </div>
    <div class="flex items-center gap-3 flex-wrap">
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
        <button onclick="descargarReportePDF()"
                class="flex items-center gap-2 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold px-4 py-2 rounded-xl shadow-sm transition-colors duration-200">
            <i class="fas fa-file-pdf"></i>
            Descargar PDF
        </button>
    </div>
</div>

<!-- Tarjetas resumen pastel -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php
    $cards = [
        ['label'=>'Usuarios',    'value'=>$resumen['total_usuarios']  ?? 0,                        'icon'=>'fa-users',         'bg'=>'bg-emerald-100', 'ic'=>'text-emerald-600'],
        ['label'=>'Productos',   'value'=>$resumen['total_productos'] ?? 0,                        'icon'=>'fa-box-open',      'bg'=>'bg-sky-100',     'ic'=>'text-sky-600'],
        ['label'=>'Total Ventas','value'=>'$'.number_format($resumen['ventas_total']  ?? 0, 0, ',', '.'), 'icon'=>'fa-cash-register','bg'=>'bg-violet-100',  'ic'=>'text-violet-600'],
        ['label'=>'Compras',     'value'=>'$'.number_format($resumen['compras_total'] ?? 0, 0, ',', '.'), 'icon'=>'fa-truck',         'bg'=>'bg-orange-100',  'ic'=>'text-orange-600'],
    ];
    foreach ($cards as $c):
    ?>
    <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center gap-3">
        <div class="w-11 h-11 rounded-xl <?= $c['bg'] ?> flex items-center justify-center flex-shrink-0">
            <i class="fas <?= $c['icon'] ?> <?= $c['ic'] ?> text-lg"></i>
        </div>
        <div>
            <p class="text-xl font-extrabold text-gray-700"><?= $c['value'] ?></p>
            <p class="text-xs text-gray-400 font-semibold"><?= $c['label'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ══ GANANCIAS Y PÉRDIDAS ══════════════════════════════════════════ -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">

    <!-- Cabecera + 3 tarjetas resumen -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h2 class="font-bold text-gray-700 flex items-center gap-2">
            <span class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-scale-balanced text-indigo-600 text-sm"></i>
            </span>
            Ganancias y Pérdidas — <?= $anio ?>
        </h2>
        <div class="flex items-center gap-3 text-xs font-bold">
            <span class="flex items-center gap-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1.5 rounded-full">
                <i class="fas fa-arrow-trend-up"></i> Ingresos: $<?= number_format($totalIngresos, 0, ',', '.') ?>
            </span>
            <span class="flex items-center gap-1.5 bg-red-50 text-red-600 border border-red-200 px-3 py-1.5 rounded-full">
                <i class="fas fa-arrow-trend-down"></i> Egresos: $<?= number_format($totalEgresos, 0, ',', '.') ?>
            </span>
            <span class="flex items-center gap-1.5 <?= $gananciaNeta >= 0 ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' ?> px-3 py-1.5 rounded-full">
                <i class="fas <?= $gananciaNeta >= 0 ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                Neta: <?= $gananciaNeta >= 0 ? '+' : '' ?>$<?= number_format(abs($gananciaNeta), 0, ',', '.') ?>
            </span>
        </div>
    </div>

    <?php if (empty($gananciasPerd)): ?>
        <div class="text-center py-10">
            <i class="fas fa-chart-pie text-4xl text-gray-200 mb-3 block"></i>
            <p class="text-gray-400 text-sm">Sin datos de ingresos ni egresos para este año.</p>
        </div>
    <?php else: ?>

    <!-- Tabla mes a mes -->
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-4 py-3 text-left font-bold">Mes</th>
                    <th class="px-4 py-3 text-right font-bold">Ingresos</th>
                    <th class="px-4 py-3 text-right font-bold">Egresos</th>
                    <th class="px-4 py-3 text-right font-bold">Ganancia / Pérdida</th>
                    <th class="px-4 py-3 text-right font-bold">Acumulado</th>
                    <th class="px-4 py-3 text-left font-bold w-32">Tendencia</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
            <?php
            $maxAbsoluto = 1;
            foreach ($gananciasPerd as $g) {
                $maxAbsoluto = max($maxAbsoluto, abs($g['ingresos']), abs($g['egresos']));
            }
            foreach ($gananciasPerd as $g):
                $esGanancia   = $g['ganancia'] >= 0;
                $pctIngresos  = round(($g['ingresos'] / $maxAbsoluto) * 100);
                $pctEgresos   = round(($g['egresos']  / $maxAbsoluto) * 100);
                $acumPositivo = $g['acumulado'] >= 0;
            ?>
            <tr class="hover:bg-gray-50/60 transition-colors <?= !$esGanancia ? 'bg-red-50/30' : '' ?>">
                <td class="px-4 py-3 font-semibold text-gray-700"><?= htmlspecialchars($g['mes_nombre']) ?></td>

                <td class="px-4 py-3 text-right font-bold text-emerald-600">
                    $<?= number_format($g['ingresos'], 0, ',', '.') ?>
                </td>

                <td class="px-4 py-3 text-right font-bold text-red-500">
                    <?= $g['egresos'] > 0 ? '$'.number_format($g['egresos'], 0, ',', '.') : '—' ?>
                </td>

                <td class="px-4 py-3 text-right">
                    <span class="inline-flex items-center gap-1 font-extrabold text-sm
                        <?= $esGanancia ? 'text-emerald-600' : 'text-red-600' ?>">
                        <i class="fas <?= $esGanancia ? 'fa-arrow-up' : 'fa-arrow-down' ?> text-xs"></i>
                        <?= $esGanancia ? '+' : '' ?>$<?= number_format(abs($g['ganancia']), 0, ',', '.') ?>
                    </span>
                </td>

                <td class="px-4 py-3 text-right font-bold
                    <?= $acumPositivo ? 'text-indigo-600' : 'text-red-600' ?>">
                    <?= $acumPositivo ? '+' : '' ?>$<?= number_format($g['acumulado'], 0, ',', '.') ?>
                </td>

                <!-- Mini barra comparativa -->
                <td class="px-4 py-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-1">
                            <span class="text-[9px] text-gray-400 w-3">I</span>
                            <div class="flex-1 bg-gray-100 rounded-full h-1.5">
                                <div class="bg-emerald-400 h-1.5 rounded-full" style="width:<?= $pctIngresos ?>%"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="text-[9px] text-gray-400 w-3">E</span>
                            <div class="flex-1 bg-gray-100 rounded-full h-1.5">
                                <div class="bg-red-400 h-1.5 rounded-full" style="width:<?= $pctEgresos ?>%"></div>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <!-- Fila de totales -->
            <tfoot>
                <tr class="border-t-2 border-gray-200 bg-gray-50 font-extrabold text-sm">
                    <td class="px-4 py-3 text-gray-700">TOTAL <?= $anio ?></td>
                    <td class="px-4 py-3 text-right text-emerald-600">$<?= number_format($totalIngresos, 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right text-red-500">$<?= number_format($totalEgresos, 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right">
                        <span class="inline-flex items-center gap-1 <?= $gananciaNeta >= 0 ? 'text-emerald-700' : 'text-red-700' ?>">
                            <i class="fas <?= $gananciaNeta >= 0 ? 'fa-circle-check' : 'fa-circle-xmark' ?> text-xs"></i>
                            <?= $gananciaNeta >= 0 ? '+' : '' ?>$<?= number_format(abs($gananciaNeta), 0, ',', '.') ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right <?= $gananciaNeta >= 0 ? 'text-indigo-700' : 'text-red-700' ?>">
                        <?= $gananciaNeta >= 0 ? '+' : '' ?>$<?= number_format(abs($gananciaNeta), 0, ',', '.') ?>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-xs px-2 py-1 rounded-full font-bold
                            <?= $gananciaNeta >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                            <?= $gananciaNeta >= 0 ? '▲ Positivo' : '▼ Negativo' ?>
                        </span>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">

    <!-- Ventas por mes -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
            <span class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-chart-line text-emerald-600 text-sm"></i>
            </span>
            Ventas por Mes — <?= $anio ?>
        </h2>
        <?php if (empty($ventasMes)): ?>
            <div class="text-center py-10">
                <i class="fas fa-chart-bar text-4xl text-gray-200 mb-3 block"></i>
                <p class="text-gray-400 text-sm">Sin datos de ventas para este año.</p>
            </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $maxVenta = max(array_column($ventasMes, 'total')) ?: 1;
            $barColors = ['bg-emerald-400','bg-sky-400','bg-violet-400','bg-amber-400','bg-rose-400','bg-teal-400','bg-orange-400','bg-pink-400','bg-indigo-400','bg-lime-400','bg-cyan-400','bg-fuchsia-400'];
            foreach ($ventasMes as $vi => $v):
                $pct = round(($v['total'] / $maxVenta) * 100);
                $bar = $barColors[$vi % count($barColors)];
            ?>
            <div>
                <div class="flex justify-between text-xs text-gray-600 mb-1.5">
                    <span class="font-semibold"><?= htmlspecialchars($v['mes_nombre']) ?></span>
                    <span class="font-bold text-gray-800">
                        $<?= number_format($v['total'], 0, ',', '.') ?>
                        <span class="text-gray-400 font-normal">(<?= $v['cantidad'] ?>)</span>
                    </span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2.5">
                    <div class="<?= $bar ?> h-2.5 rounded-full transition-all duration-500" style="width:<?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Top productos -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
            <span class="w-8 h-8 bg-sky-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-trophy text-sky-600 text-sm"></i>
            </span>
            Top 10 Productos Más Vendidos
        </h2>
        <?php if (empty($topProductos)): ?>
            <div class="text-center py-10">
                <i class="fas fa-box-open text-4xl text-gray-200 mb-3 block"></i>
                <p class="text-gray-400 text-sm">Sin datos de ventas aún.</p>
            </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php
            $maxVendido = max(array_column($topProductos, 'total_vendido')) ?: 1;
            $medals = ['🥇','🥈','🥉'];
            foreach ($topProductos as $pi => $p):
                $pct = round(($p['total_vendido'] / $maxVendido) * 100);
            ?>
            <div class="flex items-center gap-3">
                <span class="text-sm w-6 text-center flex-shrink-0">
                    <?= $medals[$pi] ?? '<span class="text-xs font-bold text-gray-400">'.($pi+1).'</span>' ?>
                </span>
                <div class="flex-1">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span class="font-semibold truncate"><?= htmlspecialchars($p['nombre']) ?></span>
                        <span class="font-bold text-gray-800 ml-2 flex-shrink-0"><?= $p['total_vendido'] ?> uds.</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-sky-400 h-2 rounded-full" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">

    <!-- Stock bajo -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
            <span class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-triangle-exclamation text-amber-500 text-sm"></i>
            </span>
            Productos con Stock Bajo
        </h2>
        <?php if (empty($stockBajo)): ?>
            <div class="text-center py-10">
                <div class="w-14 h-14 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-check-circle text-emerald-500 text-2xl"></i>
                </div>
                <p class="text-gray-500 text-sm font-medium">¡Todo el stock está en orden!</p>
            </div>
        <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($stockBajo as $p):
                $critico = $p['stock_actual'] == 0;
            ?>
            <div class="flex items-center justify-between p-3 <?= $critico ? 'bg-red-50 border border-red-100' : 'bg-amber-50 border border-amber-100' ?> rounded-xl">
                <div>
                    <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($p['nombre']) ?></p>
                    <p class="text-xs text-gray-500"><?= htmlspecialchars($p['categoria_nombre'] ?? '—') ?></p>
                </div>
                <div class="text-right flex-shrink-0 ml-3">
                    <span class="text-lg font-extrabold <?= $critico ? 'text-red-600' : 'text-amber-600' ?>"><?= $p['stock_actual'] ?></span>
                    <p class="text-xs text-gray-400">mín: <?= $p['stock_minimo'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Compras por proveedor -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-100">
        <h2 class="font-bold text-gray-700 mb-5 flex items-center gap-2">
            <span class="w-8 h-8 bg-teal-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-truck text-teal-600 text-sm"></i>
            </span>
            Compras por Proveedor
        </h2>
        <?php if (empty($comprasProv)): ?>
            <div class="text-center py-10">
                <i class="fas fa-truck text-4xl text-gray-200 mb-3 block"></i>
                <p class="text-gray-400 text-sm">Sin compras registradas.</p>
            </div>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($comprasProv as $c): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl border border-gray-100 hover:bg-teal-50 transition">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-teal-100 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-truck text-teal-600 text-xs"></i>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($c['proveedor']) ?></p>
                        <p class="text-xs text-gray-500"><?= $c['total_compras'] ?> compras</p>
                    </div>
                </div>
                <span class="font-extrabold text-emerald-600">$<?= number_format($c['monto_total'], 0, ',', '.') ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Ventas recientes -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-2">
        <span class="w-8 h-8 bg-violet-100 rounded-lg flex items-center justify-center">
            <i class="fas fa-receipt text-violet-600 text-sm"></i>
        </span>
        <h2 class="font-bold text-gray-700">Ventas Recientes</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">Fecha</th>
                    <th class="px-5 py-3.5 text-left font-bold">Cliente</th>
                    <th class="px-5 py-3.5 text-left font-bold">Cajero</th>
                    <th class="px-5 py-3.5 text-left font-bold">Método</th>
                    <th class="px-5 py-3.5 text-left font-bold">Estado</th>
                    <th class="px-5 py-3.5 text-right font-bold">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
            <?php if (empty($ventasRecientes)): ?>
                <tr>
                    <td colspan="6" class="px-5 py-14 text-center text-gray-300">
                        <i class="fas fa-receipt text-4xl mb-3 block"></i>
                        Sin ventas registradas.
                    </td>
                </tr>
            <?php else: foreach ($ventasRecientes as $v): ?>
                <tr class="hover:bg-violet-50/30 transition-colors">
                    <td class="px-5 py-3.5 text-gray-500 text-xs font-mono">
                        <?= $v['fecha_venta'] ? date('d/m/Y H:i', strtotime($v['fecha_venta'])) : '—' ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-700 font-medium">
                        <?= htmlspecialchars($v['cliente_nombre'] ?? 'Consumidor final') ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-600">
                        <?= htmlspecialchars(($v['cajero_nombres'] ?? '') . ' ' . ($v['cajero_apellidos'] ?? '')) ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-600 capitalize">
                        <?= htmlspecialchars($v['metodo_pago'] ?? '—') ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <?php
                        $ec = [
                            'completada' => 'bg-emerald-100 text-emerald-700',
                            'pendiente'  => 'bg-amber-100 text-amber-700',
                            'cancelada'  => 'bg-red-100 text-red-600',
                        ];
                        $cls = $ec[$v['estado']] ?? 'bg-gray-100 text-gray-600';
                        ?>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full <?= $cls ?>">
                            <?= ucfirst($v['estado'] ?? '—') ?>
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-right font-extrabold text-emerald-600">
                        $<?= number_format($v['total'], 0, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- jsPDF CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<script>
// Datos PHP exportados a JS
const reporteData = {
    anio: <?= $anio ?>,
    generado: '<?= date('d/m/Y H:i') ?>',
    resumen: {
        total_usuarios:  <?= (int)($resumen['total_usuarios']  ?? 0) ?>,
        total_productos: <?= (int)($resumen['total_productos'] ?? 0) ?>,
        total_categorias:<?= (int)($resumen['total_categorias']?? 0) ?>,
        total_proveedores:<?= (int)($resumen['total_proveedores']??0) ?>,
        ventas_total:    <?= (float)($resumen['ventas_total']  ?? 0) ?>,
        ventas_cantidad: <?= (int)($resumen['ventas_cantidad'] ?? 0) ?>,
        compras_total:   <?= (float)($resumen['compras_total'] ?? 0) ?>,
        compras_cantidad:<?= (int)($resumen['compras_cantidad']?? 0) ?>,
    },
    ventasMes: <?= json_encode($ventasMes) ?>,
    topProductos: <?= json_encode($topProductos) ?>,
    stockBajo: <?= json_encode($stockBajo) ?>,
    ventasRecientes: <?= json_encode($ventasRecientes) ?>,
    comprasProv: <?= json_encode($comprasProv) ?>,
    gananciasPerd: <?= json_encode($gananciasPerd) ?>,
    totalIngresos: <?= (float)$totalIngresos ?>,
    totalEgresos:  <?= (float)$totalEgresos ?>,
    gananciaNeta:  <?= (float)$gananciaNeta ?>,
};

function formatMoney(n) {
    return '$' + parseFloat(n).toLocaleString('es-CO', {minimumFractionDigits: 0, maximumFractionDigits: 0});
}

function descargarReportePDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });

    const pageW = doc.internal.pageSize.getWidth();
    const margin = 14;
    let y = 0;

    // ── Encabezado ──────────────────────────────────────────────────────────
    doc.setFillColor(22, 163, 74); // verde
    doc.rect(0, 0, pageW, 28, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(18);
    doc.setFont('helvetica', 'bold');
    doc.text('SuperFresco — Reporte General', margin, 12);
    doc.setFontSize(9);
    doc.setFont('helvetica', 'normal');
    doc.text(`Año: ${reporteData.anio}   |   Generado: ${reporteData.generado}`, margin, 21);
    doc.setTextColor(30, 30, 30);
    y = 36;

    // ── Resumen ──────────────────────────────────────────────────────────────
    doc.setFontSize(11);
    doc.setFont('helvetica', 'bold');
    doc.setTextColor(22, 163, 74);
    doc.text('Resumen General', margin, y);
    y += 4;

    const r = reporteData.resumen;
    doc.autoTable({
        startY: y,
        margin: { left: margin, right: margin },
        head: [['Indicador', 'Valor']],
        body: [
            ['Usuarios activos',    r.total_usuarios],
            ['Productos activos',   r.total_productos],
            ['Categorías',          r.total_categorias],
            ['Proveedores activos', r.total_proveedores],
            ['Total ventas (monto)',formatMoney(r.ventas_total)],
            ['Cantidad de ventas',  r.ventas_cantidad],
            ['Total compras (monto)',formatMoney(r.compras_total)],
            ['Cantidad de compras', r.compras_cantidad],
        ],
        headStyles: { fillColor: [22, 163, 74], textColor: 255, fontStyle: 'bold', fontSize: 9 },
        bodyStyles: { fontSize: 9 },
        alternateRowStyles: { fillColor: [240, 253, 244] },
        columnStyles: { 1: { halign: 'right' } },
    });
    y = doc.lastAutoTable.finalY + 8;

    // ── Ganancias y Pérdidas ─────────────────────────────────────────────────
    if (reporteData.gananciasPerd.length > 0) {
        if (y > 200) { doc.addPage(); y = 16; }

        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(79, 70, 229); // indigo
        doc.text(`Ganancias y Pérdidas — ${reporteData.anio}`, margin, y);
        y += 4;

        const esPositivo = reporteData.gananciaNeta >= 0;

        doc.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Mes', 'Ingresos', 'Egresos', 'Ganancia / Pérdida', 'Acumulado']],
            body: [
                ...reporteData.gananciasPerd.map(g => [
                    g.mes_nombre,
                    formatMoney(g.ingresos),
                    g.egresos > 0 ? formatMoney(g.egresos) : '—',
                    (g.ganancia >= 0 ? '+' : '') + formatMoney(g.ganancia),
                    (g.acumulado >= 0 ? '+' : '') + formatMoney(g.acumulado),
                ]),
                // Fila de totales
                [
                    'TOTAL ' + reporteData.anio,
                    formatMoney(reporteData.totalIngresos),
                    formatMoney(reporteData.totalEgresos),
                    (reporteData.gananciaNeta >= 0 ? '+' : '') + formatMoney(reporteData.gananciaNeta),
                    (reporteData.gananciaNeta >= 0 ? '+' : '') + formatMoney(reporteData.gananciaNeta),
                ]
            ],
            headStyles: { fillColor: [79, 70, 229], textColor: 255, fontStyle: 'bold', fontSize: 9 },
            bodyStyles: { fontSize: 9 },
            alternateRowStyles: { fillColor: [238, 242, 255] },
            columnStyles: {
                1: { halign: 'right' },
                2: { halign: 'right' },
                3: { halign: 'right' },
                4: { halign: 'right' },
            },
            didParseCell: function(data) {
                const lastRow = reporteData.gananciasPerd.length;
                // Fila de totales — negrita y fondo
                if (data.row.index === lastRow) {
                    data.cell.styles.fontStyle = 'bold';
                    data.cell.styles.fillColor = esPositivo ? [209, 250, 229] : [254, 226, 226];
                }
                // Columna Ganancia/Pérdida — colorear individualmente
                if (data.section === 'body' && data.column.index === 3 && data.row.index < lastRow) {
                    const g = reporteData.gananciasPerd[data.row.index];
                    if (g) {
                        data.cell.styles.textColor = g.ganancia >= 0 ? [5, 150, 105] : [220, 38, 38];
                        data.cell.styles.fontStyle = 'bold';
                    }
                }
            }
        });
        y = doc.lastAutoTable.finalY + 8;
    }

    // ── Ventas por mes ───────────────────────────────────────────────────────
    if (reporteData.ventasMes.length > 0) {
        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(22, 163, 74);
        doc.text(`Ventas por Mes — ${reporteData.anio}`, margin, y);
        y += 4;

        doc.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Mes', 'Cantidad', 'Total']],
            body: reporteData.ventasMes.map(v => [v.mes_nombre, v.cantidad, formatMoney(v.total)]),
            headStyles: { fillColor: [14, 116, 144], textColor: 255, fontStyle: 'bold', fontSize: 9 },
            bodyStyles: { fontSize: 9 },
            alternateRowStyles: { fillColor: [240, 249, 255] },
            columnStyles: { 1: { halign: 'center' }, 2: { halign: 'right' } },
        });
        y = doc.lastAutoTable.finalY + 8;
    }

    // ── Top productos ────────────────────────────────────────────────────────
    if (reporteData.topProductos.length > 0) {
        // Nueva página si queda poco espacio
        if (y > 220) { doc.addPage(); y = 16; }

        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(22, 163, 74);
        doc.text('Top 10 Productos Más Vendidos', margin, y);
        y += 4;

        doc.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['#', 'Producto', 'Código', 'Unidades', 'Ingresos']],
            body: reporteData.topProductos.map((p, i) => [
                i + 1, p.nombre, p.codigo ?? '—', p.total_vendido, formatMoney(p.total_ingresos)
            ]),
            headStyles: { fillColor: [124, 58, 237], textColor: 255, fontStyle: 'bold', fontSize: 9 },
            bodyStyles: { fontSize: 9 },
            alternateRowStyles: { fillColor: [245, 243, 255] },
            columnStyles: { 0: { halign: 'center', cellWidth: 10 }, 3: { halign: 'center' }, 4: { halign: 'right' } },
        });
        y = doc.lastAutoTable.finalY + 8;
    }

    // ── Stock bajo ───────────────────────────────────────────────────────────
    if (reporteData.stockBajo.length > 0) {
        if (y > 220) { doc.addPage(); y = 16; }

        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(22, 163, 74);
        doc.text('Productos con Stock Bajo', margin, y);
        y += 4;

        doc.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Producto', 'Categoría', 'Stock Actual', 'Stock Mínimo']],
            body: reporteData.stockBajo.map(p => [
                p.nombre, p.categoria_nombre ?? '—', p.stock_actual, p.stock_minimo
            ]),
            headStyles: { fillColor: [217, 119, 6], textColor: 255, fontStyle: 'bold', fontSize: 9 },
            bodyStyles: { fontSize: 9 },
            alternateRowStyles: { fillColor: [255, 251, 235] },
            columnStyles: { 2: { halign: 'center' }, 3: { halign: 'center' } },
            didParseCell: function(data) {
                if (data.section === 'body' && data.column.index === 2) {
                    const row = reporteData.stockBajo[data.row.index];
                    if (row && parseInt(row.stock_actual) === 0) {
                        data.cell.styles.textColor = [220, 38, 38];
                        data.cell.styles.fontStyle = 'bold';
                    }
                }
            }
        });
        y = doc.lastAutoTable.finalY + 8;
    }

    // ── Compras por proveedor ────────────────────────────────────────────────
    if (reporteData.comprasProv.length > 0) {
        if (y > 220) { doc.addPage(); y = 16; }

        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(22, 163, 74);
        doc.text('Compras por Proveedor', margin, y);
        y += 4;

        doc.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Proveedor', 'Total Compras', 'Monto Total']],
            body: reporteData.comprasProv.map(c => [c.proveedor, c.total_compras, formatMoney(c.monto_total)]),
            headStyles: { fillColor: [13, 148, 136], textColor: 255, fontStyle: 'bold', fontSize: 9 },
            bodyStyles: { fontSize: 9 },
            alternateRowStyles: { fillColor: [240, 253, 250] },
            columnStyles: { 1: { halign: 'center' }, 2: { halign: 'right' } },
        });
        y = doc.lastAutoTable.finalY + 8;
    }

    // ── Ventas recientes ─────────────────────────────────────────────────────
    if (reporteData.ventasRecientes.length > 0) {
        doc.addPage();
        y = 16;

        doc.setFontSize(11);
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(22, 163, 74);
        doc.text('Ventas Recientes (últimas 20)', margin, y);
        y += 4;

        doc.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Fecha', 'Cliente', 'Cajero', 'Método', 'Estado', 'Total']],
            body: reporteData.ventasRecientes.map(v => {
                const fecha = v.fecha_venta
                    ? new Date(v.fecha_venta).toLocaleDateString('es-CO')
                    : '—';
                const cajero = ((v.cajero_nombres ?? '') + ' ' + (v.cajero_apellidos ?? '')).trim() || '—';
                return [
                    fecha,
                    v.cliente_nombre ?? 'Consumidor final',
                    cajero,
                    v.metodo_pago ?? '—',
                    v.estado ?? '—',
                    formatMoney(v.total),
                ];
            }),
            headStyles: { fillColor: [109, 40, 217], textColor: 255, fontStyle: 'bold', fontSize: 8 },
            bodyStyles: { fontSize: 8 },
            alternateRowStyles: { fillColor: [245, 243, 255] },
            columnStyles: { 5: { halign: 'right' } },
        });
    }

    // ── Pie de página en todas las páginas ───────────────────────────────────
    const totalPages = doc.internal.getNumberOfPages();
    for (let i = 1; i <= totalPages; i++) {
        doc.setPage(i);
        doc.setFontSize(8);
        doc.setTextColor(150);
        doc.setFont('helvetica', 'normal');
        doc.text(
            `SuperFresco — Reporte ${reporteData.anio}   |   Página ${i} de ${totalPages}`,
            pageW / 2, doc.internal.pageSize.getHeight() - 8,
            { align: 'center' }
        );
    }

    doc.save(`reporte_superfresco_${reporteData.anio}.pdf`);
}
</script>

<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
