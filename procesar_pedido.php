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

$data = json_decode(file_get_contents("php://input"), true);
$pedido_id = $data['pedido_id'];
$accion = $data['accion']; // 'aceptar' o 'rechazar'

if (empty($pedido_id) || empty($accion)) {
    echo json_encode(["status" => "error", "mensaje" => "Datos incompletos"]);
    exit;
}

$conn->begin_transaction();

try {
    if ($accion === 'rechazar') {
        // Al rechazar, simplemente borramos de la tabla 'pedidos'. 
        // Como pusimos ON DELETE CASCADE en la clave foránea de los detalles, se borrarán en automático.
        $stmt = $conn->prepare("DELETE FROM pedidos WHERE id = ?");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        echo json_encode(["status" => "ok", "mensaje" => "Pedido rechazado y eliminado con éxito"]);
        
    } elseif ($accion === 'aceptar') {
        // 1. Obtener los datos del pedido original antes de borrarlo
        $res_pedido = $conn->query("SELECT total FROM pedidos WHERE id = $pedido_id");
        if ($res_pedido->num_rows === 0) {
            throw new Exception("El pedido no existe.");
        }
        $pedido = $res_pedido->fetch_assoc();
        $total = $pedido['total'];

        // 2. Insertar en la tabla de ventas
        $stmt_v = $conn->prepare("INSERT INTO ventas (pedido_original_id, total) VALUES (?, ?)");
        $stmt_v->bind_param("id", $pedido_id, $total);
        $stmt_v->execute();
        $venta_id = $conn->insert_id;
        $stmt_v->close();

        // 3. Obtener los productos del pedido original para mudarlos a venta_detalles
        $res_detalles = $conn->query("SELECT producto_nombre, precio FROM pedido_detalles WHERE pedido_id = $pedido_id");
        $stmt_vd = $conn->prepare("INSERT INTO venta_detalles (venta_id, producto_nombre, precio) VALUES (?, ?, ?)");
        
        while ($prod = $res_detalles->fetch_assoc()) {
            $stmt_vd->bind_param("isd", $venta_id, $prod['producto_nombre'], $prod['precio']);
            $stmt_vd->execute();
        }
        $stmt_vd->close();

        // 4. Ya que respaldamos todo en ventas, eliminamos el pedido pendiente original
        $conn->query("DELETE FROM pedidos WHERE id = $pedido_id");

        $conn->commit();
        echo json_encode(["status" => "ok", "mensaje" => "¡Pedido aceptado! Pasó a registro de ventas."]);
    }

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "mensaje" => "Error procesando: " . $e->getMessage()]);
}

$conn->close();
?>
