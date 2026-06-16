<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Categoria.php';

$db         = (new Database())->conectar();
$categorias = (new Categoria($db))->obtenerTodas();

$titulo = 'Categorías'; $pagina = 'categorias';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Categorías</h1>
        <p class="text-gray-400 text-sm mt-0.5"><?= count($categorias) ?> categorías registradas</p>
    </div>
    <button onclick="document.getElementById('modalCrear').classList.remove('hidden')"
            class="flex items-center gap-2 bg-sky-400 hover:bg-sky-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-sky-200">
        <i class="fas fa-plus"></i> Nueva Categoría
    </button>
</div>

<!-- Cards de categorías -->
<?php if (!empty($categorias)): ?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    <?php
    $cards  = ['card-mint','card-sky','card-lavender','card-peach','card-teal','card-lilac','card-lemon','card-rose'];
    $icons  = ['fa-apple-whole','fa-drumstick-bite','fa-bottle-water','fa-bread-slice','fa-soap','fa-tag','fa-box','fa-leaf'];
    $texts  = ['text-emerald-700','text-blue-700','text-violet-700','text-orange-700','text-teal-700','text-purple-700','text-yellow-700','text-rose-700'];
    foreach ($categorias as $i => $c):
        $g  = $cards[$i % count($cards)];
        $ic = $icons[$i % count($icons)];
        $tx = $texts[$i % count($texts)];
    ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition group">
        <div class="<?= $g ?> px-5 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/60 flex items-center justify-center">
                    <i class="fas <?= $ic ?> <?= $tx ?> text-lg"></i>
                </div>
                <div>
                    <p class="font-bold <?= $tx ?>"><?= htmlspecialchars($c['nombre']) ?></p>
                    <p class="text-xs <?= $tx ?> opacity-70"><?= htmlspecialchars($c['descripcion'] ?: 'Sin descripción') ?></p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 opacity-0 group-hover:opacity-100 transition">
                <button onclick='abrirEditar(<?= json_encode($c) ?>)'
                        class="w-8 h-8 rounded-xl bg-white/70 text-sky-500 hover:bg-white transition flex items-center justify-center">
                    <i class="fas fa-pen text-xs"></i>
                </button>
                <a href="../../controllers/AdminCategoriaController.php?accion=eliminar&id=<?= $c['id_categoria'] ?>"
                   onclick="return confirm('¿Eliminar esta categoría?')"
                   class="w-8 h-8 rounded-xl bg-white/70 text-rose-400 hover:bg-white transition flex items-center justify-center">
                    <i class="fas fa-trash text-xs"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-14 text-center mb-6">
    <div class="w-16 h-16 rounded-2xl bg-sky-100 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-tags text-sky-400 text-2xl"></i>
    </div>
    <p class="text-gray-400 font-medium">No hay categorías registradas.</p>
</div>
<?php endif; ?>

<!-- Tabla -->
<?php if (!empty($categorias)): ?>
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="font-bold text-gray-600 text-sm">Lista completa</h2>
        <div class="relative max-w-xs">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscar" placeholder="Buscar..." onkeyup="filtrar('tablaBody','buscar')"
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-sky-300 bg-gray-50 focus:bg-white transition">
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">#</th>
                    <th class="px-5 py-3.5 text-left font-bold">Nombre</th>
                    <th class="px-5 py-3.5 text-left font-bold">Descripción</th>
                    <th class="px-5 py-3.5 text-left font-bold">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaBody" class="divide-y divide-gray-50">
            <?php foreach ($categorias as $i => $c): ?>
                <tr class="hover:bg-sky-50/40 transition-colors">
                    <td class="px-5 py-3.5 text-gray-400 text-xs font-mono"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></td>
                    <td class="px-5 py-3.5 font-semibold text-gray-700"><?= htmlspecialchars($c['nombre']) ?></td>
                    <td class="px-5 py-3.5 text-gray-500"><?= htmlspecialchars($c['descripcion'] ?: '—') ?></td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-1.5">
                            <button onclick='abrirEditar(<?= json_encode($c) ?>)'
                                    class="w-8 h-8 rounded-xl bg-sky-100 text-sky-500 hover:bg-sky-200 transition flex items-center justify-center">
                                <i class="fas fa-pen text-xs"></i>
                            </button>
                            <a href="../../controllers/AdminCategoriaController.php?accion=eliminar&id=<?= $c['id_categoria'] ?>"
                               onclick="return confirm('¿Eliminar esta categoría?')"
                               class="w-8 h-8 rounded-xl bg-rose-100 text-rose-400 hover:bg-rose-200 transition flex items-center justify-center">
                                <i class="fas fa-trash text-xs"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Modal Crear -->
<div id="modalCrear" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-md border border-sky-100">
        <div class="bg-sky-50 border-b border-sky-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-200 flex items-center justify-center"><i class="fas fa-tag text-sky-600"></i></div>
                <h3 class="font-bold text-gray-700">Nueva Categoría</h3>
            </div>
            <button onclick="document.getElementById('modalCrear').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminCategoriaController.php?accion=crear" method="POST" class="p-6 space-y-4">
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombre *</label>
                <input type="text" name="nombre" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Descripción</label>
                <textarea name="descripcion" rows="3" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalCrear').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-sky-400 hover:bg-sky-500 text-white rounded-xl font-bold transition shadow-sm">Crear</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div id="modalEditar" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-md border border-violet-100">
        <div class="bg-violet-50 border-b border-violet-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-violet-200 flex items-center justify-center"><i class="fas fa-pen text-violet-600"></i></div>
                <h3 class="font-bold text-gray-700">Editar Categoría</h3>
            </div>
            <button onclick="document.getElementById('modalEditar').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminCategoriaController.php?accion=editar" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="id_categoria" id="edit_id">
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombre *</label>
                <input type="text" name="nombre" id="edit_nombre" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Descripción</label>
                <textarea name="descripcion" id="edit_descripcion" rows="3" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-violet-300 outline-none bg-gray-50 focus:bg-white transition resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalEditar').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-violet-400 hover:bg-violet-500 text-white rounded-xl font-bold transition shadow-sm">Guardar</button>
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
function abrirEditar(c) {
    document.getElementById('edit_id').value          = c.id_categoria;
    document.getElementById('edit_nombre').value      = c.nombre;
    document.getElementById('edit_descripcion').value = c.descripcion || '';
    document.getElementById('modalEditar').classList.remove('hidden');
}
</script>
<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
