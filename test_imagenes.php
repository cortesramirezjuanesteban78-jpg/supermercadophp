<?php
// Script de diagnóstico — borra este archivo después de usarlo
require_once __DIR__ . '/config/database.php';

$db   = (new Database())->conectar();
$stmt = $db->query("SELECT id_producto, nombre, imagen FROM productos ORDER BY id_producto");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$baseUrl   = rtrim($scriptDir, '/');

echo "<h2>Diagnóstico de imágenes</h2>";
echo "<p><strong>SCRIPT_NAME:</strong> {$_SERVER['SCRIPT_NAME']}</p>";
echo "<p><strong>baseUrl calculado:</strong> {$baseUrl}</p>";
echo "<hr>";

foreach ($rows as $p) {
    $imgRuta  = $p['imagen'] ?? '';
    $imgFull  = __DIR__ . '/' . ltrim($imgRuta, '/');
    $existe   = !empty($imgRuta) && file_exists($imgFull);
    $imgUrl   = $baseUrl . '/' . ltrim($imgRuta, '/');

    echo "<div style='margin:10px 0; padding:10px; border:1px solid #ccc; border-radius:8px'>";
    echo "<strong>{$p['nombre']}</strong><br>";
    echo "BD imagen: <code>" . htmlspecialchars($imgRuta ?: '(vacío)') . "</code><br>";
    echo "Ruta física: <code>{$imgFull}</code><br>";
    echo "Existe: <strong style='color:" . ($existe ? 'green' : 'red') . "'>" . ($existe ? 'SÍ' : 'NO') . "</strong><br>";
    echo "URL generada: <code>{$imgUrl}</code><br>";
    if ($existe) {
        echo "<img src='{$imgUrl}' style='width:80px;height:80px;object-fit:cover;border-radius:8px;margin-top:5px'>";
    }
    echo "</div>";
}
?>
