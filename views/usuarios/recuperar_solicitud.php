<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$alert   = $_SESSION['alert']      ?? null;
$link    = $_SESSION['reset_link'] ?? null;
$email   = $_SESSION['reset_email']?? null;
$enviado = isset($_GET['enviado']);
unset($_SESSION['alert']);
// Limpiar el link solo si el usuario lo vio
if (!$enviado) {
    unset($_SESSION['reset_link'], $_SESSION['reset_email']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperFresco | Recuperar Contraseña</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 100%); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">

        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="login.php" class="inline-flex items-center gap-3 bg-white px-6 py-3 rounded-2xl shadow-sm border border-emerald-100 hover:shadow-md transition">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-emerald-500"></i>
                </div>
                <span class="font-extrabold text-xl text-gray-700">Super<span class="text-emerald-500">Fresco</span></span>
            </a>
        </div>

        <div class="bg-white rounded-3xl shadow-lg border border-emerald-100 overflow-hidden">

            <!-- Header -->
            <div class="bg-gradient-to-r from-emerald-100 to-teal-100 px-8 py-6 text-center relative overflow-hidden">
                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-emerald-200/40"></div>
                <div class="w-14 h-14 rounded-2xl bg-white shadow-sm flex items-center justify-center mx-auto mb-3 relative z-10">
                    <i class="fas fa-key text-emerald-500 text-2xl"></i>
                </div>
                <h2 class="text-xl font-extrabold text-gray-700 relative z-10">Recuperar Contraseña</h2>
                <p class="text-gray-500 text-sm mt-1 relative z-10">Ingresa tu correo y te generamos un enlace</p>
            </div>

            <div class="p-8">

                <?php if ($enviado && $link): ?>
                <!-- ── Enlace generado ── -->
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 mb-6">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-200 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-check text-emerald-600"></i>
                        </div>
                        <div>
                            <p class="font-bold text-emerald-700 text-sm">¡Enlace generado!</p>
                            <p class="text-xs text-emerald-600">Para: <strong><?= htmlspecialchars($email) ?></strong></p>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mb-3">
                        <i class="fas fa-clock text-amber-400 mr-1"></i>
                        Este enlace expira en <strong>1 hora</strong>.
                    </p>

                    <!-- Enlace copiable -->
                    <div class="bg-white border border-emerald-200 rounded-xl p-3 flex items-center gap-2">
                        <input type="text" id="linkReset" value="<?= htmlspecialchars($link) ?>" readonly
                               class="flex-1 text-xs text-gray-600 bg-transparent outline-none truncate font-mono">
                        <button onclick="copiarLink()" id="btnCopiar"
                                class="flex-shrink-0 bg-emerald-100 hover:bg-emerald-200 text-emerald-700 text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                            <i class="fas fa-copy text-xs"></i> Copiar
                        </button>
                    </div>

                    <!-- Botón directo -->
                    <a href="<?= htmlspecialchars($link) ?>"
                       class="mt-3 flex items-center justify-center gap-2 w-full bg-emerald-400 hover:bg-emerald-500 text-white font-bold py-3 rounded-2xl transition text-sm shadow-sm shadow-emerald-200">
                        <i class="fas fa-arrow-right"></i> Ir a cambiar contraseña
                    </a>
                </div>

                <div class="text-center">
                    <button onclick="window.location.href='recuperar_solicitud.php'"
                            class="text-sm text-gray-400 hover:text-emerald-500 transition">
                        <i class="fas fa-rotate-left mr-1"></i> Solicitar otro enlace
                    </button>
                </div>

                <?php else: ?>
                <!-- ── Formulario de solicitud ── -->
                <form action="../../controllers/RecuperarController.php?accion=enviar" method="POST" class="space-y-5">
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">
                            <i class="fas fa-envelope text-emerald-400 mr-1"></i>
                            Correo Electrónico *
                        </label>
                        <input type="email" name="email" required placeholder="correo@ejemplo.com"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-emerald-300 focus:bg-white outline-none transition">
                        <p class="text-xs text-gray-400 mt-1.5">
                            <i class="fas fa-info-circle mr-1"></i>
                            Ingresa el correo con el que te registraste.
                        </p>
                    </div>

                    <button type="submit"
                            class="w-full bg-emerald-400 hover:bg-emerald-500 text-white font-extrabold py-3.5 rounded-2xl transition text-sm shadow-md shadow-emerald-200">
                        <i class="fas fa-paper-plane mr-2"></i> Generar Enlace de Recuperación
                    </button>
                </form>
                <?php endif; ?>

                <div class="mt-6 text-center">
                    <a href="login.php" class="text-sm text-gray-400 hover:text-emerald-500 transition flex items-center justify-center gap-1">
                        <i class="fas fa-arrow-left text-xs"></i> Volver al inicio de sesión
                    </a>
                </div>
            </div>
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
        });
    </script>
    <?php endif; ?>

    <script>
    function copiarLink() {
        const input = document.getElementById('linkReset');
        input.select();
        input.setSelectionRange(0, 99999);
        navigator.clipboard.writeText(input.value).then(() => {
            const btn = document.getElementById('btnCopiar');
            btn.innerHTML = '<i class="fas fa-check text-xs"></i> ¡Copiado!';
            btn.classList.replace('bg-emerald-100', 'bg-emerald-300');
            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-copy text-xs"></i> Copiar';
                btn.classList.replace('bg-emerald-300', 'bg-emerald-100');
            }, 2000);
        });
    }
    </script>
</body>
</html>
