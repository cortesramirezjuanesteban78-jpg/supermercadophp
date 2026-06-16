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
    <title>SuperFresco | Iniciar Sesión</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 100%); }
        .input-field:focus { box-shadow: 0 0 0 3px rgba(110,231,183,.3); }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-6px)} }
        .float { animation: float 3s ease-in-out infinite; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-4xl">
        <div class="bg-white rounded-3xl shadow-lg overflow-hidden flex flex-col md:flex-row border border-emerald-100">

            <!-- Panel izquierdo pastel -->
            <div class="md:w-5/12 bg-gradient-to-br from-emerald-100 via-teal-50 to-sky-100 p-10 flex flex-col justify-between relative overflow-hidden">
                <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-emerald-200/40"></div>
                <div class="absolute -left-6 -bottom-6 w-32 h-32 rounded-full bg-teal-200/30"></div>

                <div class="relative z-10">
                    <div class="flex items-center gap-3 mb-10">
                        <div class="w-12 h-12 rounded-2xl bg-white shadow-sm flex items-center justify-center float">
                            <i class="fas fa-shopping-cart text-emerald-500 text-xl"></i>
                        </div>
                        <div>
                            <span class="font-extrabold text-2xl text-gray-700">Super<span class="text-emerald-500">Fresco</span></span>
                            <p class="text-xs text-gray-400">Sistema de Gestión</p>
                        </div>
                    </div>
                    <h2 class="text-2xl font-extrabold text-gray-700 mb-3 leading-snug">¡Bienvenido<br>de nuevo! 🌿</h2>
                    <p class="text-gray-500 text-sm leading-relaxed">
                        Accede a tu cuenta para gestionar productos, inventario y reportes del supermercado.
                    </p>
                </div>

                <div class="relative z-10 grid grid-cols-3 gap-2 mt-8">
                    <?php foreach ([['fa-box-open','Productos'],['fa-chart-bar','Reportes'],['fa-warehouse','Inventario']] as $f): ?>
                    <div class="bg-white/70 rounded-2xl p-3 text-center border border-white">
                        <i class="fas <?= $f[0] ?> text-emerald-400 text-lg mb-1 block"></i>
                        <p class="text-gray-600 text-xs font-semibold"><?= $f[1] ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Panel derecho -->
            <div class="md:w-7/12 p-10 flex flex-col justify-center">
                <div class="mb-8">
                    <h1 class="text-2xl font-extrabold text-gray-700">Iniciar Sesión</h1>
                    <p class="text-gray-400 text-sm mt-1">Ingresa tus credenciales para continuar</p>
                </div>

                <form action="../../controllers/AuthController.php" method="POST" class="space-y-5">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Correo Electrónico</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                <i class="fas fa-envelope text-gray-300 text-sm"></i>
                            </div>
                            <input type="email" name="email" placeholder="ejemplo@correo.com" required
                                   class="input-field w-full pl-11 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:outline-none focus:border-emerald-300 focus:bg-white transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Contraseña</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                <i class="fas fa-lock text-gray-300 text-sm"></i>
                            </div>
                            <input type="password" name="password" id="passInput" placeholder="••••••••" required
                                   class="input-field w-full pl-11 pr-11 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:outline-none focus:border-emerald-300 focus:bg-white transition">
                            <button type="button" onclick="togglePass()" class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-300 hover:text-gray-500">
                                <i class="fas fa-eye text-sm" id="eyeIcon"></i>
                            </button>
                        </div>
                        <div class="text-right mt-1.5">
                            <a href="recuperar_solicitud.php"
                               class="text-xs text-emerald-500 hover:text-emerald-600 font-semibold hover:underline transition">
                                <i class="fas fa-key mr-1"></i>¿Olvidaste tu contraseña?
                            </a>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full bg-emerald-400 hover:bg-emerald-500 text-white font-extrabold py-3.5 rounded-2xl transition text-sm shadow-md shadow-emerald-200">
                        <i class="fas fa-sign-in-alt mr-2"></i> Ingresar
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-sm text-gray-400">¿No tienes cuenta?
                        <a href="registre.php" class="text-emerald-500 font-bold hover:text-emerald-600">Regístrate aquí</a>
                    </p>
                </div>

                <div class="mt-6 flex items-center justify-center gap-2 text-xs text-gray-300">
                    <i class="fas fa-shield-halved text-emerald-300"></i>
                    <span>Conexión segura — SuperFresco © <?= date('Y') ?></span>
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
    function togglePass() {
        const input = document.getElementById('passInput');
        const icon  = document.getElementById('eyeIcon');
        input.type  = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    }
    </script>
</body>
</html>
