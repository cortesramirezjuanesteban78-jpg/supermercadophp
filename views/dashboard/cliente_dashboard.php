<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: ../../views/usuarios/login.php"); exit;
}
$usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperFresco | Mi Cuenta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 100%); }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-6px)} }
        .float { animation: float 3s ease-in-out infinite; }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <!-- Navbar -->
    <nav class="bg-white border-b border-emerald-100 shadow-sm sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-emerald-500 text-sm"></i>
                </div>
                <span class="font-extrabold text-xl text-gray-700">Super<span class="text-emerald-500">Fresco</span></span>
            </div>
            <div class="flex items-center gap-3">
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($usuario['nombres'].' '.$usuario['apellidos']) ?></p>
                    <p class="text-xs text-gray-400"><?= htmlspecialchars($usuario['email']) ?></p>
                </div>
                <a href="../../controllers/AuthController.php?accion=logout"
                   class="flex items-center gap-2 bg-rose-50 text-rose-400 hover:bg-rose-100 px-4 py-2 rounded-xl font-semibold text-sm transition border border-rose-100">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="hidden sm:inline">Salir</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Contenido -->
    <div class="flex-1 flex items-center justify-center px-4 py-16">
        <div class="w-full max-w-lg">

            <!-- Avatar -->
            <div class="text-center mb-8">
                <div class="w-20 h-20 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600 text-3xl font-extrabold mx-auto mb-4 shadow-sm float">
                    <?= strtoupper(mb_substr($usuario['nombres'],0,1)) ?>
                </div>
                <h1 class="text-2xl font-extrabold text-gray-700 mb-1">
                    ¡Hola, <?= htmlspecialchars($usuario['nombres']) ?>! 🌿
                </h1>
                <p class="text-gray-400 text-sm">Bienvenido a tu cuenta de SuperFresco</p>
            </div>

            <!-- Card -->
            <div class="bg-white rounded-3xl shadow-sm border border-emerald-100 overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-100 to-teal-100 px-6 py-5 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-white/70 flex items-center justify-center">
                            <i class="fas fa-user text-emerald-500"></i>
                        </div>
                        <div>
                            <p class="font-bold text-gray-700"><?= htmlspecialchars($usuario['nombres'].' '.$usuario['apellidos']) ?></p>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($usuario['email']) ?></p>
                        </div>
                    </div>
                    <span class="bg-emerald-200 text-emerald-700 text-xs font-bold px-3 py-1.5 rounded-full">
                        ● Cliente Activo
                    </span>
                </div>

                <div class="p-6">
                    <div class="grid grid-cols-3 gap-3 mb-6">
                        <?php
                        $stats = [
                            ['icon'=>'fa-shopping-bag', 'label'=>'Pedidos',   'val'=>'0', 'bg'=>'bg-sky-100',     'ic'=>'text-sky-500'],
                            ['icon'=>'fa-heart',         'label'=>'Favoritos', 'val'=>'0', 'bg'=>'bg-rose-100',    'ic'=>'text-rose-400'],
                            ['icon'=>'fa-star',          'label'=>'Puntos',    'val'=>'0', 'bg'=>'bg-amber-100',   'ic'=>'text-amber-500'],
                        ];
                        foreach ($stats as $s):
                        ?>
                        <div class="<?= $s['bg'] ?> rounded-2xl p-4 text-center">
                            <i class="fas <?= $s['icon'] ?> <?= $s['ic'] ?> text-xl mb-2 block"></i>
                            <p class="text-xl font-extrabold text-gray-700"><?= $s['val'] ?></p>
                            <p class="text-xs text-gray-500"><?= $s['label'] ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <a href="../../public/index.php"
                       class="flex items-center justify-center gap-3 w-full bg-emerald-400 hover:bg-emerald-500 text-white font-extrabold py-3.5 rounded-2xl transition shadow-md shadow-emerald-200 text-sm">
                        <i class="fas fa-store"></i>
                        Ir a la Tienda
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
