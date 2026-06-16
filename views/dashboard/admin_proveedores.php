<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Proveedor.php';

$db          = (new Database())->conectar();
$proveedores = (new Proveedor($db))->obtenerTodos();
$activos     = count(array_filter($proveedores, fn($p) => $p['estado']));

$titulo = 'Proveedores'; $pagina = 'proveedores';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Proveedores</h1>
        <p class="text-gray-500 text-sm mt-0.5"><?= count($proveedores) ?> proveedores — <?= $activos ?> activos</p>
    </div>
    <button onclick="document.getElementById('modalCrear').classList.remove('hidden')"
            class="flex items-center gap-2 bg-teal-400 hover:bg-teal-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-teal-200">
        <i class="fas fa-plus"></i> Nuevo Proveedor
    </button>
</div>

<!-- Mini stats -->
<div class="grid grid-cols-2 gap-4 mb-6">
    <div class="card-teal rounded-2xl p-5 shadow-sm relative overflow-hidden">
        <div class="absolute -right-3 -top-3 w-16 h-16 rounded-full bg-white/30"></div>
        <div class="relative z-10 flex items-center gap-4">
            <i class="fas fa-truck text-3xl text-teal-700 opacity-80"></i>
            <div>
                <p class="text-3xl font-extrabold text-teal-800"><?= $activos ?></p>
                <p class="text-sm text-teal-700 font-semibold">Proveedores Activos</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center text-gray-500 text-xl"><i class="fas fa-ban"></i></div>
        <div>
            <p class="text-3xl font-extrabold text-gray-700"><?= count($proveedores) - $activos ?></p>
            <p class="text-sm text-gray-500">Inactivos</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="font-bold text-gray-600 text-sm flex items-center gap-2"><i class="fas fa-truck text-teal-400"></i> Lista de Proveedores</h2>
        <div class="relative max-w-xs">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscar" placeholder="Buscar..." onkeyup="filtrar('tablaBody','buscar')"
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-teal-300 bg-gray-50 focus:bg-white transition">
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">#</th>
                    <th class="px-5 py-3.5 text-left font-bold">Proveedor</th>
                    <th class="px-5 py-3.5 text-left font-bold">Documento</th>
                    <th class="px-5 py-3.5 text-left font-bold">Teléfono</th>
                    <th class="px-5 py-3.5 text-left font-bold">Correo</th>
                    <th class="px-5 py-3.5 text-left font-bold">Dirección</th>
                    <th class="px-5 py-3.5 text-left font-bold">Estado</th>
                    <th class="px-5 py-3.5 text-left font-bold">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaBody" class="divide-y divide-gray-50">
            <?php if (empty($proveedores)): ?>
                <tr><td colspan="8" class="px-5 py-14 text-center text-gray-400"><i class="fas fa-truck text-4xl mb-3 block opacity-30"></i>No hay proveedores registrados.</td></tr>
            <?php else: foreach ($proveedores as $i => $p): ?>
                <tr class="hover:bg-teal-50/40 transition-colors">
                    <td class="px-5 py-3.5 text-gray-400 font-mono text-xs"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="card-teal w-9 h-9 rounded-xl flex items-center justify-center text-teal-700 text-xs flex-shrink-0">
                                <i class="fas fa-truck"></i>
                            </div>
                            <span class="font-semibold text-gray-700"><?= htmlspecialchars($p['nombre']) ?></span>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-gray-500 font-mono text-xs"><?= htmlspecialchars($p['documento'] ?: '—') ?></td>
                    <td class="px-5 py-3.5 text-gray-600"><?= htmlspecialchars($p['telefono'] ?: '—') ?></td>
                    <td class="px-5 py-3.5 text-gray-600"><?= htmlspecialchars($p['correo'] ?: '—') ?></td>
                    <td class="px-5 py-3.5 text-gray-500 text-xs max-w-[150px] truncate"><?= htmlspecialchars($p['direccion'] ?: '—') ?></td>
                    <td class="px-5 py-3.5">
                        <?php if ($p['estado']): ?>
                            <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-full">● Activo</span>
                        <?php else: ?>
                            <span class="bg-rose-100 text-rose-500 text-xs font-bold px-2.5 py-1 rounded-full">● Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-1.5">
                            <button onclick='abrirEditar(<?= json_encode($p) ?>)'
                                    class="w-8 h-8 rounded-xl bg-sky-100 text-sky-500 hover:bg-sky-200 transition flex items-center justify-center">
                                <i class="fas fa-pen text-xs"></i>
                            </button>
                            <a href="../../controllers/AdminProveedorController.php?accion=toggleEstado&id=<?= $p['id_proveedor'] ?>&estado=<?= $p['estado'] ?>"
                               class="w-8 h-8 rounded-xl bg-amber-100 text-amber-500 hover:bg-amber-200 transition flex items-center justify-center">
                                <i class="fas <?= $p['estado'] ? 'fa-toggle-on' : 'fa-toggle-off' ?> text-xs"></i>
                            </a>
                            <a href="../../controllers/AdminProveedorController.php?accion=eliminar&id=<?= $p['id_proveedor'] ?>"
                               onclick="return confirm('¿Eliminar este proveedor?')"
                               class="w-8 h-8 rounded-xl bg-rose-100 text-rose-400 hover:bg-rose-200 transition flex items-center justify-center">
                                <i class="fas fa-trash text-xs"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear -->
<div id="modalCrear" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg border border-teal-100">
        <div class="bg-teal-50 border-b border-teal-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-teal-200 flex items-center justify-center"><i class="fas fa-truck text-teal-700"></i></div>
                <h3 class="font-bold text-gray-700">Nuevo Proveedor</h3>
            </div>
            <button onclick="document.getElementById('modalCrear').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminProveedorController.php?accion=crear" method="POST" class="p-6 space-y-4">
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombre *</label>
                <input type="text" name="nombre" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Documento</label>
                    <input type="text" name="documento" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Teléfono</label>
                    <input type="text" name="telefono" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Correo</label>
                <input type="email" name="correo" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Dirección</label>
                <textarea name="direccion" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-teal-300 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalCrear').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-teal-400 hover:bg-teal-500 text-white rounded-xl font-bold transition shadow-sm">Crear</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div id="modalEditar" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg border border-sky-100">
        <div class="bg-sky-50 border-b border-sky-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-200 flex items-center justify-center"><i class="fas fa-pen text-sky-600"></i></div>
                <h3 class="font-bold text-gray-700">Editar Proveedor</h3>
            </div>
            <button onclick="document.getElementById('modalEditar').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminProveedorController.php?accion=editar" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="id_proveedor" id="edit_id">
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombre *</label>
                <input type="text" name="nombre" id="edit_nombre" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Documento</label>
                    <input type="text" name="documento" id="edit_documento" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Teléfono</label>
                    <input type="text" name="telefono" id="edit_telefono" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Correo</label>
                <input type="email" name="correo" id="edit_correo" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Dirección</label>
                <textarea name="direccion" id="edit_direccion" rows="2" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalEditar').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-sky-400 hover:bg-sky-500 text-white rounded-xl font-bold transition shadow-sm">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
function filtrar(tbodyId, inputId) {
    const q = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll('#'+tbodyId+' tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}
function abrirEditar(p) {
    document.getElementById('edit_id').value        = p.id_proveedor;
    document.getElementById('edit_nombre').value    = p.nombre;
    document.getElementById('edit_documento').value = p.documento || '';
    document.getElementById('edit_telefono').value  = p.telefono || '';
    document.getElementById('edit_correo').value    = p.correo || '';
    document.getElementById('edit_direccion').value = p.direccion || '';
    document.getElementById('modalEditar').classList.remove('hidden');
}
</script>
<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
