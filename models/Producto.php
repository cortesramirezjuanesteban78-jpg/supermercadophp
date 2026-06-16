<?php
class Producto {
    private $conn;
    private $tabla = "productos";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerTodos() {
        $stmt = $this->conn->prepare(
            "SELECT p.*, c.nombre AS categoria_nombre, pr.nombre AS proveedor_nombre
             FROM {$this->tabla} p
             LEFT JOIN categorias c  ON p.id_categoria = c.id_categoria
             LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
             ORDER BY p.nombre ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorId($id) {
        $stmt = $this->conn->prepare(
            "SELECT p.*, c.nombre AS categoria_nombre, pr.nombre AS proveedor_nombre
             FROM {$this->tabla} p
             LEFT JOIN categorias c  ON p.id_categoria = c.id_categoria
             LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
             WHERE p.id_producto = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crear($datos) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO {$this->tabla}
                    (id_categoria, id_proveedor, codigo, nombre, descripcion,
                     precio, stock_actual, stock_minimo, imagen, estado)
                 VALUES
                    (:id_categoria, :id_proveedor, :codigo, :nombre, :descripcion,
                     :precio, :stock_actual, :stock_minimo, :imagen, 1)"
            );
            $stmt->bindParam(':id_categoria', $datos['id_categoria']);
            $stmt->bindParam(':id_proveedor', $datos['id_proveedor']);
            $stmt->bindParam(':codigo',       $datos['codigo']);
            $stmt->bindParam(':nombre',       $datos['nombre']);
            $stmt->bindParam(':descripcion',  $datos['descripcion']);
            $stmt->bindParam(':precio',       $datos['precio']);
            $stmt->bindParam(':stock_actual', $datos['stock_actual']);
            $stmt->bindParam(':stock_minimo', $datos['stock_minimo']);
            $stmt->bindParam(':imagen',       $datos['imagen']);
            $stmt->execute();
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function actualizar($id, $datos) {
        try {
            // Construir SET dinámico: imagen solo se actualiza si viene en $datos
            $setImagen = array_key_exists('imagen', $datos) ? ', imagen = :imagen' : '';

            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET
                    id_categoria = :id_categoria,
                    id_proveedor = :id_proveedor,
                    codigo       = :codigo,
                    nombre       = :nombre,
                    descripcion  = :descripcion,
                    precio       = :precio,
                    stock_actual = :stock_actual,
                    stock_minimo = :stock_minimo
                    {$setImagen}
                 WHERE id_producto = :id"
            );
            $stmt->bindParam(':id_categoria', $datos['id_categoria']);
            $stmt->bindParam(':id_proveedor', $datos['id_proveedor']);
            $stmt->bindParam(':codigo',       $datos['codigo']);
            $stmt->bindParam(':nombre',       $datos['nombre']);
            $stmt->bindParam(':descripcion',  $datos['descripcion']);
            $stmt->bindParam(':precio',       $datos['precio']);
            $stmt->bindParam(':stock_actual', $datos['stock_actual']);
            $stmt->bindParam(':stock_minimo', $datos['stock_minimo']);
            $stmt->bindParam(':id',           $id);
            if ($setImagen) {
                $stmt->bindParam(':imagen', $datos['imagen']);
            }
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /** Actualiza solo la imagen de un producto */
    public function actualizarImagen($id, $rutaImagen) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET imagen = :imagen WHERE id_producto = :id"
            );
            $stmt->bindParam(':imagen', $rutaImagen);
            $stmt->bindParam(':id',     $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /** Elimina la imagen de un producto (pone NULL) */
    public function eliminarImagen($id) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET imagen = NULL WHERE id_producto = :id"
            );
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public function toggleEstado($id, $estado) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE {$this->tabla} SET estado = :estado WHERE id_producto = :id"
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
            $stmt = $this->conn->prepare("DELETE FROM {$this->tabla} WHERE id_producto = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return true;
        } catch (PDOException $e) {
            return "Error: No se puede eliminar, tiene ventas o movimientos asociados.";
        }
    }

    public function productosStockBajo() {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->tabla} WHERE stock_actual <= stock_minimo AND estado = 1"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
