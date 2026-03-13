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
    unset($_SESSION['datos_temporales']);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
        <style>
            :root {
                --primary: #8b5cf6;
                --secondary: #38bdf8;
                --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
                --bg-dark: #0f172a;
                --text-primary: #1e293b;
                --text-secondary: #64748b;
                --radius-xl: 24px;
            }
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { 
                min-height: 100vh; 
                display: flex; 
                justify-content: center; 
                align-items: center; 
                background-color: var(--bg-dark);
                font-family: 'Plus Jakarta Sans', sans-serif; 
            }
            .overlay { 
                position: fixed; inset: 0; 
                background: radial-gradient(circle at top right, rgba(139, 92, 246, 0.15), transparent),
                            radial-gradient(circle at bottom left, rgba(56, 189, 248, 0.15), transparent);
                display: flex; justify-content: center; align-items: center; padding: 20px;
            }
            .modal { 
                background: #ffffff; 
                border-radius: var(--radius-xl); 
                padding: 45px 40px; 
                width: 100%; 
                max-width: 420px; 
                text-align: center; 
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
                animation: slideUp 0.4s ease-out;
            }
            @keyframes slideUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
            .icon-circle {
                width: 85px; height: 85px;
                background: var(--gradient);
                border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                margin: 0 auto 25px;
                color: white; font-size: 45px;
                box-shadow: 0 10px 20px rgba(139, 92, 246, 0.3);
            }
            h2 { color: var(--text-primary); font-weight: 800; margin-bottom: 10px; font-size: 26px; }
            p { color: var(--text-secondary); margin-bottom: 25px; font-size: 15px; line-height: 1.5; }
            .user-box { 
                background: #f8fafc; 
                padding: 20px; 
                border-radius: 18px; 
                font-weight: 800; 
                color: var(--primary); 
                font-size: 28px; 
                margin-bottom: 30px;
                border: 2px dashed #e2e8f0;
                position: relative;
            }
            .user-label {
                position: absolute; top: -12px; left: 50%; transform: translateX(-50%);
                background: #64748b; color: white; padding: 3px 14px;
                border-radius: 20px; font-size: 10px; letter-spacing: 1px;
            }
            .btn-ok { 
                display: block; 
                background: var(--gradient); 
                color: #fff; 
                padding: 18px; 
                border-radius: 15px; 
                text-decoration: none; 
                font-weight: 700; 
                transition: 0.3s;
                box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
            }
            .btn-ok:hover { transform: scale(1.02); filter: brightness(1.1); }
        </style>
    </head>
    <body>
        <div class="overlay">
            <div class="modal">
                <div class="icon-circle">✓</div>
                <h2>¡Registro Exitoso!</h2>
                <p>Bienvenido al sistema. Tu cuenta ha sido generada. <br>Utiliza el siguiente usuario para ingresar:</p>
                <div class="user-box">
                    <span class="user-label">USUARIO ASIGNADO</span>
                    <?php echo $usuario; ?>
                </div>
                <a href="../vistas/login.php?u=<?php echo urlencode($usuario); ?>" class="btn-ok">ENTRAR</a>
            </div>
        </div>
    </body>
    </html>
    <?php
} else {
    echo "Error crítico: " . $stmt->error;
}
?>