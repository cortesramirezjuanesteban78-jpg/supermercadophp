<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Reporte.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    header("Location: ../views/usuarios/login.php");
    exit;
}

// Este controlador solo sirve datos a la vista; no tiene acciones POST.
// La vista admin_reportes.php lo incluye directamente.

$db     = (new Database())->conectar();
$reporte = new Reporte($db);

$anio            = (int)($_GET['anio'] ?? date('Y'));
$resumen         = $reporte->resumenGeneral();
$ventasMes       = $reporte->ventasPorMes($anio);
$topProductos    = $reporte->productosMasVendidos(10);
$stockBajo       = $reporte->stockBajo();
$ventasRecientes = $reporte->ventasRecientes(20);
$comprasProv     = $reporte->comprasPorProveedor();
?>
