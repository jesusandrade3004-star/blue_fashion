<?php
header("Content-Type: application/json");

$host = "localhost";
$user = "root"; 
$pass = ""; 
$db   = "blue_fashion_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "mensaje" => "Error de conexión"]);
    exit;
}

// Recibimos los datos en formato JSON desde el Front-End
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Validamos que el carrito no venga vacío
if (empty($data['carrito']) || empty($data['total'])) {
    echo json_encode(["status" => "error", "mensaje" => "El carrito está vacío"]);
    exit;
}

$total = $data['total'];
$carrito = $data['carrito'];

// Iniciamos una TRANSACCIÓN. 
// Esto asegura que si un producto falla al guardarse, no se guarde el pedido a medias.
$conn->begin_transaction();

try {
    // 1. Insertar el pedido en la tabla principal
    $stmt = $conn->prepare("INSERT INTO pedidos (total) VALUES (?)");
    $stmt->bind_param("d", $total);
    $stmt->execute();
    
    // Obtenemos el ID del pedido que se acaba de crear
    $pedido_id = $conn->insert_id;
    $stmt->close();

    // 2. Insertar cada producto del carrito en los detalles
    $stmt_detalle = $conn->prepare("INSERT INTO pedido_detalles (pedido_id, producto_nombre, precio) VALUES (?, ?, ?)");
    
    foreach ($carrito as $item) {
        $nombre_prod = $item['nombre'];
        $precio_prod = $item['precio'];
        
        $stmt_detalle->bind_param("isd", $pedido_id, $nombre_prod, $precio_prod);
        $stmt_detalle->execute();
    }
    $stmt_detalle->close();

    // Si todo salió bien, confirmamos los cambios en la BD
    $conn->commit();
    echo json_encode(["status" => "ok", "mensaje" => "Pedido registrado en base de datos", "pedido_id" => $pedido_id]);

} catch (Exception $e) {
    // Si algo falla, deshacemos todo para no dejar datos basura
    $conn->rollback();
    echo json_encode(["status" => "error", "mensaje" => "Error al procesar el pedido: " . $e->getMessage()]);
}

$conn->close();
?>