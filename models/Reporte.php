<?php
class Reporte {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function resumenGeneral() {
        $stmt = $this->conn->prepare(
            "SELECT
                (SELECT COUNT(*) FROM usuarios WHERE estado = 1)                          AS total_usuarios,
                (SELECT COUNT(*) FROM productos WHERE estado = 1)                         AS total_productos,
                (SELECT COUNT(*) FROM categorias)                                         AS total_categorias,
                (SELECT COUNT(*) FROM proveedores WHERE estado = 1)                       AS total_proveedores,
                (SELECT COALESCE(SUM(total), 0) FROM ventas WHERE estado != 'cancelada')  AS ventas_total,
                (SELECT COUNT(*) FROM ventas WHERE estado != 'cancelada')                 AS ventas_cantidad,
                (SELECT COALESCE(SUM(total), 0) FROM compras WHERE estado != 'cancelada') AS compras_total,
                (SELECT COUNT(*) FROM compras WHERE estado != 'cancelada')                AS compras_cantidad"
        );
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function ventasPorMes($anio = null) {
        $anio = $anio ?? date('Y');
        $stmt = $this->conn->prepare(
            "SELECT
                MONTH(fecha_venta) AS mes,
                MONTHNAME(fecha_venta) AS mes_nombre,
                COUNT(*) AS cantidad,
                COALESCE(SUM(total), 0) AS total
             FROM ventas
             WHERE YEAR(fecha_venta) = :anio AND estado != 'cancelada'
             GROUP BY MONTH(fecha_venta), MONTHNAME(fecha_venta)
             ORDER BY mes ASC"
        );
        $stmt->bindParam(':anio', $anio);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function productosMasVendidos($limite = 10) {
        $stmt = $this->conn->prepare(
            "SELECT p.nombre, p.codigo, SUM(dv.cantidad) AS total_vendido, SUM(dv.subtotal) AS total_ingresos
             FROM detalle_ventas dv
             JOIN productos p ON dv.id_producto = p.id_producto
             JOIN ventas v    ON dv.id_venta    = v.id_venta
             WHERE v.estado != 'cancelada'
             GROUP BY p.id_producto, p.nombre, p.codigo
             ORDER BY total_vendido DESC
             LIMIT :limite"
        );
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function stockBajo() {
        $stmt = $this->conn->prepare(
            "SELECT p.*, c.nombre AS categoria_nombre
             FROM productos p
             LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
             WHERE p.stock_actual <= p.stock_minimo AND p.estado = 1
             ORDER BY p.stock_actual ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ventasRecientes($limite = 20) {
        $stmt = $this->conn->prepare(
            "SELECT v.*, u.nombres AS cajero_nombres, u.apellidos AS cajero_apellidos,
                    cl.nombre AS cliente_nombre
             FROM ventas v
             LEFT JOIN usuarios  u  ON v.id_usuario = u.id_usuario
             LEFT JOIN clientes  cl ON v.id_cliente = cl.id_cliente
             ORDER BY v.fecha_venta DESC
             LIMIT :limite"
        );
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function comprasPorProveedor() {
        $stmt = $this->conn->prepare(
            "SELECT pr.nombre AS proveedor, COUNT(c.id_compra) AS total_compras,
                    COALESCE(SUM(c.total), 0) AS monto_total
             FROM compras c
             JOIN proveedores pr ON c.id_proveedor = pr.id_proveedor
             WHERE c.estado != 'cancelada'
             GROUP BY pr.id_proveedor, pr.nombre
             ORDER BY monto_total DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Calcula ganancias y pérdidas por mes para un año dado.
     * Ganancia = ingresos por ventas - costo de compras del mes
     */
    public function gananciasYPerdidas($anio = null) {
        $anio = $anio ?? date('Y');

        // Ventas por mes
        $stmtV = $this->conn->prepare(
            "SELECT MONTH(fecha_venta) AS mes,
                    MONTHNAME(fecha_venta) AS mes_nombre,
                    COALESCE(SUM(total), 0) AS ingresos
             FROM ventas
             WHERE YEAR(fecha_venta) = :anio AND estado != 'cancelada'
             GROUP BY MONTH(fecha_venta), MONTHNAME(fecha_venta)"
        );
        $stmtV->bindParam(':anio', $anio);
        $stmtV->execute();
        $ventasMes = $stmtV->fetchAll(PDO::FETCH_ASSOC);

        // Compras por mes
        $stmtC = $this->conn->prepare(
            "SELECT MONTH(fecha_compra) AS mes,
                    COALESCE(SUM(total), 0) AS egresos
             FROM compras
             WHERE YEAR(fecha_compra) = :anio AND estado != 'cancelada'
             GROUP BY MONTH(fecha_compra)"
        );
        $stmtC->bindParam(':anio', $anio);
        $stmtC->execute();
        $comprasMes = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        // Indexar compras por mes
        $egresosPorMes = [];
        foreach ($comprasMes as $c) {
            $egresosPorMes[(int)$c['mes']] = (float)$c['egresos'];
        }

        // Nombres de los 12 meses en español
        $nombresMes = [
            1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',
            5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',
            9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'
        ];

        // Combinar: incluir todos los meses con actividad
        $mesesConActividad = [];
        foreach ($ventasMes as $v) {
            $mes = (int)$v['mes'];
            $mesesConActividad[$mes] = [
                'mes'        => $mes,
                'mes_nombre' => $v['mes_nombre'],
                'ingresos'   => (float)$v['ingresos'],
                'egresos'    => $egresosPorMes[$mes] ?? 0,
            ];
        }
        foreach ($egresosPorMes as $mes => $egreso) {
            if (!isset($mesesConActividad[$mes])) {
                $mesesConActividad[$mes] = [
                    'mes'        => $mes,
                    'mes_nombre' => $nombresMes[$mes],
                    'ingresos'   => 0,
                    'egresos'    => $egreso,
                ];
            }
        }

        ksort($mesesConActividad);

        // Calcular ganancia neta y acumulado
        $acumulado = 0;
        $resultado = [];
        foreach ($mesesConActividad as $fila) {
            $neta       = $fila['ingresos'] - $fila['egresos'];
            $acumulado += $neta;
            $resultado[] = [
                'mes'        => $fila['mes'],
                'mes_nombre' => $fila['mes_nombre'],
                'ingresos'   => $fila['ingresos'],
                'egresos'    => $fila['egresos'],
                'ganancia'   => $neta,
                'acumulado'  => $acumulado,
            ];
        }

        return $resultado;
    }
}
?>
