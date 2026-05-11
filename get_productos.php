<?php
header("Content-Type: application/json");
// Evitar que errores de PHP ensucien el JSON
error_reporting(0);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "blue_fashion_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["error" => "Conexión fallida"]);
    exit;
}

$sql = "SELECT * FROM productos ORDER BY id DESC";
$result = $conn->query($sql);

$productos = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
}

echo json_encode($productos);
$conn->close();
?>