<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Producto.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class AdminProductoController {
    private $productoModel;

    // Configuración de imágenes
    const UPLOAD_DIR    = __DIR__ . '/../uploads/productos/';
    const UPLOAD_URL    = '../../uploads/productos/';
    const MAX_SIZE      = 3 * 1024 * 1024;   // 3 MB
    const TIPOS_VALIDOS = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    const EXTS_VALIDAS  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public function __construct() {
        $db = (new Database())->conectar();
        $this->productoModel = new Producto($db);
    }

    // ── Crear producto ───────────────────────────────────────────────
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin_productos.php"); exit;
        }

        $datos = [
            'id_categoria' => $_POST['id_categoria'] ?? null,
            'id_proveedor' => $_POST['id_proveedor'] ?? null,
            'codigo'       => trim($_POST['codigo']       ?? ''),
            'nombre'       => trim($_POST['nombre']       ?? ''),
            'descripcion'  => trim($_POST['descripcion']  ?? ''),
            'precio'       => $_POST['precio']       ?? 0,
            'stock_actual' => $_POST['stock_actual'] ?? 0,
            'stock_minimo' => $_POST['stock_minimo'] ?? 0,
            'imagen'       => null,
        ];

        if (empty($datos['nombre']) || empty($datos['id_categoria']) || empty($datos['precio'])) {
            $this->alert('warning', 'Campos incompletos', 'Nombre, categoría y precio son obligatorios.');
            header("Location: ../views/dashboard/admin_productos.php"); exit;
        }

        // Procesar imagen si se subió
        if (!empty($_FILES['imagen']['name'])) {
            $resultImg = $this->procesarImagen($_FILES['imagen']);
            if ($resultImg['ok']) {
                $datos['imagen'] = $resultImg['ruta'];
            } else {
                $this->alert('error', 'Error en imagen', $resultImg['error']);
                header("Location: ../views/dashboard/admin_productos.php"); exit;
            }
        }

        $resultado = $this->productoModel->crear($datos);

        if (is_numeric($resultado)) {
            $this->alert('success', 'Éxito', 'Producto creado correctamente.');
        } else {
            // Si falló y se subió imagen, borrarla
            if ($datos['imagen']) {
                @unlink(self::UPLOAD_DIR . basename($datos['imagen']));
            }
            $this->alert('error', 'Error', $resultado);
        }

        header("Location: ../views/dashboard/admin_productos.php"); exit;
    }

    // ── Editar producto ──────────────────────────────────────────────
    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin_productos.php"); exit;
        }

        $id    = $_POST['id_producto'] ?? null;
        $datos = [
            'id_categoria' => $_POST['id_categoria'] ?? null,
            'id_proveedor' => $_POST['id_proveedor'] ?? null,
            'codigo'       => trim($_POST['codigo']       ?? ''),
            'nombre'       => trim($_POST['nombre']       ?? ''),
            'descripcion'  => trim($_POST['descripcion']  ?? ''),
            'precio'       => $_POST['precio']       ?? 0,
            'stock_actual' => $_POST['stock_actual'] ?? 0,
            'stock_minimo' => $_POST['stock_minimo'] ?? 0,
        ];

        if (!$id || empty($datos['nombre'])) {
            $this->alert('warning', 'Campos incompletos', 'El nombre del producto es obligatorio.');
            header("Location: ../views/dashboard/admin_productos.php"); exit;
        }

        // Procesar nueva imagen si se subió
        if (!empty($_FILES['imagen']['name'])) {
            $resultImg = $this->procesarImagen($_FILES['imagen']);
            if ($resultImg['ok']) {
                // Borrar imagen anterior si existe
                $imagenAnterior = trim($_POST['imagen_actual'] ?? '');
                if ($imagenAnterior) {
                    $rutaAnterior = self::UPLOAD_DIR . basename($imagenAnterior);
                    if (file_exists($rutaAnterior)) @unlink($rutaAnterior);
                }
                $datos['imagen'] = $resultImg['ruta'];
            } else {
                $this->alert('error', 'Error en imagen', $resultImg['error']);
                header("Location: ../views/dashboard/admin_productos.php"); exit;
            }
        }

        $resultado = $this->productoModel->actualizar($id, $datos);

        $resultado === true
            ? $this->alert('success', 'Éxito', 'Producto actualizado correctamente.')
            : $this->alert('error',   'Error', $resultado);

        header("Location: ../views/dashboard/admin_productos.php"); exit;
    }

    // ── Eliminar imagen de un producto ───────────────────────────────
    public function eliminarImagen() {
        $id           = $_GET['id']    ?? null;
        $imagenActual = $_GET['img']   ?? '';

        if ($id) {
            // Borrar archivo físico
            if ($imagenActual) {
                $ruta = self::UPLOAD_DIR . basename($imagenActual);
                if (file_exists($ruta)) @unlink($ruta);
            }
            $this->productoModel->eliminarImagen($id);
            $this->alert('success', 'Imagen eliminada', 'La imagen del producto fue eliminada.');
        }

        header("Location: ../views/dashboard/admin_productos.php"); exit;
    }

    // ── Toggle estado ────────────────────────────────────────────────
    public function toggleEstado() {
        $id     = $_GET['id']     ?? null;
        $estado = $_GET['estado'] ?? null;

        if ($id !== null && $estado !== null) {
            $nuevo     = $estado == 1 ? 0 : 1;
            $resultado = $this->productoModel->toggleEstado($id, $nuevo);
            $resultado === true
                ? $this->alert('success', 'Éxito', $nuevo ? 'Producto activado.' : 'Producto desactivado.')
                : $this->alert('error',   'Error', $resultado);
        }

        header("Location: ../views/dashboard/admin_productos.php"); exit;
    }

    // ── Eliminar producto ────────────────────────────────────────────
    public function eliminar() {
        $id = $_GET['id'] ?? null;

        if ($id) {
            // Borrar imagen física si existe
            $prod = $this->productoModel->obtenerPorId($id);
            if ($prod && $prod['imagen']) {
                $ruta = self::UPLOAD_DIR . basename($prod['imagen']);
                if (file_exists($ruta)) @unlink($ruta);
            }

            $resultado = $this->productoModel->eliminar($id);
            $resultado === true
                ? $this->alert('success', 'Éxito', 'Producto eliminado.')
                : $this->alert('error',   'Error', $resultado);
        }

        header("Location: ../views/dashboard/admin_productos.php"); exit;
    }

    // ── Helper: procesar y guardar imagen ────────────────────────────
    private function procesarImagen(array $file): array {
        // Validar errores de subida
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Error al subir el archivo (código ' . $file['error'] . ').'];
        }

        // Validar tamaño
        if ($file['size'] > self::MAX_SIZE) {
            return ['ok' => false, 'error' => 'La imagen no puede superar 3 MB.'];
        }

        // Validar tipo MIME real (no solo extensión)
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeReal, self::TIPOS_VALIDOS)) {
            return ['ok' => false, 'error' => 'Formato no permitido. Usa JPG, PNG, WEBP o GIF.'];
        }

        // Validar extensión
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::EXTS_VALIDAS)) {
            return ['ok' => false, 'error' => 'Extensión no permitida.'];
        }

        // Crear directorio si no existe
        if (!is_dir(self::UPLOAD_DIR)) {
            mkdir(self::UPLOAD_DIR, 0755, true);
        }

        // Nombre único para evitar colisiones
        $nombreArchivo = uniqid('prod_', true) . '.' . $ext;
        $rutaDestino   = self::UPLOAD_DIR . $nombreArchivo;

        if (!move_uploaded_file($file['tmp_name'], $rutaDestino)) {
            return ['ok' => false, 'error' => 'No se pudo guardar la imagen en el servidor.'];
        }

        return ['ok' => true, 'ruta' => 'uploads/productos/' . $nombreArchivo];
    }

    private function alert($icon, $title, $text) {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }
}

// ── Enrutador ────────────────────────────────────────────────────────
$ctrl   = new AdminProductoController();
$accion = $_GET['accion'] ?? '';

match ($accion) {
    'crear'          => $ctrl->crear(),
    'editar'         => $ctrl->editar(),
    'eliminarImagen' => $ctrl->eliminarImagen(),
    'toggleEstado'   => $ctrl->toggleEstado(),
    'eliminar'       => $ctrl->eliminar(),
    default          => header("Location: ../views/dashboard/admin_productos.php") && exit,
};
?>
