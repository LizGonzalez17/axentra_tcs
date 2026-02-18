<?php
session_start();
include("../config/conexion.php");

/* CONFIGURACIÓN INICIAL */
if (!isset($conn) || !$conn) {
    die("Error crítico de conexión.");
}
mysqli_set_charset($conn, "utf8mb4");

/* FUNCIÓN: INICIALES */
function obtenerIniciales($nombreCompleto){
    $nombreCompleto = mb_strtoupper(trim($nombreCompleto), 'UTF-8');
    $palabras = preg_split('/\s+/', $nombreCompleto);
    $iniciales = '';
    foreach ($palabras as $palabra) {
        if (!empty($palabra)) { $iniciales .= mb_substr($palabra, 0, 1, 'UTF-8'); }
    }
    return $iniciales;
}

/* FUNCIÓN: GENERAR USUARIO TCS */
function generarUsuario($conn, $encargado){
    $iniciales = obtenerIniciales($encargado);
    $contador = 0;
    do {
        $numero  = str_pad($contador, 2, '0', STR_PAD_LEFT);
        $usuario = "TCS{$numero}-{$iniciales}";
        $check = $conn->prepare("SELECT id_cliente FROM clientes WHERE Usuario = ?");
        $check->bind_param("s", $usuario);
        $check->execute();
        $check->store_result();
        $existe = $check->num_rows > 0;
        $contador++;
        $check->close();
    } while ($existe);
    return $usuario;
}

/* RECIBIR Y NORMALIZAR */
$nombre    = mb_strtoupper(trim($_POST['nombre'] ?? ''), 'UTF-8');
$encargado = mb_strtoupper(trim($_POST['encargado'] ?? ''), 'UTF-8');
$correo    = mb_strtolower(trim($_POST['correo'] ?? ''), 'UTF-8');
$rfc       = mb_strtoupper(trim($_POST['rfc'] ?? ''), 'UTF-8');
$telefono  = preg_replace('/[^0-9]/', '', $_POST['telefono'] ?? '');
$password  = $_POST['password'] ?? '';
$ubicacion = trim($_POST['ubicacion'] ?? '');
$latitud   = !empty($_POST['latitud']) ? floatval($_POST['latitud']) : null;
$longitud  = !empty($_POST['longitud']) ? floatval($_POST['longitud']) : null;

/* 1. VALIDACIÓN DE DUPLICADOS */
$sqlCheck = "SELECT Correo, RFC FROM clientes WHERE Correo = ? OR RFC = ? LIMIT 1";
$stmtCheck = $conn->prepare($sqlCheck);
$stmtCheck->bind_param("ss", $correo, $rfc);
$stmtCheck->execute();
$resCheck = $stmtCheck->get_result();

if ($resCheck->num_rows > 0) {
    $fila = $resCheck->fetch_assoc();
    
    // Guardamos el error y los datos actuales para devolverlos a la vista
    $_SESSION['error_duplicado'] = [
        'tipo' => ($fila['RFC'] === $rfc) ? "RFC" : "Correo",
        'valor' => ($fila['RFC'] === $rfc) ? $rfc : $correo
    ];
    $_SESSION['datos_temporales'] = $_POST;

    header("Location: ../vistas/registro.php");
    exit();
}
$stmtCheck->close();

/* 2. REGISTRO EXITOSO */
$usuario = generarUsuario($conn, $encargado);
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO clientes (Nombre, Encargado, Usuario, Correo, RFC, Telefono, Password, Ubicacion, Latitud, Longitud, Estatus)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVO')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssssdd", $nombre, $encargado, $usuario, $correo, $rfc, $telefono, $passwordHash, $ubicacion, $latitud, $longitud);

if ($stmt->execute()) {
    // Al ser exitoso, nos aseguramos de no tener basura en la sesión
    unset($_SESSION['datos_temporales']);
    echo "
    <!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <style>
            body{ min-height:100vh; display:flex; justify-content:center; align-items:center; background:#020617; font-family:'Inter',sans-serif; }
            .overlay{ position:fixed; inset:0; background:rgba(15,23,42,.6); backdrop-filter:blur(15px); display:flex; justify-content:center; align-items:center; }
            .modal{ background:#fff; border-radius:35px; padding:40px; width:90%; max-width:380px; text-align:center; box-shadow:0 25px 50px rgba(0,0,0,.3); }
            .user-box{ background:#f1f5f9; padding:15px; border-radius:15px; font-weight:800; color:#2563eb; font-size:22px; margin:20px 0; }
            .btn-ok{ display:block; background:linear-gradient(135deg, #2563eb, #1d4ed8); color:#fff; padding:18px; border-radius:20px; text-decoration:none; font-weight:700; }
        </style>
    </head>
    <body>
        <div class='overlay'>
            <div class='modal'>
                <div style='font-size:50px; color:#22c55e;'>✓</div>
                <h2 style='color:#1e3a8a;'>¡Registro Completo!</h2>
                <p style='color:#64748b;'>Este es tu usuario para ingresar:</p>
                <div class='user-box'>{$usuario}</div>
                <a href='../vistas/login.php' class='btn-ok'>ENTRAR AHORA</a>
            </div>
        </div>
    </body>
    </html>";
} else {
    echo "Error crítico: " . $stmt->error;
}
?>