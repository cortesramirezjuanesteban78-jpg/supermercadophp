<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../../views/usuarios/login.php"); exit;
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Usuario.php';

$db       = (new Database())->conectar();
$usuarios = (new Usuario($db))->obtenerTodos();
$admins   = count(array_filter($usuarios, fn($u) => $u['rol'] === 'administrador'));
$clientes = count(array_filter($usuarios, fn($u) => $u['rol'] === 'cliente'));

$titulo = 'Usuarios'; $pagina = 'usuarios';
include __DIR__ . '/../layouts/navbar_admin.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-700">Usuarios</h1>
        <p class="text-gray-400 text-sm mt-0.5"><?= count($usuarios) ?> cuentas registradas</p>
    </div>
    <button onclick="document.getElementById('modalCrear').classList.remove('hidden')"
            class="flex items-center gap-2 bg-emerald-400 hover:bg-emerald-500 text-white px-5 py-2.5 rounded-2xl font-bold text-sm transition shadow-sm shadow-emerald-200">
        <i class="fas fa-user-plus"></i> Nuevo Usuario
    </button>
</div>

<!-- Mini stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="card-mint rounded-2xl p-4 flex items-center gap-3 shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-white/60 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-users text-emerald-700 text-lg"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-emerald-800"><?= count($usuarios) ?></p>
            <p class="text-xs text-emerald-700 font-semibold">Total</p>
        </div>
    </div>
    <div class="card-lavender rounded-2xl p-4 flex items-center gap-3 shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-white/60 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-shield-halved text-violet-700 text-lg"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-violet-800"><?= $admins ?></p>
            <p class="text-xs text-violet-700 font-semibold">Admins</p>
        </div>
    </div>
    <div class="card-sky rounded-2xl p-4 flex items-center gap-3 shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-white/60 flex items-center justify-center flex-shrink-0">
            <i class="fas fa-user text-blue-700 text-lg"></i>
        </div>
        <div>
            <p class="text-2xl font-extrabold text-blue-800"><?= $clientes ?></p>
            <p class="text-xs text-blue-700 font-semibold">Clientes</p>
        </div>
    </div>
</div>

<!-- Tabla -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100">
    <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 max-w-sm">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-sm"></i>
            <input type="text" id="buscar" placeholder="Buscar usuario..." onkeyup="filtrar('tablaBody','buscar')"
                   class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-emerald-300 bg-gray-50 focus:bg-white transition">
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="thead-pastel">
                <tr class="text-xs uppercase tracking-wider">
                    <th class="px-5 py-3.5 text-left font-bold">#</th>
                    <th class="px-5 py-3.5 text-left font-bold">Usuario</th>
                    <th class="px-5 py-3.5 text-left font-bold">Correo</th>
                    <th class="px-5 py-3.5 text-left font-bold">Teléfono</th>
                    <th class="px-5 py-3.5 text-left font-bold">Rol</th>
                    <th class="px-5 py-3.5 text-left font-bold">Estado</th>
                    <th class="px-5 py-3.5 text-left font-bold">Registro</th>
                    <th class="px-5 py-3.5 text-left font-bold">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaBody" class="divide-y divide-gray-50">
            <?php if (empty($usuarios)): ?>
                <tr><td colspan="8" class="px-5 py-14 text-center text-gray-400"><i class="fas fa-users text-4xl mb-3 block opacity-40"></i>No hay usuarios registrados.</td></tr>
            <?php else: foreach ($usuarios as $i => $u): ?>
                <tr class="hover:bg-emerald-50/50 transition-colors">
                    <td class="px-5 py-3.5 text-gray-400 text-xs font-mono"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-emerald-100 flex items-center justify-center font-bold text-emerald-600 text-xs flex-shrink-0">
                                <?= strtoupper(mb_substr($u['nombres'],0,1).mb_substr($u['apellidos'],0,1)) ?>
                            </div>
                            <span class="font-semibold text-gray-700"><?= htmlspecialchars($u['nombres'].' '.$u['apellidos']) ?></span>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-gray-500"><?= htmlspecialchars($u['email']) ?></td>
                    <td class="px-5 py-3.5 text-gray-400"><?= htmlspecialchars($u['telefono'] ?: '—') ?></td>
                    <td class="px-5 py-3.5">
                        <?php if ($u['rol']==='administrador'): ?>
                            <span class="bg-violet-100 text-violet-600 text-xs font-bold px-2.5 py-1 rounded-full">Admin</span>
                        <?php elseif ($u['rol']==='empleado'): ?>
                            <span class="bg-sky-100 text-sky-600 text-xs font-bold px-2.5 py-1 rounded-full">Empleado</span>
                        <?php else: ?>
                            <span class="bg-emerald-100 text-emerald-600 text-xs font-bold px-2.5 py-1 rounded-full">Cliente</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5">
                        <?php if ($u['estado']): ?>
                            <span class="bg-emerald-100 text-emerald-600 text-xs font-bold px-2.5 py-1 rounded-full">● Activo</span>
                        <?php else: ?>
                            <span class="bg-rose-100 text-rose-500 text-xs font-bold px-2.5 py-1 rounded-full">● Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 text-gray-400 text-xs"><?= $u['fecha_creacion'] ? date('d/m/Y', strtotime($u['fecha_creacion'])) : '—' ?></td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-1.5">
                            <button onclick='abrirEditar(<?= json_encode($u) ?>)'
                                    class="w-8 h-8 rounded-xl bg-sky-100 text-sky-500 hover:bg-sky-200 transition flex items-center justify-center" title="Editar">
                                <i class="fas fa-pen text-xs"></i>
                            </button>
                            <a href="../../controllers/AdminUsuarioController.php?accion=toggleEstado&id=<?= $u['id_usuario'] ?>&estado=<?= $u['estado'] ?>"
                               class="w-8 h-8 rounded-xl bg-amber-100 text-amber-500 hover:bg-amber-200 transition flex items-center justify-center">
                                <i class="fas <?= $u['estado'] ? 'fa-toggle-on' : 'fa-toggle-off' ?> text-xs"></i>
                            </a>
                            <a href="../../controllers/AdminUsuarioController.php?accion=eliminar&id=<?= $u['id_usuario'] ?>"
                               onclick="return confirm('¿Eliminar este usuario?')"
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
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg border border-emerald-100">
        <div class="bg-emerald-50 border-b border-emerald-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-200 flex items-center justify-center"><i class="fas fa-user-plus text-emerald-600"></i></div>
                <h3 class="font-bold text-gray-700">Nuevo Usuario</h3>
            </div>
            <button onclick="document.getElementById('modalCrear').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminUsuarioController.php?accion=crear" method="POST" class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombres *</label>
                    <input type="text" name="nombres" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Apellidos *</label>
                    <input type="text" name="apellidos" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Correo *</label>
                <input type="email" name="email" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Contraseña *</label>
                    <input type="password" name="password" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Teléfono</label>
                    <input type="text" name="telefono" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Rol</label>
                <select name="rol" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-emerald-300 outline-none bg-gray-50">
                    <option value="cliente">Cliente</option>
                    <option value="empleado">Empleado</option>
                    <option value="administrador">Administrador</option>
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="document.getElementById('modalCrear').classList.add('hidden')" class="px-4 py-2.5 text-sm text-gray-500 border border-gray-200 rounded-xl hover:bg-gray-50 font-medium">Cancelar</button>
                <button type="submit" class="px-6 py-2.5 text-sm bg-emerald-400 hover:bg-emerald-500 text-white rounded-xl font-bold transition shadow-sm">Crear</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div id="modalEditar" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/20 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-lg border border-sky-100">
        <div class="bg-sky-50 border-b border-sky-100 px-6 py-4 rounded-t-3xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-200 flex items-center justify-center"><i class="fas fa-user-pen text-sky-600"></i></div>
                <h3 class="font-bold text-gray-700">Editar Usuario</h3>
            </div>
            <button onclick="document.getElementById('modalEditar').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 w-8 h-8 rounded-xl hover:bg-gray-100 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form action="../../controllers/AdminUsuarioController.php?accion=editar" method="POST" class="p-6 space-y-4">
            <input type="hidden" name="id_usuario" id="edit_id">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombres *</label>
                    <input type="text" name="nombres" id="edit_nombres" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Apellidos *</label>
                    <input type="text" name="apellidos" id="edit_apellidos" required class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Nueva Contraseña</label>
                    <input type="password" name="password" placeholder="Dejar vacío para no cambiar" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Teléfono</label>
                    <input type="text" name="telefono" id="edit_telefono" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label class="text-xs font-bold text-gray-500 block mb-1.5">Rol</label>
                <select name="rol" id="edit_rol" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:ring-2 focus:ring-sky-300 outline-none bg-gray-50">
                    <option value="cliente">Cliente</option>
                    <option value="empleado">Empleado</option>
                    <option value="administrador">Administrador</option>
                </select>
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
function abrirEditar(u) {
    document.getElementById('edit_id').value        = u.id_usuario;
    document.getElementById('edit_nombres').value   = u.nombres;
    document.getElementById('edit_apellidos').value = u.apellidos;
    document.getElementById('edit_telefono').value  = u.telefono || '';
    document.getElementById('edit_rol').value       = u.rol;
    document.getElementById('modalEditar').classList.remove('hidden');
}
</script>
<?php include __DIR__ . '/../layouts/footer_admin.php'; ?>
