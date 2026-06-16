<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Producto.php';

if (!isset($_SESSION['usuario']) ||
    !in_array($_SESSION['usuario']['rol'], ['administrador', 'empleado'])) {
    header('Location: ../views/usuarios/login.php');
    exit;
}

class AdminVentaController {

    private Venta $ventaModel;
    private       $db;

    public function __construct() {
        $this->db         = (new Database())->conectar();
        $this->ventaModel = new Venta($this->db);
    }

    // ── Listar ventas ────────────────────────────────────────────────
    public function listar(): void {
        $ventas    = $this->ventaModel->obtenerTodas(100);
        $resumen   = $this->ventaModel->resumen();
        $productos = (new Producto($this->db))->obtenerTodos();

        $titulo = 'Ventas'; $pagina = 'ventas';
        include __DIR__ . '/../views/dashboard/admin_ventas.php';
    }

    // ── Registrar nueva venta (POST) ─────────────────────────────────
    public function registrar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir(); exit;
        }

        $metodo_pago = trim($_POST['metodo_pago'] ?? 'efectivo');
        $id_cliente  = (int)($_POST['id_cliente'] ?? 0) ?: null;
        $id_usuario  = (int)$_SESSION['usuario']['id_usuario'];

        $itemsJson    = $_POST['items'] ?? '[]';
        $items        = json_decode($itemsJson, true);

        if (!is_array($items) || empty($items)) {
            $this->alert('warning', 'Carrito vacío', 'Agrega al menos un producto a la venta.');
            $this->redirigir(); exit;
        }

        $itemsLimpios = [];
        foreach ($items as $item) {
            $id  = (int)($item['id_producto']      ?? 0);
            $qty = (int)($item['cantidad']          ?? 0);
            $prc = (float)($item['precio_unitario'] ?? 0);
            if ($id <= 0 || $qty <= 0 || $prc <= 0) continue;
            $itemsLimpios[] = ['id_producto' => $id, 'cantidad' => $qty, 'precio_unitario' => $prc];
        }

        if (empty($itemsLimpios)) {
            $this->alert('warning', 'Items inválidos', 'Verifica las cantidades y precios.');
            $this->redirigir(); exit;
        }

        $resultado = $this->ventaModel->registrar(
            ['id_usuario' => $id_usuario, 'id_cliente' => $id_cliente, 'metodo_pago' => $metodo_pago],
            $itemsLimpios
        );

        if ($resultado['ok']) {
            $total = number_format($resultado['total'], 0, ',', '.');
            $this->alert('success', "✅ Venta #{$resultado['id_venta']} registrada",
                         "Total: \${$total} — Stock actualizado e inventario registrado.");
        } else {
            $this->alert('error', '❌ No se pudo completar la venta', $resultado['error']);
        }

        $this->redirigir(); exit;
    }

    // ── Cancelar venta ───────────────────────────────────────────────
    public function cancelar(): void {
        $id_venta   = (int)($_GET['id'] ?? 0);
        $id_usuario = (int)$_SESSION['usuario']['id_usuario'];

        if ($id_venta <= 0) {
            $this->alert('error', 'ID inválido', 'No se encontró la venta.');
            $this->redirigir(); exit;
        }

        $resultado = $this->ventaModel->cancelar($id_venta, $id_usuario);

        $resultado['ok']
            ? $this->alert('success', 'Venta cancelada', "Venta #{$id_venta} cancelada. Stock devuelto al inventario.")
            : $this->alert('error',   'Error al cancelar', $resultado['error']);

        $this->redirigir(); exit;
    }

    // ── Detalle JSON para modal ──────────────────────────────────────
    public function detalle(): void {
        header('Content-Type: application/json');
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['error' => 'ID inválido']); exit; }
        echo json_encode([
            'venta'    => $this->ventaModel->obtenerPorId($id),
            'detalles' => $this->ventaModel->obtenerDetalle($id),
        ]);
        exit;
    }

    private function redirigir(): void {
        header('Location: ../views/dashboard/admin_ventas.php');
    }

    private function alert(string $icon, string $title, string $text): void {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }
}

// ── Enrutador ────────────────────────────────────────────────────────
$ctrl   = new AdminVentaController();
$accion = $_GET['accion'] ?? 'listar';

match ($accion) {
    'listar'    => $ctrl->listar(),
    'registrar' => $ctrl->registrar(),
    'cancelar'  => $ctrl->cancelar(),
    'detalle'   => $ctrl->detalle(),
    default     => $ctrl->listar(),
};
?>
