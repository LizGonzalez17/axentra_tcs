<?php
session_start();

// 1. RUTA CORREGIDA: Salir de 'acciones' y entrar a 'config'
require_once("../config/conexion.php"); 

// Aseguramos la variable de conexión
$db = $conn; 

// 2. RUTA CORREGIDA: Verificación de sesión
if (!isset($_SESSION['id_cliente'])) {
    header("Location: ../vistas/login.php");
    exit;
}

/* GUARDAR SOLICITUD */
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

    /* --- NUEVA LÓGICA DE FOLIO: PED-YYYY-NN --- */
    $anioActual = date('Y'); 
    $prefijo = "PED-" . $anioActual . "-";

    // Buscamos el último folio que coincida con el año actual
    $res = mysqli_query(
        $db,
        "SELECT Folio FROM pedidos 
         WHERE Folio LIKE '$prefijo%' 
         ORDER BY Folio DESC LIMIT 1"
    );

    if ($row = mysqli_fetch_assoc($res)) {
        // Extraemos el número después de "PED-2026-" (que son 9 caracteres)
        $ultimoNumero = (int) substr($row['Folio'], 9);
        $nuevoNumero  = $ultimoNumero + 1;
    } else {
        // Si es el primer pedido del año, empezamos en 0
        $nuevoNumero = 0;
    }

    // Formato final: PED-2026-00
    $folio = $prefijo . str_pad($nuevoNumero, 2, '0', STR_PAD_LEFT);
    /* ------------------------------------------ */

    /* INSERT CORRECTO */
    $sql = "INSERT INTO pedidos
            (Folio, cliente_id, Tipo_Agua, Capacidad, Horario_Inicio, Horario_Fin, Observaciones, Estatus)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDIENTE')";

    $stmt = mysqli_prepare($db, $sql);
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

    if (mysqli_stmt_execute($stmt)) {
        /**
         * REDIRECCIÓN CLAVE:
         * No mostramos HTML. Mandamos al panel.php y le pasamos 
         * el parámetro 'p=mis-pedidos' para que el panel sepa qué mostrar.
         */
        header("Location: ../vistas/panel.php?p=mis-pedidos");
        exit;
    } else {
        echo "Error al procesar la solicitud.";
    }
}
?>