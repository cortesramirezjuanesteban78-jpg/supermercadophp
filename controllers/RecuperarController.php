<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

class RecuperarController {

    private $db;

    public function __construct() {
        $this->db = (new Database())->conectar();
    }

    // ── PASO 1: Mostrar formulario de solicitud ──────────────────────
    public function mostrarSolicitud() {
        include __DIR__ . '/../views/usuarios/recuperar_solicitud.php';
    }

    // ── PASO 2: Procesar solicitud y generar token ───────────────────
    public function procesarSolicitud() {
        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Correo inválido',
                'text'  => 'Ingresa un correo electrónico válido.',
            ];
            header('Location: ../views/usuarios/recuperar_solicitud.php');
            exit;
        }

        // Verificar que el correo exista
        $usuarioModel = new Usuario($this->db);
        if (!$usuarioModel->existeCorreo($email)) {
            // Por seguridad mostramos el mismo mensaje aunque no exista
            $_SESSION['alert'] = [
                'icon'  => 'success',
                'title' => 'Enlace generado',
                'text'  => 'Si el correo está registrado, encontrarás el enlace de recuperación a continuación.',
            ];
            header('Location: ../views/usuarios/recuperar_solicitud.php');
            exit;
        }

        // Invalidar tokens anteriores del mismo correo
        $stmt = $this->db->prepare(
            "UPDATE password_resets SET usado = 1 WHERE email = :email AND usado = 0"
        );
        $stmt->execute([':email' => $email]);

        // Generar token seguro
        $token    = bin2hex(random_bytes(32));          // 64 chars hex
        $expira   = date('Y-m-d H:i:s', time() + 3600); // 1 hora

        $stmt = $this->db->prepare(
            "INSERT INTO password_resets (email, token, expira_en) VALUES (:email, :token, :expira)"
        );
        $stmt->execute([':email' => $email, ':token' => $token, ':expira' => $expira]);

        // En entorno local mostramos el enlace directamente
        $enlace = 'http://' . $_SERVER['HTTP_HOST']
                . dirname($_SERVER['SCRIPT_NAME'], 2)
                . '/views/usuarios/recuperar_reset.php?token=' . $token;

        $_SESSION['reset_link']  = $enlace;
        $_SESSION['reset_email'] = $email;

        header('Location: ../views/usuarios/recuperar_solicitud.php?enviado=1');
        exit;
    }

    // ── PASO 3: Mostrar formulario de nueva contraseña ───────────────
    public function mostrarReset() {
        $token = trim($_GET['token'] ?? '');

        if (empty($token)) {
            header('Location: ../views/usuarios/recuperar_solicitud.php');
            exit;
        }

        // Validar token
        $stmt = $this->db->prepare(
            "SELECT * FROM password_resets
             WHERE token = :token AND usado = 0 AND expira_en > NOW()
             LIMIT 1"
        );
        $stmt->execute([':token' => $token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reset) {
            $_SESSION['alert'] = [
                'icon'  => 'error',
                'title' => 'Enlace inválido o expirado',
                'text'  => 'El enlace ya fue usado o expiró. Solicita uno nuevo.',
            ];
            header('Location: ../views/usuarios/recuperar_solicitud.php');
            exit;
        }

        $tokenValido = $token;
        $emailReset  = $reset['email'];
        include __DIR__ . '/../views/usuarios/recuperar_reset.php';
    }

    // ── PASO 4: Guardar nueva contraseña ─────────────────────────────
    public function procesarReset() {
        $token    = trim($_POST['token']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm  = trim($_POST['confirmar_password'] ?? '');

        if (empty($token) || empty($password)) {
            $_SESSION['alert'] = ['icon'=>'warning','title'=>'Campos incompletos','text'=>'Completa todos los campos.'];
            header("Location: ../views/usuarios/recuperar_reset.php?token={$token}");
            exit;
        }

        if (strlen($password) < 6) {
            $_SESSION['alert'] = ['icon'=>'warning','title'=>'Contraseña muy corta','text'=>'Mínimo 6 caracteres.'];
            header("Location: ../views/usuarios/recuperar_reset.php?token={$token}");
            exit;
        }

        if ($password !== $confirm) {
            $_SESSION['alert'] = ['icon'=>'error','title'=>'No coinciden','text'=>'Las contraseñas no son iguales.'];
            header("Location: ../views/usuarios/recuperar_reset.php?token={$token}");
            exit;
        }

        // Validar token
        $stmt = $this->db->prepare(
            "SELECT * FROM password_resets
             WHERE token = :token AND usado = 0 AND expira_en > NOW()
             LIMIT 1"
        );
        $stmt->execute([':token' => $token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reset) {
            $_SESSION['alert'] = ['icon'=>'error','title'=>'Enlace inválido','text'=>'Solicita un nuevo enlace.'];
            header('Location: ../views/usuarios/recuperar_solicitud.php');
            exit;
        }

        // Actualizar contraseña
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            "UPDATE usuarios SET password_hash = :hash WHERE email = :email"
        );
        $stmt->execute([':hash' => $hash, ':email' => $reset['email']]);

        // Marcar token como usado
        $stmt = $this->db->prepare(
            "UPDATE password_resets SET usado = 1 WHERE token = :token"
        );
        $stmt->execute([':token' => $token]);

        $_SESSION['alert'] = [
            'icon'  => 'success',
            'title' => '¡Contraseña actualizada!',
            'text'  => 'Ya puedes iniciar sesión con tu nueva contraseña.',
        ];
        header('Location: ../views/usuarios/login.php');
        exit;
    }
}

// ── Enrutador ────────────────────────────────────────────────────────
$ctrl   = new RecuperarController();
$accion = $_GET['accion'] ?? 'solicitud';

match ($accion) {
    'solicitud'       => $ctrl->mostrarSolicitud(),
    'enviar'          => $ctrl->procesarSolicitud(),
    'reset'           => $ctrl->mostrarReset(),
    'guardar'         => $ctrl->procesarReset(),
    default           => $ctrl->mostrarSolicitud(),
};
?>
