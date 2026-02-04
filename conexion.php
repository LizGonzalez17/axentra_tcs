<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "axentra_tcs";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

/* ESTA LÍNEA ES OBLIGATORIA */
$conexion = $conn;
?>
