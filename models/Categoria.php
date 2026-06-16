<?php
class Categoria {
    private $conn;
    private $tabla = "categorias";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerTodas() {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->tabla} ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->tabla} WHERE id_categoria = :id LIMIT 1");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($datos) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$this->tabla} (nombre, descripcion) VALUES (:nombre, :descripcion)"
            );
            $stmt->bindParam(':nombre',      $datos['nombre']);
            $stmt->bindParam(':descripcion', $datos['descripcion']);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function actualizar($id, $datos) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET nombre = :nombre, descripcion = :descripcion WHERE id_categoria = :id"
            );
            $stmt->bindParam(':nombre',      $datos['nombre']);
            $stmt->bindParam(':descripcion', $datos['descripcion']);
            $stmt->bindParam(':id',          $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function eliminar($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM {$this->tabla} WHERE id_categoria = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: No se puede eliminar, tiene productos asociados.";
        }
    }
}
?>
