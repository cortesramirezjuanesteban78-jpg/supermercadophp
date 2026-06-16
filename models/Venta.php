<?php
class Venta {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Registra una venta completa con sus detalles.
     * Usa transacción: si algo falla, NADA se guarda ni se descuenta del inventario.
     *
     * @param array $cabecera  [id_usuario, id_cliente, metodo_pago]
     * @param array $items     [[id_producto, cantidad, precio_unitario], ...]
     * @return array ['ok'=>true, 'id_venta'=>X, 'total'=>Y]  |  ['ok'=>false, 'error'=>'...']
     */
    public function registrar(array $cabecera, array $items): array {
        if (empty($items)) {
            return ['ok' => false, 'error' => 'La venta debe tener al menos un producto.'];
        }

        try {
            $this->conn->beginTransaction();

            // ── 1. Validar stock de TODOS los productos antes de tocar nada ──
            $errores = [];
            foreach ($items as $item) {
                $stmt = $this->conn->prepare(
                    "SELECT nombre, stock_actual FROM productos
                     WHERE id_producto = :id AND estado = 1 FOR UPDATE"
                );
                $stmt->execute([':id' => $item['id_producto']]);
                $prod = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$prod) {
                    $errores[] = "Producto ID {$item['id_producto']} no encontrado o inactivo.";
                    continue;
                }
                if ((int)$prod['stock_actual'] < (int)$item['cantidad']) {
                    $errores[] = "«{$prod['nombre']}»: stock disponible {$prod['stock_actual']} uds., solicitado {$item['cantidad']} uds.";
                }
            }

            if (!empty($errores)) {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => implode("\n", $errores)];
            }

            // ── 2. Calcular total ─────────────────────────────────────────
            $total = 0;
            foreach ($items as $item) {
                $total += (float)$item['precio_unitario'] * (int)$item['cantidad'];
            }

            // ── 3. Insertar cabecera de venta ─────────────────────────────
            $stmt = $this->conn->prepare(
                "INSERT INTO ventas (id_usuario, id_cliente, fecha_venta, metodo_pago, estado, total)
                 VALUES (:id_usuario, :id_cliente, NOW(), :metodo_pago, 'completada', :total)"
            );
            $stmt->execute([
                ':id_usuario'  => $cabecera['id_usuario'],
                ':id_cliente'  => $cabecera['id_cliente'] ?: null,
                ':metodo_pago' => $cabecera['metodo_pago'],
                ':total'       => $total,
            ]);
            $id_venta = (int)$this->conn->lastInsertId();

            // ── 4. Insertar detalles + descontar stock + registrar movimiento ──
            foreach ($items as $item) {
                $cantidad  = (int)$item['cantidad'];
                $precio    = (float)$item['precio_unitario'];
                $subtotal  = $precio * $cantidad;
                $id_prod   = (int)$item['id_producto'];

                // Detalle de venta
                $stmt = $this->conn->prepare(
                    "INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio, subtotal)
                     VALUES (:id_venta, :id_producto, :cantidad, :precio, :subtotal)"
                );
                $stmt->execute([
                    ':id_venta'    => $id_venta,
                    ':id_producto' => $id_prod,
                    ':cantidad'    => $cantidad,
                    ':precio'      => $precio,
                    ':subtotal'    => $subtotal,
                ]);

                // Descontar stock del producto
                $stmt = $this->conn->prepare(
                    "UPDATE productos SET stock_actual = stock_actual - :cantidad
                     WHERE id_producto = :id"
                );
                $stmt->execute([':cantidad' => $cantidad, ':id' => $id_prod]);

                // Registrar salida en movimientos_inventario
                $obs = "Venta #{$id_venta}";
                $stmt = $this->conn->prepare(
                    "INSERT INTO movimientos_inventario
                        (id_producto, id_usuario, tipo_movimiento, cantidad, fecha_movimiento, observacion)
                     VALUES (:id_producto, :id_usuario, 'salida', :cantidad, NOW(), :observacion)"
                );
                $stmt->execute([
                    ':id_producto' => $id_prod,
                    ':id_usuario'  => $cabecera['id_usuario'],
                    ':cantidad'    => $cantidad,
                    ':observacion' => $obs,
                ]);
            }

            $this->conn->commit();
            return ['ok' => true, 'id_venta' => $id_venta, 'total' => $total];

        } catch (PDOException $e) {
            $this->conn->rollBack();
            return ['ok' => false, 'error' => 'Error interno: ' . $e->getMessage()];
        }
    }

    /** Lista ventas con paginación */
    public function obtenerTodas(int $limite = 50, int $offset = 0): array {
        $stmt = $this->conn->prepare(
            "SELECT v.*,
                    u.nombres AS cajero_nombres, u.apellidos AS cajero_apellidos,
                    cl.nombre AS cliente_nombre
             FROM ventas v
             LEFT JOIN usuarios u  ON v.id_usuario = u.id_usuario
             LEFT JOIN clientes cl ON v.id_cliente = cl.id_cliente
             ORDER BY v.fecha_venta DESC
             LIMIT :limite OFFSET :offset"
        );
        $stmt->bindValue(':limite',  $limite,  PDO::PARAM_INT);
        $stmt->bindValue(':offset',  $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Detalle de una venta */
    public function obtenerDetalle(int $id_venta): array {
        $stmt = $this->conn->prepare(
            "SELECT dv.*, p.nombre AS producto_nombre, p.codigo AS producto_codigo
             FROM detalle_ventas dv
             LEFT JOIN productos p ON dv.id_producto = p.id_producto
             WHERE dv.id_venta = :id"
        );
        $stmt->execute([':id' => $id_venta]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Cabecera de una venta */
    public function obtenerPorId(int $id_venta): ?array {
        $stmt = $this->conn->prepare(
            "SELECT v.*,
                    u.nombres AS cajero_nombres, u.apellidos AS cajero_apellidos,
                    cl.nombre AS cliente_nombre
             FROM ventas v
             LEFT JOIN usuarios u  ON v.id_usuario = u.id_usuario
             LEFT JOIN clientes cl ON v.id_cliente = cl.id_cliente
             WHERE v.id_venta = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id_venta]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Resumen rápido para el dashboard */
    public function resumen(): array {
        $stmt = $this->conn->prepare(
            "SELECT
                COUNT(*)                                                    AS total_ventas,
                COALESCE(SUM(total), 0)                                     AS ingresos_total,
                COALESCE(SUM(CASE WHEN DATE(fecha_venta)=CURDATE() THEN total END), 0) AS ingresos_hoy,
                COUNT(CASE WHEN DATE(fecha_venta)=CURDATE() THEN 1 END)    AS ventas_hoy
             FROM ventas WHERE estado = 'completada'"
        );
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Cancelar una venta y devolver stock */
    public function cancelar(int $id_venta, int $id_usuario): array {
        try {
            $this->conn->beginTransaction();

            $venta = $this->obtenerPorId($id_venta);
            if (!$venta || $venta['estado'] === 'cancelada') {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'Venta no encontrada o ya cancelada.'];
            }

            $detalles = $this->obtenerDetalle($id_venta);

            foreach ($detalles as $d) {
                // Devolver stock
                $stmt = $this->conn->prepare(
                    "UPDATE productos SET stock_actual = stock_actual + :cantidad WHERE id_producto = :id"
                );
                $stmt->execute([':cantidad' => $d['cantidad'], ':id' => $d['id_producto']]);

                // Registrar entrada por devolución
                $stmt = $this->conn->prepare(
                    "INSERT INTO movimientos_inventario
                        (id_producto, id_usuario, tipo_movimiento, cantidad, fecha_movimiento, observacion)
                     VALUES (:id_producto, :id_usuario, 'entrada', :cantidad, NOW(), :obs)"
                );
                $stmt->execute([
                    ':id_producto' => $d['id_producto'],
                    ':id_usuario'  => $id_usuario,
                    ':cantidad'    => $d['cantidad'],
                    ':obs'         => "Cancelación venta #{$id_venta}",
                ]);
            }

            // Marcar venta como cancelada
            $stmt = $this->conn->prepare(
                "UPDATE ventas SET estado = 'cancelada' WHERE id_venta = :id"
            );
            $stmt->execute([':id' => $id_venta]);

            $this->conn->commit();
            return ['ok' => true];

        } catch (PDOException $e) {
            $this->conn->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
?>
