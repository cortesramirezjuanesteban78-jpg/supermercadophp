<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Proveedor.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class AdminProveedorController {
    private $proveedorModel;

    public function __construct() {
        $db = (new Database())->conectar();
        $this->proveedorModel = new Proveedor($db);
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir(); exit;
        }

        $datos = [
            'nombre'    => trim($_POST['nombre']    ?? ''),
            'documento' => trim($_POST['documento'] ?? ''),
            'telefono'  => trim($_POST['telefono']  ?? ''),
            'correo'    => trim($_POST['correo']    ?? ''),
            'direccion' => trim($_POST['direccion'] ?? ''),
        ];

        if (empty($datos['nombre'])) {
            $this->alert('warning', 'Campo requerido', 'El nombre del proveedor es obligatorio.');
            $this->redirigir(); exit;
        }

        $resultado = $this->proveedorModel->crear($datos);
        $resultado === true
            ? $this->alert('success', 'Éxito', 'Proveedor creado correctamente.')
            : $this->alert('error',   'Error', $resultado);

        $this->redirigir(); exit;
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirigir(); exit;
        }

        $id    = $_POST['id_proveedor'] ?? null;
        $datos = [
            'nombre'    => trim($_POST['nombre']    ?? ''),
            'documento' => trim($_POST['documento'] ?? ''),
            'telefono'  => trim($_POST['telefono']  ?? ''),
            'correo'    => trim($_POST['correo']    ?? ''),
            'direccion' => trim($_POST['direccion'] ?? ''),
        ];

        if (!$id || empty($datos['nombre'])) {
            $this->alert('warning', 'Campo requerido', 'El nombre del proveedor es obligatorio.');
            $this->redirigir(); exit;
        }

        $resultado = $this->proveedorModel->actualizar($id, $datos);
        $resultado === true
            ? $this->alert('success', 'Éxito', 'Proveedor actualizado correctamente.')
            : $this->alert('error',   'Error', $resultado);

        $this->redirigir(); exit;
    }

    public function toggleEstado() {
        $id     = $_GET['id']     ?? null;
        $estado = $_GET['estado'] ?? null;

        if ($id !== null && $estado !== null) {
            $nuevo     = $estado == 1 ? 0 : 1;
            $resultado = $this->proveedorModel->toggleEstado($id, $nuevo);
            $resultado === true
                ? $this->alert('success', 'Éxito', $nuevo ? 'Proveedor activado.' : 'Proveedor desactivado.')
                : $this->alert('error',   'Error', $resultado);
        }

        $this->redirigir(); exit;
    }

    public function eliminar() {
        $id = $_GET['id'] ?? null;

        if ($id) {
            $resultado = $this->proveedorModel->eliminar($id);
            $resultado === true
                ? $this->alert('success', 'Éxito', 'Proveedor eliminado.')
                : $this->alert('error',   'Error', $resultado);
        }

        $this->redirigir(); exit;
    }

    private function redirigir(): void {
        header("Location: ../views/dashboard/admin_proveedores.php");
        exit;
    }

    private function alert($icon, $title, $text) {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }
}

$ctrl   = new AdminProveedorController();
$accion = $_GET['accion'] ?? '';

match ($accion) {
    'crear'        => $ctrl->crear(),
    'editar'       => $ctrl->editar(),
    'toggleEstado' => $ctrl->toggleEstado(),
    'eliminar'     => $ctrl->eliminar(),
    default        => (function() { header("Location: ../views/dashboard/admin_proveedores.php"); exit; })(),
};
?>
