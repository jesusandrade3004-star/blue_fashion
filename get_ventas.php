<?php
header("Content-Type: application/json");
error_reporting(0);

$conn = new mysqli("localhost", "root", "", "blue_fashion_db");

$sql = "SELECT v.id AS venta_id, v.pedido_original_id, v.total, v.fecha_venta, d.producto_nombre, d.precio 
        FROM ventas v
        LEFT JOIN venta_detalles d ON v.id = d.venta_id
        ORDER BY v.id DESC";

$result = $conn->query($sql);
$ventas = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['venta_id'];
        if (!isset($ventas[$id])) {
            $ventas[$id] = [
                "id" => $id,
                "pedido_origen" => $row['pedido_original_id'],
                "total" => $row['total'],
                "fecha" => $row['fecha_venta'],
                "productos" => []
            ];
        }
        if ($row['producto_nombre'] !== null) {
            $ventas[$id]['productos'][] = [
                "nombre" => $row['producto_nombre'],
                "precio" => $row['precio']
            ];
        }
    }
}

echo json_encode(array_values($ventas));
$conn->close();
?>