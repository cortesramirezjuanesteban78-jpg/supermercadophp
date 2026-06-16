<?php
class Inventario {
    private $conn;
    private $tabla = "movimientos_inventario";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function obtenerMovimientos($limite = 100) {
        $stmt = $this->conn->prepare(
            "SELECT m.*, p.nombre AS producto_nombre, p.codigo AS producto_codigo,
                    p.stock_actual AS stock_despues,
                    u.nombres AS usuario_nombres, u.apellidos AS usuario_apellidos
             FROM {$this->tabla} m
             LEFT JOIN productos p ON m.id_producto = p.id_producto
             LEFT JOIN usuarios  u ON m.id_usuario  = u.id_usuario
             ORDER BY m.fecha_movimiento DESC
             LIMIT :limite"
        );
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarMovimiento($datos) {
        try {
            $this->conn->beginTransaction();

            // 1. Obtener stock actual del producto
            $stmtStock = $this->conn->prepare(
                "SELECT stock_actual, nombre FROM productos WHERE id_producto = :id FOR UPDATE"
            );
            $stmtStock->bindParam(':id', $datos['id_producto']);
            $stmtStock->execute();
            $producto = $stmtStock->fetch(PDO::FETCH_ASSOC);

            if (!$producto) {
                $this->conn->rollBack();
                return "Error: Producto no encontrado.";
            }

            $stockActual = (int)$producto['stock_actual'];
            $cantidad    = (int)$datos['cantidad'];
            $tipo        = $datos['tipo_movimiento'];

            // 2. Validar que no quede stock negativo en salidas
            if ($tipo === 'salida' && $stockActual < $cantidad) {
                $this->conn->rollBack();
                return "Stock insuficiente. Stock actual: {$stockActual} uds. No se puede retirar {$cantidad} uds.";
            }

            // 3. Calcular nuevo stock
            if ($tipo === 'entrada') {
                $nuevoStock = $stockActual + $cantidad;
                $operador   = '+';
            } elseif ($tipo === 'salida') {
                $nuevoStock = $stockActual - $cantidad;
                $operador   = '-';
            } else {
                // ajuste: reemplaza el stock directamente
                $nuevoStock = $cantidad;
                $operador   = null;
            }

            // 4. Insertar movimiento con stock antes y después
            $stmt = $this->conn->prepare(
                "INSERT INTO {$this->tabla}
                    (id_producto, id_usuario, tipo_movimiento, cantidad, fecha_movimiento, observacion)
                 VALUES
                    (:id_producto, :id_usuario, :tipo_movimiento, :cantidad, NOW(), :observacion)"
            );
            $stmt->bindParam(':id_producto',     $datos['id_producto']);
            $stmt->bindParam(':id_usuario',      $datos['id_usuario']);
            $stmt->bindParam(':tipo_movimiento', $tipo);
            $stmt->bindParam(':cantidad',        $cantidad);
            $stmt->bindParam(':observacion',     $datos['observacion']);
            $stmt->execute();

            // 5. Actualizar stock del producto
            if ($operador) {
                $stmtUpdate = $this->conn->prepare(
                    "UPDATE productos SET stock_actual = stock_actual {$operador} :cantidad WHERE id_producto = :id"
                );
            } else {
                // ajuste: poner el valor exacto
                $stmtUpdate = $this->conn->prepare(
                    "UPDATE productos SET stock_actual = :cantidad WHERE id_producto = :id"
                );
            }
            $stmtUpdate->bindParam(':cantidad', $cantidad);
            $stmtUpdate->bindParam(':id',       $datos['id_producto']);
            $stmtUpdate->execute();

            $this->conn->commit();
            return ['ok' => true, 'stock_anterior' => $stockActual, 'stock_nuevo' => $nuevoStock, 'nombre' => $producto['nombre']];

        } catch (PDOException $e) {
            $this->conn->rollBack();
            return "Error: " . $e->getMessage();
        }
    }

    public function resumenStock() {
        $stmt = $this->conn->prepare(
            "SELECT
                COUNT(*) AS total_productos,
                COALESCE(SUM(stock_actual), 0) AS total_unidades,
                SUM(CASE WHEN stock_actual <= stock_minimo THEN 1 ELSE 0 END) AS stock_bajo,
                COALESCE(SUM(precio * stock_actual), 0) AS valor_inventario
             FROM productos WHERE estado = 1"
        );
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerStockProducto($id_producto) {
        $stmt = $this->conn->prepare(
            "SELECT id_producto, nombre, codigo, stock_actual, stock_minimo, precio, estado
             FROM productos WHERE id_producto = :id LIMIT 1"
        );
        $stmt->bindParam(':id', $id_producto);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerProductosConStock() {
        $stmt = $this->conn->prepare(
            "SELECT p.id_producto, p.nombre, p.codigo, p.stock_actual, p.stock_minimo,
                    p.precio, p.estado, c.nombre AS categoria_nombre,
                    CASE
                        WHEN p.stock_actual = 0              THEN 'agotado'
                        WHEN p.stock_actual <= p.stock_minimo THEN 'bajo'
                        ELSE 'ok'
                    END AS estado_stock
             FROM productos p
             LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
             WHERE p.estado = 1
             ORDER BY estado_stock ASC, p.nombre ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
