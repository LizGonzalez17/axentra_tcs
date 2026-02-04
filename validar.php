<?php
session_start();
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario = $_POST['usuario'];
    $password = $_POST['password'];

    $sql = "SELECT id_cliente, nombre, password FROM clientes WHERE usuario = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Error en la preparación de la consulta: " . $conn->error);
    }

    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $cliente = $result->fetch_assoc();

        // Verificar contraseña (si está en texto plano usa $password === $cliente['password'])
        if (password_verify($password, $cliente['password'])) {
            $_SESSION['id_cliente'] = $cliente['id_cliente'];
            $_SESSION['nombre'] = $cliente['nombre'];

            header("Location: panel.php");
            exit;
        } else {
            $_SESSION['error'] = "Usuario o contraseña incorrectos";
            header("Location: login.php");
            exit;
        }

    } else {
        $_SESSION['error'] = "Usuario o contraseña incorrectos";
        header("Location: login.php");
        exit;
    }

} else {
    header("Location: login.php");
    exit;
}
?>
