<?php
class Proveedor {
    private $conn;
    private $tabla = "proveedores";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerTodos() {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->tabla} ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerActivos() {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->tabla} WHERE estado = 1 ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->tabla} WHERE id_proveedor = :id LIMIT 1");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($datos) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$this->tabla} (nombre, documento, telefono, correo, direccion, estado)
                 VALUES (:nombre, :documento, :telefono, :correo, :direccion, 1)"
            );
            $stmt->bindParam(':nombre',    $datos['nombre']);
            $stmt->bindParam(':documento', $datos['documento']);
            $stmt->bindParam(':telefono',  $datos['telefono']);
            $stmt->bindParam(':correo',    $datos['correo']);
            $stmt->bindParam(':direccion', $datos['direccion']);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function actualizar($id, $datos) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET
                    nombre    = :nombre,
                    documento = :documento,
                    telefono  = :telefono,
                    correo    = :correo,
                    direccion = :direccion
                 WHERE id_proveedor = :id"
            );
            $stmt->bindParam(':nombre',    $datos['nombre']);
            $stmt->bindParam(':documento', $datos['documento']);
            $stmt->bindParam(':telefono',  $datos['telefono']);
            $stmt->bindParam(':correo',    $datos['correo']);
            $stmt->bindParam(':direccion', $datos['direccion']);
            $stmt->bindParam(':id',        $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function toggleEstado($id, $estado) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET estado = :estado WHERE id_proveedor = :id"
            );
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id',     $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function eliminar($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM {$this->tabla} WHERE id_proveedor = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: No se puede eliminar, tiene productos o compras asociadas.";
        }
    }
}
?>
