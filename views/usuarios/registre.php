<?php
session_start();
$alert = $_SESSION['alert'] ?? null;
unset($_SESSION['alert']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperFresco | Crear Cuenta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 100%); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center py-10 px-4">

    <div class="w-full max-w-xl">

        <!-- Logo -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center gap-3 bg-white px-6 py-3 rounded-2xl shadow-sm border border-emerald-100">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-emerald-500"></i>
                </div>
                <span class="font-extrabold text-xl text-gray-700">Super<span class="text-emerald-500">Fresco</span></span>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-lg overflow-hidden border border-emerald-100">
            <!-- Header pastel -->
            <div class="bg-gradient-to-r from-emerald-100 to-teal-100 px-8 py-6 text-center relative overflow-hidden">
                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-emerald-200/40"></div>
                <div class="relative z-10">
                    <h2 class="text-xl font-extrabold text-gray-700">Crea tu Cuenta 🌱</h2>
                    <p class="text-gray-500 text-sm mt-1">Únete a SuperFresco hoy mismo</p>
                </div>
            </div>

            <form action="../../controllers/UsuarioController.php" method="POST" class="p-8 space-y-4">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">Nombres *</label>
                        <input type="text" name="nombres" required maxlength="100" placeholder="Juan Carlos"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">Apellidos *</label>
                        <input type="text" name="apellidos" required maxlength="100" placeholder="Pérez Rodríguez"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Correo Electrónico *</label>
                    <input type="email" name="email" required maxlength="150" placeholder="correo@ejemplo.com"
                           class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                </div>

                <div>
                    <label class="text-xs font-bold text-gray-500 block mb-1.5">Teléfono</label>
                    <input type="text" name="telefono" maxlength="30" placeholder="3001234567"
                           class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">Contraseña *</label>
                        <input type="password" name="password" required placeholder="Mín. 6 caracteres"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">Confirmar *</label>
                        <input type="password" name="confirmar_password" required placeholder="Repetir contraseña"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                    </div>
                </div>

                <div class="flex items-start gap-3 p-4 bg-emerald-50 rounded-2xl border border-emerald-100">
                    <input id="terms" type="checkbox" required class="w-4 h-4 mt-0.5 border border-gray-300 rounded text-emerald-500 focus:ring-emerald-300 flex-shrink-0">
                    <label for="terms" class="text-xs text-gray-500 leading-relaxed cursor-pointer">
                        Acepto los <span class="text-emerald-600 font-semibold">términos de servicio</span> y la <span class="text-emerald-600 font-semibold">política de privacidad</span> de SuperFresco.
                    </label>
                </div>

                <button type="submit"
                        class="w-full bg-emerald-400 hover:bg-emerald-500 text-white font-extrabold py-3.5 rounded-2xl transition shadow-md shadow-emerald-200 text-sm">
                    <i class="fas fa-user-plus mr-2"></i> Crear Mi Cuenta
                </button>

                <div class="text-center">
                    <p class="text-sm text-gray-400">
                        ¿Ya tienes cuenta? <a href="login.php" class="text-emerald-500 font-bold hover:text-emerald-600">Inicia sesión aquí</a>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <?php if ($alert): ?>
    <script>
        Swal.fire({
            icon: '<?= htmlspecialchars($alert['icon']) ?>',
            title: '<?= htmlspecialchars($alert['title']) ?>',
            text: '<?= htmlspecialchars($alert['text']) ?>',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#34d399',
            customClass: { popup: 'rounded-3xl' }
        }).then(() => {
            <?php if (!empty($alert['redirect'])): ?>
                window.location.href = '<?= htmlspecialchars($alert['redirect']) ?>';
            <?php endif; ?>
        });
    </script>
    <?php endif; ?>
</body>
</html>
