<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Categoria.php';

$db         = (new Database())->conectar();
$productos  = (new Producto($db))->obtenerTodos();
$categorias = (new Categoria($db))->obtenerTodas();

// Solo productos activos con stock
$productosActivos = array_filter($productos, fn($p) => $p['estado'] && $p['stock_actual'] > 0);

// Usuario en sesión (si está logueado)
$usuario = $_SESSION['usuario'] ?? null;

// URL base para imágenes subidas
$baseUrl = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperFresco — Calidad y Ahorro</title>
    <link rel="shortcut icon" type="image/png" href="../img/ico.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .slide { display: none; }
        .slide.active { display: block; animation: fadeIn 0.8s; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* Barra de scroll verde */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f0fdf4; }
        ::-webkit-scrollbar-thumb { background: #6ee7b7; border-radius: 10px; }
    </style>
</head>
<body class="bg-gray-50 font-sans text-gray-800">

    <!-- ── NAVBAR ──────────────────────────────────────────────────── -->
    <nav class="bg-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">

                <!-- Logo -->
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-green-100 flex items-center justify-center">
                        <i class="fas fa-leaf text-green-600 text-lg"></i>
                    </div>
                    <span class="font-bold text-2xl tracking-tight text-gray-900">
                        Super<span class="text-green-600">Fresco</span>
                    </span>
                </div>

                <!-- Links de navegación -->
                <div class="hidden md:flex space-x-8 font-medium items-center">
                    <a href="#inicio"    class="hover:text-green-600 transition">Inicio</a>
                    <a href="#productos" class="hover:text-green-600 transition">Productos</a>
                    <a href="#categorias" class="hover:text-green-600 transition">Categorías</a>

                    <?php if ($usuario): ?>
                        <!-- Cliente logueado -->
                        <div class="flex items-center gap-3">
                            <div class="flex items-center gap-2 bg-green-50 border border-green-200 px-4 py-2 rounded-full">
                                <div class="w-7 h-7 rounded-full bg-green-200 flex items-center justify-center font-bold text-green-700 text-xs">
                                    <?= strtoupper(mb_substr($usuario['nombres'], 0, 1)) ?>
                                </div>
                                <span class="text-sm font-semibold text-green-700">
                                    <?= htmlspecialchars($usuario['nombres']) ?>
                                </span>
                            </div>
                            <a href="../controllers/AuthController.php?accion=logout"
                               class="flex items-center gap-2 bg-rose-50 text-rose-500 hover:bg-rose-100 px-4 py-2 rounded-full font-semibold text-sm transition border border-rose-100">
                                <i class="fas fa-sign-out-alt text-xs"></i> Salir
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Visitante -->
                        <a href="../views/usuarios/login.php"
                           class="bg-green-600 text-white px-5 py-2.5 rounded-full hover:bg-green-700 transition shadow-sm font-semibold flex items-center gap-2">
                            <i class="fas fa-user text-sm"></i> Iniciar Sesión
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Menú móvil -->
                <button onclick="document.getElementById('mobileNav').classList.toggle('hidden')"
                        class="md:hidden text-gray-500 text-xl p-1">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Menú móvil desplegable -->
        <div id="mobileNav" class="hidden md:hidden bg-white border-t border-gray-100 px-4 py-3 space-y-2">
            <a href="#inicio"     class="block py-2 text-gray-600 hover:text-green-600 font-medium">Inicio</a>
            <a href="#productos"  class="block py-2 text-gray-600 hover:text-green-600 font-medium">Productos</a>
            <a href="#categorias" class="block py-2 text-gray-600 hover:text-green-600 font-medium">Categorías</a>
            <?php if ($usuario): ?>
                <div class="py-2 text-sm font-semibold text-green-700">
                    <i class="fas fa-user-circle mr-1"></i>
                    <?= htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos']) ?>
                </div>
                <a href="../controllers/AuthController.php?accion=logout"
                   class="block py-2 text-rose-500 font-medium">
                    <i class="fas fa-sign-out-alt mr-1"></i> Cerrar Sesión
                </a>
            <?php else: ?>
                <a href="../views/usuarios/login.php"
                   class="block py-2 text-green-600 font-semibold">
                    <i class="fas fa-user mr-1"></i> Iniciar Sesión
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- ── HERO / SLIDER ───────────────────────────────────────────── -->
    <section id="inicio" class="relative h-[500px] overflow-hidden text-white">
        <div class="slide active relative h-full">
            <img src="https://picsum.photos/id/1060/1600/500"
                 class="absolute inset-0 w-full h-full object-cover brightness-50" alt="Supermercado">
            <div class="relative z-10 flex flex-col items-center justify-center h-full text-center px-4">
                <span class="bg-green-600 text-white px-3 py-1 rounded-full text-sm font-bold mb-4 uppercase tracking-wider">
                    <?= count($productosActivos) ?> productos disponibles
                </span>
                <h1 class="text-4xl md:text-6xl font-extrabold mb-4 drop-shadow-lg">Frescura en cada pasillo</h1>
                <p class="text-xl max-w-2xl text-gray-200">Los mejores productos para tu hogar, seleccionados cuidadosamente para ofrecerte calidad y ahorro todos los días.</p>
                <div class="mt-8 flex gap-4">
                    <a href="#productos"  class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-full font-bold transition">Ver Productos</a>
                    <a href="#categorias" class="bg-white hover:bg-gray-100 text-green-700 px-8 py-3 rounded-full font-bold transition">Ver Categorías</a>
                </div>
            </div>
        </div>
        <div class="slide relative h-full">
            <img src="https://picsum.photos/id/292/1600/500"
                 class="absolute inset-0 w-full h-full object-cover brightness-50" alt="Frutas y verduras frescas">
            <div class="relative z-10 flex flex-col items-center justify-center h-full text-center px-4">
                <h1 class="text-4xl md:text-6xl font-extrabold mb-4 drop-shadow-lg">Productos Frescos</h1>
                <p class="text-xl max-w-2xl text-gray-200">Frutas, verduras, lácteos y mucho más. Todo lo que necesitas en un solo lugar.</p>
            </div>
        </div>
        <button onclick="changeSlide(-1)"
                class="absolute left-4 top-1/2 -translate-y-1/2 z-20 bg-white/20 hover:bg-white/40 backdrop-blur-sm p-4 rounded-full transition text-white">
            <i class="fas fa-chevron-left text-xl"></i>
        </button>
        <button onclick="changeSlide(1)"
                class="absolute right-4 top-1/2 -translate-y-1/2 z-20 bg-white/20 hover:bg-white/40 backdrop-blur-sm p-4 rounded-full transition text-white">
            <i class="fas fa-chevron-right text-xl"></i>
        </button>
    </section>

    <!-- ── CARACTERÍSTICAS ─────────────────────────────────────────── -->
    <section class="py-12 bg-white -mt-8 relative z-20 max-w-6xl mx-auto rounded-xl shadow-xl px-4 sm:px-6 mb-12">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center divide-x divide-gray-100">
            <div class="p-4">
                <i class="fas fa-truck text-3xl text-green-500 mb-3"></i>
                <h3 class="font-bold text-gray-800">Envío Gratis</h3>
                <p class="text-sm text-gray-500">En pedidos sobre $50</p>
            </div>
            <div class="p-4">
                <i class="fas fa-leaf text-3xl text-green-500 mb-3"></i>
                <h3 class="font-bold text-gray-800">100% Fresco</h3>
                <p class="text-sm text-gray-500">Garantía de calidad</p>
            </div>
            <div class="p-4">
                <i class="fas fa-tags text-3xl text-green-500 mb-3"></i>
                <h3 class="font-bold text-gray-800">Mejores Precios</h3>
                <p class="text-sm text-gray-500">Ofertas garantizadas</p>
            </div>
            <div class="p-4">
                <i class="fas fa-headset text-3xl text-green-500 mb-3"></i>
                <h3 class="font-bold text-gray-800">Soporte 24/7</h3>
                <p class="text-sm text-gray-500">Estamos para ayudarte</p>
            </div>
        </div>
    </section>

    <!-- ── CATEGORÍAS (desde BD) ───────────────────────────────────── -->
    <section id="categorias" class="py-16 max-w-7xl mx-auto px-4">
        <div class="flex justify-between items-end mb-10">
            <div>
                <h2 class="text-3xl font-bold text-gray-900">Explora por Categorías</h2>
                <div class="w-24 h-1 bg-green-500 mt-3 rounded-full"></div>
            </div>
            <span class="text-sm text-gray-400"><?= count($categorias) ?> categorías</span>
        </div>

        <?php if (empty($categorias)): ?>
        <p class="text-gray-400 text-center py-10">No hay categorías registradas aún.</p>
        <?php else: ?>
        <?php
        // Imágenes de fondo por categoría (rotativas)
        $imgsCat = [
            'https://picsum.photos/id/1080/800/600',
            'https://picsum.photos/id/292/800/600',
            'https://picsum.photos/id/425/800/600',
            'https://picsum.photos/id/493/800/600',
            'https://picsum.photos/id/429/800/600',
            'https://picsum.photos/id/312/800/600',
        ];
        ?>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <?php foreach ($categorias as $i => $cat): ?>
            <div class="group cursor-default">
                <div class="relative overflow-hidden rounded-2xl shadow-sm h-48 mb-2">
                    <img src="<?= $imgsCat[$i % count($imgsCat)] ?>"
                         alt="<?= htmlspecialchars($cat['nombre']) ?>"
                         class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></div>
                    <h3 class="absolute bottom-3 left-4 text-white text-base font-bold">
                        <?= htmlspecialchars($cat['nombre']) ?>
                    </h3>
                </div>
                <?php if ($cat['descripcion']): ?>
                <p class="text-xs text-gray-400 px-1"><?= htmlspecialchars($cat['descripcion']) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- ── PRODUCTOS (desde BD) ────────────────────────────────────── -->
    <section id="productos" class="py-16 bg-gray-100">
        <div class="max-w-7xl mx-auto px-4">

            <div class="text-center mb-10">
                <h2 class="text-3xl font-bold text-gray-900">Nuestros Productos</h2>
                <div class="w-24 h-1 bg-green-500 mx-auto mt-3 rounded-full"></div>
                <p class="text-gray-500 mt-3">
                    <?= count($productosActivos) ?> productos disponibles — solo visualización
                </p>
            </div>

            <!-- Buscador y filtro por categoría -->
            <div class="flex flex-col sm:flex-row gap-3 mb-8 max-w-2xl mx-auto">
                <div class="relative flex-1">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" id="buscarProducto"
                           placeholder="Buscar producto..."
                           oninput="filtrarProductos()"
                           class="w-full pl-9 pr-4 py-2.5 border border-gray-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-green-300 bg-white">
                </div>
                <select id="filtroCat" onchange="filtrarProductos()"
                        class="border border-gray-200 rounded-2xl px-4 py-2.5 text-sm bg-white text-gray-600 focus:outline-none focus:ring-2 focus:ring-green-300">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                    <option value="<?= strtolower(htmlspecialchars($cat['nombre'])) ?>">
                        <?= htmlspecialchars($cat['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (empty($productosActivos)): ?>
            <div class="text-center py-16">
                <i class="fas fa-box-open text-5xl text-gray-300 mb-4 block"></i>
                <p class="text-gray-400 font-medium">No hay productos disponibles en este momento.</p>
            </div>
            <?php else: ?>

            <div id="gridProductos" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($productosActivos as $p):
                    // Resolver imagen
                    $imgRuta = $p['imagen'] ?? '';
                    $imgFull = __DIR__ . '/../' . ltrim($imgRuta, '/');
                    $tieneImg = !empty($imgRuta) && file_exists($imgFull);
                    $imgUrl   = $tieneImg ? $baseUrl . '/' . ltrim($imgRuta, '/') : '';
                ?>
                <div class="producto-item bg-white rounded-2xl shadow-sm hover:shadow-md transition-shadow overflow-hidden"
                     data-nombre="<?= strtolower(htmlspecialchars($p['nombre'])) ?>"
                     data-categoria="<?= strtolower(htmlspecialchars($p['categoria_nombre'] ?? '')) ?>">

                    <!-- Imagen -->
                    <div class="relative h-48 bg-gray-100 overflow-hidden">
                        <?php if ($tieneImg): ?>
                            <img src="<?= htmlspecialchars($imgUrl) ?>?v=<?= filemtime($imgFull) ?>"
                                 alt="<?= htmlspecialchars($p['nombre']) ?>"
                                 class="w-full h-full object-cover hover:scale-105 transition duration-300"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden')">
                            <div class="hidden w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-green-50 to-gray-100 absolute inset-0">
                                <i class="fas fa-image text-3xl text-green-200 mb-1"></i>
                                <span class="text-xs text-gray-400">Sin imagen</span>
                            </div>
                        <?php else: ?>
                            <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-green-50 to-gray-100">
                                <i class="fas fa-image text-3xl text-green-200 mb-1"></i>
                                <span class="text-xs text-gray-400">Sin imagen</span>
                            </div>
                        <?php endif; ?>

                        <!-- Badge categoría -->
                        <?php if ($p['categoria_nombre']): ?>
                        <span class="absolute top-2 left-2 bg-white/90 text-green-700 text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">
                            <?= htmlspecialchars($p['categoria_nombre']) ?>
                        </span>
                        <?php endif; ?>
                    </div>

                    <!-- Info -->
                    <div class="p-4">
                        <h3 class="font-bold text-gray-800 text-sm leading-tight mb-1">
                            <?= htmlspecialchars($p['nombre']) ?>
                        </h3>

                        <?php if ($p['descripcion']): ?>
                        <p class="text-xs text-gray-400 mb-3 line-clamp-2">
                            <?= htmlspecialchars(mb_substr($p['descripcion'], 0, 70)) ?><?= mb_strlen($p['descripcion']) > 70 ? '…' : '' ?>
                        </p>
                        <?php endif; ?>

                        <div class="flex items-center justify-between mt-2">
                            <span class="text-lg font-extrabold text-green-600">
                                $<?= number_format($p['precio'], 0, ',', '.') ?>
                            </span>
                            <span class="text-xs text-gray-400 bg-gray-100 px-2 py-1 rounded-full">
                                <i class="fas fa-cubes mr-1"></i><?= $p['stock_actual'] ?> uds.
                            </span>
                        </div>

                        <?php if ($p['codigo']): ?>
                        <p class="text-xs text-gray-300 font-mono mt-1"><?= htmlspecialchars($p['codigo']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Sin resultados del filtro -->
            <div id="sinResultados" class="hidden text-center py-14">
                <i class="fas fa-search text-4xl text-gray-300 mb-3 block"></i>
                <p class="text-gray-400 font-medium">No se encontraron productos.</p>
            </div>

            <?php endif; ?>
        </div>
    </section>

    <!-- ── FOOTER ──────────────────────────────────────────────────── -->
    <footer class="bg-gray-900 text-gray-300 py-12">
        <div class="max-w-7xl mx-auto px-4 grid md:grid-cols-4 gap-8">
            <div class="md:col-span-1">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-9 h-9 rounded-xl bg-green-800 flex items-center justify-center">
                        <i class="fas fa-leaf text-green-400 text-lg"></i>
                    </div>
                    <span class="font-bold text-2xl tracking-tight text-white">
                        Super<span class="text-green-500">Fresco</span>
                    </span>
                </div>
                <p class="text-sm text-gray-400 mb-6">Tu supermercado de confianza. Calidad, frescura y los mejores precios.</p>
                <div class="flex space-x-3">
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 flex items-center justify-center hover:bg-green-600 transition"><i class="fab fa-facebook-f text-sm"></i></a>
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 flex items-center justify-center hover:bg-green-600 transition"><i class="fab fa-instagram text-sm"></i></a>
                    <a href="#" class="w-9 h-9 rounded-full bg-gray-800 flex items-center justify-center hover:bg-green-600 transition"><i class="fab fa-twitter text-sm"></i></a>
                </div>
            </div>
            <div>
                <h4 class="text-white font-bold mb-4">Navegación</h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="#inicio"     class="hover:text-green-400 transition">Inicio</a></li>
                    <li><a href="#productos"  class="hover:text-green-400 transition">Productos</a></li>
                    <li><a href="#categorias" class="hover:text-green-400 transition">Categorías</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-4">Ayuda</h4>
                <ul class="space-y-2 text-sm text-gray-400">
                    <li><a href="#" class="hover:text-green-400 transition">Preguntas Frecuentes</a></li>
                    <li><a href="#" class="hover:text-green-400 transition">Términos y Condiciones</a></li>
                    <li><a href="#" class="hover:text-green-400 transition">Política de Privacidad</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-bold mb-4">Contacto</h4>
                <p class="text-sm text-gray-400 mb-2"><i class="fas fa-map-marker-alt text-green-500 mr-2"></i> Av. Principal 123, Ciudad</p>
                <p class="text-sm text-gray-400 mb-2"><i class="fas fa-envelope text-green-500 mr-2"></i> info@superfresco.com</p>
                <p class="text-sm text-gray-400"><i class="fas fa-phone text-green-500 mr-2"></i> +1 234 567 890</p>
                <?php if (!$usuario): ?>
                <a href="../views/usuarios/login.php"
                   class="mt-4 inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
                    <i class="fas fa-user text-xs"></i> Iniciar Sesión
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="border-t border-gray-800 mt-10 pt-8 text-center text-sm text-gray-500 max-w-7xl mx-auto px-4">
            <p>&copy; <?= date('Y') ?> SuperFresco. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script>
        // ── Slider ──────────────────────────────────────────────────
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');

        function changeSlide(direction) {
            slides[currentSlide].classList.remove('active');
            currentSlide = (currentSlide + direction + slides.length) % slides.length;
            slides[currentSlide].classList.add('active');
        }
        setInterval(() => changeSlide(1), 5000);

        // ── Filtro de productos ──────────────────────────────────────
        function filtrarProductos() {
            const q   = document.getElementById('buscarProducto').value.toLowerCase().trim();
            const cat = document.getElementById('filtroCat').value.toLowerCase();
            const items = document.querySelectorAll('.producto-item');
            let visibles = 0;

            items.forEach(el => {
                const matchQ   = !q   || el.dataset.nombre.includes(q);
                const matchCat = !cat || el.dataset.categoria === cat;
                const visible  = matchQ && matchCat;
                el.style.display = visible ? '' : 'none';
                if (visible) visibles++;
            });

            document.getElementById('sinResultados')
                    .classList.toggle('hidden', visibles > 0);
        }
    </script>
</body>
</html>
