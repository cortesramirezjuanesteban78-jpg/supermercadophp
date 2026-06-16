<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Categoria.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class AdminCategoriaController {
    private $categoriaModel;

    public function __construct() {
        $db = (new Database())->conectar();
        $this->categoriaModel = new Categoria($db);
    }

    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin_categorias.php"); exit;
        }

        $nombre      = trim($_POST['nombre']      ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if (empty($nombre)) {
            $this->alert('warning', 'Campo requerido', 'El nombre de la categoría es obligatorio.');
            header("Location: ../views/dashboard/admin_categorias.php"); exit;
        }

        $resultado = $this->categoriaModel->crear(compact('nombre', 'descripcion'));

        $resultado === true
            ? $this->alert('success', 'Éxito', 'Categoría creada correctamente.')
            : $this->alert('error',   'Error', $resultado);

        header("Location: ../views/dashboard/admin_categorias.php"); exit;
    }

    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin_categorias.php"); exit;
        }

        $id          = $_POST['id_categoria'] ?? null;
        $nombre      = trim($_POST['nombre']      ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if (!$id || empty($nombre)) {
            $this->alert('warning', 'Campo requerido', 'El nombre de la categoría es obligatorio.');
            header("Location: ../views/dashboard/admin_categorias.php"); exit;
        }

        $resultado = $this->categoriaModel->actualizar($id, compact('nombre', 'descripcion'));

        $resultado === true
            ? $this->alert('success', 'Éxito', 'Categoría actualizada correctamente.')
            : $this->alert('error',   'Error', $resultado);

        header("Location: ../views/dashboard/admin_categorias.php"); exit;
    }

    public function eliminar() {
        $id = $_GET['id'] ?? null;

        if ($id) {
            $resultado = $this->categoriaModel->eliminar($id);
            $resultado === true
                ? $this->alert('success', 'Éxito', 'Categoría eliminada.')
                : $this->alert('error',   'Error', $resultado);
        }

        header("Location: ../views/dashboard/admin_categorias.php"); exit;
    }

    private function alert($icon, $title, $text) {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }
}

$ctrl   = new AdminCategoriaController();
$accion = $_GET['accion'] ?? '';

match ($accion) {
    'crear'   => $ctrl->crear(),
    'editar'  => $ctrl->editar(),
    'eliminar'=> $ctrl->eliminar(),
    default   => header("Location: ../views/dashboard/admin_categorias.php") && exit,
};
?>
