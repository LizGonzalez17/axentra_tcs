<?php
include("conexion.php");

/* FORZAR UTF-8 EN MYSQL */
mysqli_set_charset($conn, "utf8mb4");

/* =========================================
   FUNCIÓN: OBTENER INICIALES DEL ENCARGADO
========================================= */
function obtenerIniciales($nombreCompleto){
    $nombreCompleto = mb_strtoupper(trim($nombreCompleto), 'UTF-8');
    $palabras = preg_split('/\s+/', $nombreCompleto);

    $iniciales = '';
    foreach ($palabras as $palabra) {
        if (!empty($palabra)) {
            $iniciales .= mb_substr($palabra, 0, 1, 'UTF-8');
        }
    }
    return $iniciales;
}

/* =========================================
   FUNCIÓN: GENERAR USUARIO TCSXX-INICIALES
========================================= */
function generarUsuario($conn, $encargado){

    $iniciales = obtenerIniciales($encargado);
    $contador = 0;

    do {
        $numero  = str_pad($contador, 2, '0', STR_PAD_LEFT);
        $usuario = "TCS{$numero}-{$iniciales}";

        $check = $conn->prepare(
            "SELECT id_cliente FROM clientes WHERE Usuario = ?"
        );
        $check->bind_param("s", $usuario);
        $check->execute();
        $check->store_result();

        $existe = $check->num_rows > 0;
        $contador++;

    } while ($existe);

    return $usuario;
}

/* =========================================
   RECIBIR DATOS
========================================= */
$nombre    = $_POST['nombre']    ?? '';
$encargado = $_POST['encargado'] ?? '';
$correo    = $_POST['correo']    ?? '';
$rfc       = $_POST['rfc']       ?? '';
$telefono  = $_POST['telefono']  ?? '';
$password  = $_POST['password']  ?? '';

$ubicacion = $_POST['ubicacion'] ?? null;
$latitud   = $_POST['latitud']   ?? null;
$longitud  = $_POST['longitud']  ?? null;

/* =========================================
   NORMALIZAR
========================================= */
$nombre    = mb_strtoupper(trim($nombre), 'UTF-8');
$encargado = mb_strtoupper(trim($encargado), 'UTF-8');
$correo    = mb_strtolower(trim($correo), 'UTF-8');
$rfc       = mb_strtoupper(trim($rfc), 'UTF-8');
$telefono  = preg_replace('/[^0-9]/', '', $telefono);

$ubicacion = $ubicacion !== '' ? trim($ubicacion) : null;
$latitud   = ($latitud  !== '' && $latitud  !== null) ? floatval($latitud)  : null;
$longitud  = ($longitud !== '' && $longitud !== null) ? floatval($longitud) : null;

/* =========================================
   GENERAR USUARIO
========================================= */
$usuario = generarUsuario($conn, $encargado);

/* =========================================
   ENCRIPTAR CONTRASEÑA
========================================= */
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

/* =========================================
   INSERTAR CLIENTE
========================================= */
$sql = "INSERT INTO clientes
(
    Nombre,
    Encargado,
    Usuario,
    Correo,
    RFC,
    Telefono,
    Password,
    Ubicacion,
    Latitud,
    Longitud,
    Estatus
)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVO')";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "ssssssssdd",
    $nombre,
    $encargado,
    $usuario,
    $correo,
    $rfc,
    $telefono,
    $passwordHash,
    $ubicacion,
    $latitud,
    $longitud
);

if ($stmt->execute()) {

echo "
<!DOCTYPE html>
<html lang='es'>
<head>
<meta charset='UTF-8'>
<title>Registro exitoso</title>

<link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap' rel='stylesheet'>

<style>
*{
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
    margin:0;
    padding:0;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:
        radial-gradient(circle at top, #1e3a8a 0%, transparent 45%),
        linear-gradient(180deg, #0f172a, #020617);
}

.overlay{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.6);
    display:flex;
    justify-content:center;
    align-items:center;
}

.modal{
    background:#ffffff;
    border-radius:16px;
    padding:30px 26px;
    width:100%;
    max-width:360px;
    text-align:center;
    box-shadow:0 25px 50px rgba(0,0,0,.35);
}

.icon{
    width:60px;
    height:60px;
    border-radius:50%;
    background:#22c55e;
    color:#fff;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:30px;
    margin:0 auto 16px;
}

.user{
    background:#f1f5f9;
    padding:10px;
    border-radius:10px;
    font-weight:800;
    color:#2563eb;
    margin-bottom:22px;
}

a{
    display:inline-block;
    width:100%;
    background:#2563eb;
    color:#fff;
    padding:12px;
    border-radius:10px;
    font-size:15px;
    font-weight:600;
    text-decoration:none;
}
</style>
</head>

<body>
<div class='overlay'>
    <div class='modal'>
        <div class='icon'>✓</div>
        <h2>Registro exitoso</h2>
        <p>Tu usuario generado es:</p>
        <div class='user'>{$usuario}</div>
        <a href='login.php'>Iniciar sesión</a>
    </div>
</div>
</body>
</html>
";
}
?>
