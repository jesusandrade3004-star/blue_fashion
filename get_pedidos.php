<?php
header("Content-Type: application/json");
error_reporting(0); // Evita que advertencias rompan el JSON

$host = "localhost";
$user = "root";
$pass = "";
$db   = "blue_fashion_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["error" => "Conexión fallida"]);
    exit;
}

// Hacemos un LEFT JOIN para traer el pedido y todos sus productos relacionados en una sola consulta
$sql = "SELECT p.id AS pedido_id, p.total, p.fecha_pedido, d.producto_nombre, d.precio 
        FROM pedidos p
        LEFT JOIN pedido_detalles d ON p.id = d.pedido_id
        ORDER BY p.id DESC";

$result = $conn->query($sql);

$pedidos = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['pedido_id'];
        
        // Si es la primera vez que vemos este ID de pedido, lo inicializamos en nuestro array
        if (!isset($pedidos[$id])) {
            $pedidos[$id] = [
                "id" => $id,
                "total" => $row['total'],
                "fecha" => $row['fecha_pedido'],
                "productos" => []
            ];
        }
        
        // Si el pedido tiene un producto asociado, lo metemos en su lista de productos
        if ($row['producto_nombre'] !== null) {
            $pedidos[$id]['productos'][] = [
                "nombre" => $row['producto_nombre'],
                "precio" => $row['precio']
            ];
        }
    }
}

// array_values convierte el array asociativo en un array indexado simple para que JavaScript lo lea fácil
echo json_encode(array_values($pedidos));
$conn->close();
?>