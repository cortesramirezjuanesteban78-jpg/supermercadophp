<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Si se llega directamente por GET, el controlador ya validó el token
// y definió $tokenValido y $emailReset. Si no, redirigir.
if (!isset($tokenValido)) {
    // Llamado directo por GET — delegar al controlador
    require_once __DIR__ . '/../../controllers/RecuperarController.php';
    exit;
}

$alert = $_SESSION['alert'] ?? null;
unset($_SESSION['alert']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperFresco | Nueva Contraseña</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 100%); }
        .strength-bar { transition: width .3s, background-color .3s; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md">

        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-3 bg-white px-6 py-3 rounded-2xl shadow-sm border border-emerald-100">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-emerald-500"></i>
                </div>
                <span class="font-extrabold text-xl text-gray-700">Super<span class="text-emerald-500">Fresco</span></span>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-lg border border-emerald-100 overflow-hidden">

            <!-- Header -->
            <div class="bg-gradient-to-r from-sky-100 to-blue-100 px-8 py-6 text-center relative overflow-hidden">
                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-sky-200/40"></div>
                <div class="w-14 h-14 rounded-2xl bg-white shadow-sm flex items-center justify-center mx-auto mb-3 relative z-10">
                    <i class="fas fa-lock-open text-sky-500 text-2xl"></i>
                </div>
                <h2 class="text-xl font-extrabold text-gray-700 relative z-10">Nueva Contraseña</h2>
                <p class="text-gray-500 text-sm mt-1 relative z-10">
                    Cuenta: <strong class="text-sky-600"><?= htmlspecialchars($emailReset) ?></strong>
                </p>
            </div>

            <div class="p-8">
                <form action="../../controllers/RecuperarController.php?accion=guardar" method="POST"
                      class="space-y-5" onsubmit="return validarForm()">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($tokenValido) ?>">

                    <!-- Nueva contraseña -->
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">
                            <i class="fas fa-lock text-sky-400 mr-1"></i>
                            Nueva Contraseña *
                        </label>
                        <div class="relative">
                            <input type="password" name="password" id="passNueva" required
                                   placeholder="Mínimo 6 caracteres"
                                   oninput="medirFuerza(this.value)"
                                   class="w-full pl-4 pr-11 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-sky-300 focus:bg-white outline-none transition">
                            <button type="button" onclick="toggleVer('passNueva','eyeNueva')"
                                    class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-300 hover:text-gray-500">
                                <i class="fas fa-eye text-sm" id="eyeNueva"></i>
                            </button>
                        </div>
                        <!-- Barra de fortaleza -->
                        <div class="mt-2 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div id="strengthBar" class="strength-bar h-full rounded-full w-0 bg-gray-300"></div>
                        </div>
                        <p id="strengthText" class="text-xs text-gray-400 mt-1"></p>
                    </div>

                    <!-- Confirmar contraseña -->
                    <div>
                        <label class="text-xs font-bold text-gray-500 block mb-1.5">
                            <i class="fas fa-check-double text-sky-400 mr-1"></i>
                            Confirmar Contraseña *
                        </label>
                        <div class="relative">
                            <input type="password" name="confirmar_password" id="passConfirm" required
                                   placeholder="Repite la contraseña"
                                   oninput="verificarCoincidencia()"
                                   class="w-full pl-4 pr-11 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-sky-300 focus:bg-white outline-none transition">
                            <button type="button" onclick="toggleVer('passConfirm','eyeConfirm')"
                                    class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-300 hover:text-gray-500">
                                <i class="fas fa-eye text-sm" id="eyeConfirm"></i>
                            </button>
                        </div>
                        <p id="matchText" class="text-xs mt-1"></p>
                    </div>

                    <button type="submit"
                            class="w-full bg-sky-400 hover:bg-sky-500 text-white font-extrabold py-3.5 rounded-2xl transition text-sm shadow-md shadow-sky-200">
                        <i class="fas fa-save mr-2"></i> Guardar Nueva Contraseña
                    </button>
                </form>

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
            confirmButtonColor: '#38bdf8',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>

    <script>
    function toggleVer(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon  = document.getElementById(iconId);
        input.type  = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    }

    function medirFuerza(val) {
        const bar  = document.getElementById('strengthBar');
        const text = document.getElementById('strengthText');
        let score  = 0;
        if (val.length >= 6)  score++;
        if (val.length >= 10) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        const niveles = [
            { w:'0%',   color:'bg-gray-300',   label:'' },
            { w:'25%',  color:'bg-red-400',     label:'Muy débil' },
            { w:'50%',  color:'bg-amber-400',   label:'Débil' },
            { w:'75%',  color:'bg-yellow-400',  label:'Aceptable' },
            { w:'90%',  color:'bg-emerald-400', label:'Fuerte' },
            { w:'100%', color:'bg-emerald-500', label:'Muy fuerte 💪' },
        ];
        const n = niveles[Math.min(score, 5)];
        bar.style.width = n.w;
        bar.className   = 'strength-bar h-full rounded-full ' + n.color;
        text.textContent = n.label;
        text.className   = 'text-xs mt-1 ' + (score >= 3 ? 'text-emerald-600' : 'text-amber-600');
    }

    function verificarCoincidencia() {
        const p1   = document.getElementById('passNueva').value;
        const p2   = document.getElementById('passConfirm').value;
        const text = document.getElementById('matchText');
        if (!p2) { text.textContent = ''; return; }
        if (p1 === p2) {
            text.textContent = '✓ Las contraseñas coinciden';
            text.className   = 'text-xs mt-1 text-emerald-600 font-semibold';
        } else {
            text.textContent = '✗ Las contraseñas no coinciden';
            text.className   = 'text-xs mt-1 text-red-500 font-semibold';
        }
    }

    function validarForm() {
        const p1 = document.getElementById('passNueva').value;
        const p2 = document.getElementById('passConfirm').value;
        if (p1.length < 6) {
            Swal.fire({ icon:'warning', title:'Contraseña muy corta', text:'Mínimo 6 caracteres.', confirmButtonColor:'#38bdf8', customClass:{popup:'rounded-3xl'} });
            return false;
        }
        if (p1 !== p2) {
            Swal.fire({ icon:'error', title:'No coinciden', text:'Las contraseñas deben ser iguales.', confirmButtonColor:'#38bdf8', customClass:{popup:'rounded-3xl'} });
            return false;
        }
        return true;
    }
    </script>
</body>
</html>
