<?php
class Usuario {

    private $conn;
    private $tabla = "usuarios";

    // Nombres de columna — se detectan automáticamente al conectar
    private $col_email    = 'email';
    private $col_password = 'password_hash';
    private $col_nombres  = 'nombres';

    public function __construct($db) {
        $this->conn = $db;
        $this->detectarColumnas();
    }

    /**
     * Detecta qué columnas existen realmente en la tabla
     * para ser compatible con la estructura vieja y la nueva.
     */
    private function detectarColumnas() {
        try {
            $stmt = $this->conn->query("DESCRIBE `{$this->tabla}`");
            $cols = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

            // Columna de email
            if (in_array('email', $cols)) {
                $this->col_email = 'email';
            } elseif (in_array('correo', $cols)) {
                $this->col_email = 'correo';
            }

            // Columna de contraseña
            if (in_array('password_hash', $cols)) {
                $this->col_password = 'password_hash';
            } elseif (in_array('password', $cols)) {
                $this->col_password = 'password';
            }

            // Columna de nombre
            if (in_array('nombres', $cols)) {
                $this->col_nombres = 'nombres';
            } elseif (in_array('nombre', $cols)) {
                $this->col_nombres = 'nombre';
            }

        } catch (PDOException $e) {
            // Si falla la detección, usa los valores por defecto (nueva estructura)
        }
    }

    /**
     * Busca un usuario activo por su correo electrónico.
     */
    public function obtenerPorEmail($email) {
        $query = "SELECT * FROM `{$this->tabla}`
                  WHERE `{$this->col_email}` = :email AND estado = 1
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) return null;

        // Normalizar claves para que el resto del código siempre use 'email' y 'password_hash'
        if (!isset($usuario['email']) && isset($usuario['correo'])) {
            $usuario['email'] = $usuario['correo'];
        }
        if (!isset($usuario['password_hash']) && isset($usuario['password'])) {
            $usuario['password_hash'] = $usuario['password'];
        }
        if (!isset($usuario['nombres']) && isset($usuario['nombre'])) {
            $usuario['nombres']   = $usuario['nombre'];
            $usuario['apellidos'] = $usuario['apellidos'] ?? '';
        }

        return $usuario;
    }

    /**
     * Verifica si un correo ya está registrado.
     */
    public function existeCorreo($email) {
        $query = "SELECT id_usuario FROM `{$this->tabla}`
                  WHERE `{$this->col_email}` = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Registra un nuevo usuario.
     * Compatible con estructura vieja (correo/password) y nueva (email/password_hash).
     */
    public function registrar($datos) {
        try {
            // Construir INSERT dinámico según columnas disponibles
            $emailCol    = $this->col_email;
            $passwordCol = $this->col_password;

            // Columnas de nombre
            if ($this->col_nombres === 'nombres') {
                $nombreSQL    = "`nombres`, `apellidos`";
                $nombreParams = ":nombres, :apellidos";
            } else {
                // Estructura vieja: solo 'nombre'
                $nombreSQL    = "`nombre`";
                $nombreParams = ":nombres";
            }

            $query = "INSERT INTO `{$this->tabla}`
                        ({$nombreSQL}, `{$emailCol}`, `{$passwordCol}`, `telefono`, `estado`, `fecha_creacion`)
                      VALUES
                        ({$nombreParams}, :email, :password_hash, :telefono, 1, NOW())";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':nombres',       $datos['nombres']);
            $stmt->bindParam(':email',         $datos['email']);
            $stmt->bindParam(':password_hash', $datos['password_hash']);
            $stmt->bindParam(':telefono',      $datos['telefono']);

            if ($this->col_nombres === 'nombres') {
                $stmt->bindParam(':apellidos', $datos['apellidos']);
            }

            // Agregar rol si la columna existe
            // (se maneja aparte para no romper estructura vieja)
            $stmt->execute();

            // Si existe columna 'rol', actualizarla
            $id = $this->conn->lastInsertId();
            try {
                $stmtRol = $this->conn->prepare(
                    "UPDATE `{$this->tabla}` SET `rol` = :rol WHERE id_usuario = :id"
                );
                $stmtRol->execute([':rol' => $datos['rol'] ?? 'cliente', ':id' => $id]);
            } catch (PDOException $e) {
                // La columna 'rol' no existe en la BD vieja, ignorar
            }

            return true;

        } catch (PDOException $e) {
            return "Error al registrar: " . $e->getMessage();
        }
    }

    /**
     * Obtiene todos los usuarios registrados (para el panel admin).
     */
    public function obtenerTodos() {
        $emailCol   = $this->col_email;
        $nombresCol = $this->col_nombres;

        if ($nombresCol === 'nombres') {
            $selectNombres = "`nombres`, `apellidos`";
        } else {
            $selectNombres = "`nombre` AS nombres, '' AS apellidos";
        }

        $query = "SELECT id_usuario, {$selectNombres}, `{$emailCol}` AS email,
                         telefono,
                         COALESCE(`rol`, 'cliente') AS rol,
                         estado, fecha_creacion
                  FROM `{$this->tabla}`
                  ORDER BY fecha_creacion DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Actualiza datos de un usuario.
     */
    public function actualizar($id, $datos) {
        try {
            $sets   = [];
            $params = [':id' => $id];

            if ($this->col_nombres === 'nombres') {
                $sets[] = "`nombres` = :nombres";
                $sets[] = "`apellidos` = :apellidos";
                $params[':nombres']   = $datos['nombres'];
                $params[':apellidos'] = $datos['apellidos'];
            } else {
                $sets[] = "`nombre` = :nombres";
                $params[':nombres'] = $datos['nombres'];
            }

            $sets[] = "`telefono` = :telefono";
            $params[':telefono'] = $datos['telefono'];

            // Rol (puede no existir en BD vieja)
            try {
                $sets[] = "`rol` = :rol";
                $params[':rol'] = $datos['rol'] ?? 'cliente';
            } catch (PDOException $e) {}

            if (!empty($datos['password_hash'])) {
                $sets[] = "`{$this->col_password}` = :password_hash";
                $params[':password_hash'] = $datos['password_hash'];
            }

            $sql  = "UPDATE `{$this->tabla}` SET " . implode(', ', $sets) . " WHERE id_usuario = :id";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return true;

        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Cambia el estado activo/inactivo de un usuario.
     */
    public function cambiarEstado($id, $estado) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE `{$this->tabla}` SET estado = :estado WHERE id_usuario = :id"
            );
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id',     $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Elimina un usuario por ID.
     */
    public function eliminar($id) {
        try {
            $stmt = $this->conn->prepare(
                "DELETE FROM `{$this->tabla}` WHERE id_usuario = :id"
            );
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: No se puede eliminar este usuario.";
        }
    }
}
?>
