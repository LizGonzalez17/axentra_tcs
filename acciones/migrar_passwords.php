<?php
include("../config/conexion.php");

// Verificamos conexión
if ($conn->connect_error) { die("Error de conexión: " . $conn->connect_error); }

$resultado = $conn->query("SELECT id_cliente, Password FROM clientes");

// ¿Cuántos registros encontró?
echo "Registros encontrados: " . $resultado->num_rows . "<br>";

while ($fila = $resultado->fetch_assoc()) {
    $id = $fila['id_cliente'];
    $passActual = $fila['Password'];

    if (strpos($passActual, '$2y$') !== 0) {
        $nuevoHash = password_hash($passActual, PASSWORD_DEFAULT);
        
        $update = $conn->prepare("UPDATE clientes SET Password = ? WHERE id_cliente = ?");
        $update->bind_param("si", $nuevoHash, $id);
        
        if($update->execute()) {
            echo "✅ ID $id actualizado.<br>";
        } else {
            echo "❌ Error en ID $id: " . $update->error . "<br>";
        }
    } else {
        echo "ℹ️ ID $id ya estaba encriptado.<br>";
    }
}
echo "<strong>Proceso terminado.</strong>";
?>