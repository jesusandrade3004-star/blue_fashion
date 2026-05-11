<?php
header("Content-Type: application/json");

$host = "localhost";
$user = "root"; 
$pass = ""; 
$db   = "blue_fashion_db";

$conn = new mysqli($host, $user, $pass, $db);

// 1. Manejo del archivo
$directorio_subida = "uploads/";
$nombre_archivo = basename($_FILES["foto"]["name"]);
$ruta_final = $directorio_subida . time() . "_" . $nombre_archivo; // Añadimos tiempo para evitar nombres duplicados

if (move_uploaded_file($_FILES["foto"]["tmp_name"], $ruta_final)) {
    
    // 2. Si el archivo se subió bien, guardamos en la BD
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $precio = $_POST['precio'];
    $desc   = $conn->real_escape_string($_POST['descripcion']);

    $sql = "INSERT INTO productos (nombre, precio, imagen_url, descripcion) 
            VALUES ('$nombre', $precio, '$ruta_final', '$desc')";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "ok", "mensaje" => "¡Producto e imagen guardados!"]);
    } else {
        echo json_encode(["status" => "error", "mensaje" => "Error en la base de datos"]);
    }
} else {
    echo json_encode(["status" => "error", "mensaje" => "Error al subir el archivo físico"]);
}

$conn->close();
?>