<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Inventario.php';

// Acepta admin y empleado
if (!isset($_SESSION['usuario']) ||
    !in_array($_SESSION['usuario']['rol'], ['administrador', 'empleado'])) {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class AdminInventarioController {
    private $inventarioModel;
    private $esAdmin;

    public function __construct() {
        $db = (new Database())->conectar();
        $this->inventarioModel = new Inventario($db);
        $this->esAdmin = $_SESSION['usuario']['rol'] === 'administrador';
    }

    public function registrarMovimiento() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir(); exit;
        }

        $id_producto     = $_POST['id_producto']     ?? null;
        $tipo_movimiento = trim($_POST['tipo_movimiento'] ?? '');
        $cantidad        = (int)($_POST['cantidad']   ?? 0);
        $observacion     = trim($_POST['observacion'] ?? '');

        if (!$id_producto || empty($tipo_movimiento) || $cantidad <= 0) {
            $this->alert('warning', 'Datos inválidos', 'Seleccione producto, tipo y una cantidad mayor a 0.');
            $this->redirigir(); exit;
        }

        if (!in_array($tipo_movimiento, ['entrada', 'salida', 'ajuste'])) {
            $this->alert('error', 'Tipo inválido', 'El tipo de movimiento no es válido.');
            $this->redirigir(); exit;
        }

        $datos = [
            'id_producto'     => $id_producto,
            'id_usuario'      => $_SESSION['usuario']['id_usuario'],
            'tipo_movimiento' => $tipo_movimiento,
            'cantidad'        => $cantidad,
            'observacion'     => $observacion,
        ];

        $resultado = $this->inventarioModel->registrarMovimiento($datos);

        if (is_array($resultado) && $resultado['ok']) {
            $icono  = $tipo_movimiento === 'entrada' ? '📦' : ($tipo_movimiento === 'salida' ? '📤' : '🔧');
            $signo  = $tipo_movimiento === 'salida'  ? '−' : '+';
            $this->alert(
                'success',
                "{$icono} Movimiento registrado",
                "{$resultado['nombre']}: stock {$resultado['stock_anterior']} → {$resultado['stock_nuevo']} uds."
            );
        } else {
            $this->alert('error', 'No se pudo registrar', is_string($resultado) ? $resultado : 'Error desconocido.');
        }

        $this->redirigir(); exit;
    }

    // Endpoint AJAX: devuelve stock actual de un producto en JSON
    public function stockProducto() {
        header('Content-Type: application/json');
        $id = $_GET['id'] ?? null;
        if (!$id) { echo json_encode(['error' => 'ID requerido']); exit; }
        $p = $this->inventarioModel->obtenerStockProducto($id);
        echo json_encode($p ?: ['error' => 'No encontrado']);
        exit;
    }

    private function redirigir() {
        $destino = $this->esAdmin
            ? '../views/dashboard/admin_inventario.php'
            : '../views/dashboard/empleado_inventario.php';
        header("Location: {$destino}");
    }

    private function alert($icon, $title, $text) {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }
}

$ctrl   = new AdminInventarioController();
$accion = $_GET['accion'] ?? '';

match ($accion) {
    'registrar'     => $ctrl->registrarMovimiento(),
    'stock_producto'=> $ctrl->stockProducto(),
    default         => (function() use ($ctrl) {
        $ctrl->redirigir();
        exit;
    })(),
};
?>
