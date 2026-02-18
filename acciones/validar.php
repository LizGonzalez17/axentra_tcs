<?php
session_start();
require '../config/conexion.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificamos que los campos no vengan vacíos
    if (empty($_POST['usuario']) || empty($_POST['password'])) {
        $_SESSION['error_login'] = "Por favor, completa todos los campos.";
        header("Location: ../vistas/login.php");
        exit;
    }

    $usuario = $_POST['usuario'];
    $password = $_POST['password'];

    $sql = "SELECT id_cliente, nombre, password FROM clientes WHERE usuario = ?";
    $stmt = $conexion->prepare($sql);
    
    if (!$stmt) {
        die("Error en la preparación: " . $conexion->error);
    }

    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $cliente = $result->fetch_assoc();

        if (password_verify($password, $cliente['password'])) {
            $_SESSION['id_cliente'] = $cliente['id_cliente'];
            $_SESSION['nombre'] = $cliente['nombre'];
            header("Location: ../vistas/panel.php");
            exit;
        } else {
            // CAMBIO AQUÍ: Usamos 'error_login'
            $_SESSION['error_login'] = "Usuario o contraseña incorrectos";
            header("Location: ../vistas/login.php");
            exit;
        }
    } else {
        // CAMBIO AQUÍ: Usamos 'error_login'
        $_SESSION['error_login'] = "Usuario o contraseña incorrectos";
        header("Location: ../vistas/login.php");
        exit;
    }
} else {
    header("Location: ../vistas/login.php");
    exit;
}