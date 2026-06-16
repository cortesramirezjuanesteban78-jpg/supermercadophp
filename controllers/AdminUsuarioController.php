<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

class AdminUsuarioController {
    private $usuarioModel;

    public function __construct() {
        $db = (new Database())->conectar();
        $this->usuarioModel = new Usuario($db);
    }

    // ── Crear usuario desde el panel admin ──────────────────────────────────
    public function crear() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin_usuarios.php"); exit;
        }

        $nombres   = trim($_POST['nombres']   ?? '');
        $apellidos = trim($_POST['apellidos'] ?? '');
        $email     = trim($_POST['email']     ?? '');
        $password  = trim($_POST['password']  ?? '');
        $rol       = trim($_POST['rol']       ?? 'cliente');
        $telefono  = trim($_POST['telefono']  ?? '');

        if (empty($nombres) || empty($apellidos) || empty($email) || empty($password)) {
            $this->alert('warning', 'Campos incompletos', 'Complete todos los campos obligatorios.');
            header("Location: ../views/dashboard/admin_usuarios.php"); exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->alert('error', 'Correo inválido', 'Ingrese un correo electrónico válido.');
            header("Location: ../views/dashboard/admin_usuarios.php"); exit;
        }

        if ($this->usuarioModel->existeCorreo($email)) {
            $this->alert('error', 'Correo existente', 'Este correo ya está registrado.');
            header("Location: ../views/dashboard/admin_usuarios.php"); exit;
        }

        $resultado = $this->usuarioModel->registrar([
            'nombres'       => $nombres,
            'apellidos'     => $apellidos,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'rol'           => $rol,
            'telefono'      => $telefono,
        ]);

        $resultado === true
            ? $this->alert('success', 'Éxito', 'Usuario creado correctamente.')
            : $this->alert('error',   'Error', $resultado);

        header("Location: ../views/dashboard/admin_usuarios.php"); exit;
    }

    // ── Editar usuario ───────────────────────────────────────────────────────
    public function editar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ../views/dashboard/admin_usuarios.php"); exit;
        }

        $id        = $_POST['id_usuario'] ?? null;
        $nombres   = trim($_POST['nombres']   ?? '');
        $apellidos = trim($_POST['apellidos'] ?? '');
        $rol       = trim($_POST['rol']       ?? 'cliente');
        $telefono  = trim($_POST['telefono']  ?? '');

        if (!$id || empty($nombres) || empty($apellidos)) {
            $this->alert('warning', 'Campos incompletos', 'Complete todos los campos.');
            header("Location: ../views/dashboard/admin_usuarios.php"); exit;
        }

        $datos = compact('nombres', 'apellidos', 'rol', 'telefono');

        if (!empty($_POST['password'])) {
            $datos['password_hash'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }

        $resultado = $this->usuarioModel->actualizar($id, $datos);

        $resultado === true
            ? $this->alert('success', 'Éxito', 'Usuario actualizado correctamente.')
            : $this->alert('error',   'Error', $resultado);

        header("Location: ../views/dashboard/admin_usuarios.php"); exit;
    }

    // ── Activar / Desactivar ─────────────────────────────────────────────────
    public function toggleEstado() {
        $id     = $_GET['id']     ?? null;
        $estado = $_GET['estado'] ?? null;

        if ($id !== null && $estado !== null) {
            $nuevo = $estado == 1 ? 0 : 1;
            $resultado = $this->usuarioModel->cambiarEstado($id, $nuevo);
            $resultado === true
                ? $this->alert('success', 'Éxito', $nuevo ? 'Usuario activado.' : 'Usuario desactivado.')
                : $this->alert('error',   'Error', $resultado);
        }

        header("Location: ../views/dashboard/admin_usuarios.php"); exit;
    }

    // ── Eliminar ─────────────────────────────────────────────────────────────
    public function eliminar() {
        $id = $_GET['id'] ?? null;

        if ($id) {
            $resultado = $this->usuarioModel->eliminar($id);
            $resultado === true
                ? $this->alert('success', 'Éxito', 'Usuario eliminado.')
                : $this->alert('error',   'Error', $resultado);
        }

        header("Location: ../views/dashboard/admin_usuarios.php"); exit;
    }

    private function alert($icon, $title, $text) {
        $_SESSION['alert'] = compact('icon', 'title', 'text');
    }
}

// ── Enrutador ────────────────────────────────────────────────────────────────
$ctrl   = new AdminUsuarioController();
$accion = $_GET['accion'] ?? '';

match ($accion) {
    'crear'        => $ctrl->crear(),
    'editar'       => $ctrl->editar(),
    'toggleEstado' => $ctrl->toggleEstado(),
    'eliminar'     => $ctrl->eliminar(),
    default        => header("Location: ../views/dashboard/admin_usuarios.php") && exit,
};
?>
