<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

/* =========================
    GUARDAR PEDIDO
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $cliente_id    = $_SESSION['id_cliente'];
    $capacidad     = $_POST['capacidad'];
    $tipo_agua     = $_POST['tipo_agua'];
    $inicio        = $_POST['inicio'];
    $fin           = $_POST['fin'];
    $observaciones = $_POST['observaciones'];

    if ($observaciones === '(Opcional) Puedes escribir observaciones aquí si lo deseas') {
        $observaciones = NULL;
    }

    /* =========================
        GENERAR FOLIO PED-00, PED-01...
    ========================= */
    $res = mysqli_query(
        $conexion,
        "SELECT Folio FROM pedidos ORDER BY id_pedido DESC LIMIT 1"
    );

    if ($row = mysqli_fetch_assoc($res)) {
        $ultimoNumero = (int) substr($row['Folio'], 4);
        $nuevoNumero  = $ultimoNumero + 1;
    } else {
        $nuevoNumero = 0;
    }

    $folio = 'PED-' . str_pad($nuevoNumero, 2, '0', STR_PAD_LEFT);

    /* =========================
        INSERT CORRECTO
    ========================= */
    $sql = "INSERT INTO pedidos
            (Folio, cliente_id, Tipo_Agua, Capacidad, Horario_Inicio, Horario_Fin, Observaciones)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "sisisss",
        $folio,
        $cliente_id,
        $tipo_agua,
        $capacidad,
        $inicio,
        $fin,
        $observaciones
    );

    mysqli_stmt_execute($stmt);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pedido recibido</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
/* CSS ORIGINAL */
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
        radial-gradient(circle at top,#1e3a8a 0%,transparent 45%),
        linear-gradient(180deg,#0f172a,#020617);
}

.modal{
    background:#ffffff;
    border-radius:24px;
    padding:36px 30px;
    width:100%;
    max-width:420px;
    text-align:center;
    box-shadow:0 30px 70px rgba(0,0,0,.45);
}

.icon{
    width:90px;
    height:90px;
    border-radius:50%;
    background:#22c55e;
    color:#ffffff;
    display:flex;
    justify-content:center;
    align-items:center;
    margin:0 auto 20px;
    font-size:46px;
}

h2{
    font-size:26px;
    font-weight:800;
    color:#0f172a;
    margin-bottom:10px;
}

p{
    font-size:15px;
    color:#64748b;
    margin-bottom:26px;
}

button{
    width:100%;
    border:none;
    border-radius:999px;
    padding:16px;
    font-size:16px;
    font-weight:700;
    color:#fff;
    cursor:pointer;
    background:linear-gradient(90deg,#2563eb,#1d4ed8);
}
</style>
</head>

<body>

<div class="modal">
    <div class="icon">✓</div>
    <h2>Pedido recibido</h2>
    <p>El pedido ha sido recibido correctamente y será procesado a la brevedad.</p>
    <button onclick="irMisPedidos()">Aceptar</button>
</div>

<script>
function irMisPedidos(){
    window.location.href = "mis_pedidos.php";
}
</script>

</body>
</html>
