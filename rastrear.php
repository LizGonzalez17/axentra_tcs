<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

$id_cliente = $_SESSION['id_cliente'];
$pedido = null;
$error = "";

// Procesar búsqueda
if (isset($_GET['folio']) && !empty(trim($_GET['folio']))) {
    $folio_buscado = trim($_GET['folio']);
    $stmt = $conn->prepare("SELECT Folio, Estatus, Fecha_Pedido, Tipo_Agua, Capacidad FROM pedidos WHERE Folio = ? AND Cliente_id = ?");
    $stmt->bind_param("si", $folio_buscado, $id_cliente);
    $stmt->execute();
    $pedido = $stmt->get_result()->fetch_assoc();

    if (!$pedido) {
        $error = "No se encontró el folio <strong>$folio_buscado</strong> en sus registros.";
    }
}

/** LÓGICA DE ESTADOS **/
$estados_logica = [
    'PENDIENTE' => 1,
    'EN RUTA'   => 2,
    'EN CAMINO' => 2,
    'ENTREGADO' => 3,
    'CANCELADO' => 0
];

$paso_actual = $pedido ? ($estados_logica[strtoupper($pedido['Estatus'])] ?? 1) : 0;
$mostrar_pop_up = ($pedido && ($paso_actual == 2));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rastrear Pedido | Axentra</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="panel.css">
    <style>
        .search-box { background: white; padding: 25px; border-radius: 16px; border: 1px solid #e2e8f0; margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .stepper-container { display: flex; justify-content: space-between; position: relative; margin-top: 50px; padding-bottom: 30px; }
        .stepper-container::before { content: ''; position: absolute; top: 25px; left: 10%; width: 80%; height: 3px; background: #e2e8f0; z-index: 1; }
        .step { position: relative; z-index: 2; background: white; width: 55px; height: 55px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid #e2e8f0; color: #cbd5e1; transition: 0.4s; }
        .step.active { border-color: #2563eb; color: #2563eb; transform: scale(1.1); box-shadow: 0 0 15px rgba(37, 99, 235, 0.2); }
        .step.completed { border-color: #10b981; background: #10b981; color: white; }
        .step-label { position: absolute; top: 65px; font-size: 10px; font-weight: 800; width: 100px; text-align: center; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .status-badge { padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .bg-cancelado { background: #fee2e2; color: #b91c1c; }
        .bg-ruta { background: #eff6ff; color: #2563eb; }
        .popup-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.7); display: flex; align-items: center; justify-content: center; z-index: 9999; backdrop-filter: blur(4px); }
        .popup-card { background: white; padding: 40px; border-radius: 24px; text-align: center; max-width: 400px; width: 90%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .truck-icon-animate { font-size: 60px; color: #2563eb; margin-bottom: 20px; display: inline-block; animation: drive 2s infinite ease-in-out; }
        .btn-popup { background: #2563eb; color: white; border: none; padding: 12px 30px; border-radius: 12px; cursor: pointer; font-weight: 700; margin-top: 20px; width: 100%; transition: 0.3s; }
        @keyframes popIn { from { transform: scale(0.5); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        @keyframes drive { 0% { transform: translateX(-15px); } 50% { transform: translateX(15px); } 100% { transform: translateX(-15px); } }
    </style>
</head>
<body>
    <div class="app">
        <div class="topbar">Axentra•TCS - Rastreo de Pedido</div>
        
        <div class="layout">
            <div class="menu">
                <a href="panel.php" class="menu-btn"><i class="fa-solid fa-house"></i> Panel Principal</a>
            </div>

            <div class="content">
                <div class="block">
                    <div class="saludo">Seguimiento de Folio</div>
                    <div class="sub">Ingresa el folio de tu pedido para ver el progreso actual.</div>
                </div>

                <div class="search-box">
                    <form method="GET" action="rastrear.php" style="display: flex; gap: 10px;">
                        <input type="text" name="folio" placeholder="Ejemplo: PED-14" required 
                               style="flex: 1; padding: 14px; border-radius: 12px; border: 2px solid #e2e8f0; font-size: 16px;">
                        <button type="submit" class="btn-entendido" style="margin:0; width: auto; padding: 0 30px;">
                            <i class="fa-solid fa-magnifying-glass"></i> Rastrear
                        </button>
                    </form>
                </div>

                <?php if ($pedido): ?>
                    <div class="dash-card" style="width: 100%; display: block; padding: 35px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px; margin-bottom: 20px;">
                            <div>
                                <span class="sub" style="font-size: 12px;">FOLIO DEL SERVICIO</span>
                                <h2 style="margin: 5px 0; color: #1e293b; font-size: 28px;"><?= $pedido['Folio'] ?></h2>
                                <p style="font-size: 14px; color: #64748b;">
                                    <i class="fa-solid fa-calendar-day"></i> Solicitado el: <?= date('d/m/Y', strtotime($pedido['Fecha_Pedido'])) ?>
                                </p>
                            </div>
                            <div class="status-badge <?= $pedido['Estatus'] == 'CANCELADO' ? 'bg-cancelado' : 'bg-ruta' ?>">
                                <i class="fa-solid fa-circle" style="font-size: 8px; margin-right: 5px;"></i>
                                <?= $pedido['Estatus'] ?>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 40px;">
                            <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                                <small style="display:block; color: #94a3b8;">Tipo de Agua</small>
                                <strong><?= $pedido['Tipo_Agua'] ?></strong>
                            </div>
                            <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                                <small style="display:block; color: #94a3b8;">Cantidad</small>
                                <strong><?= number_format($pedido['Capacidad'], 0) ?> Litros</strong>
                            </div>
                        </div>

                        <?php if ($pedido['Estatus'] != 'CANCELADO'): ?>
                            <div class="stepper-container">
                                <div class="step <?= $paso_actual >= 1 ? 'completed' : 'active' ?>">
                                    <i class="fa-solid fa-file-invoice"></i>
                                    <div class="step-label">Recibido</div>
                                </div>
                                <div class="step <?= $paso_actual >= 2 ? ($paso_actual > 2 ? 'completed' : 'active') : '' ?>">
                                    <i class="fa-solid fa-truck-fast"></i>
                                    <div class="step-label">En Camino</div>
                                </div>
                                <div class="step <?= $paso_actual == 3 ? 'completed active' : '' ?>">
                                    <i class="fa-solid fa-house-chimney-check"></i>
                                    <div class="step-label">Entregado</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($error): ?>
                    <div style="background: #fff1f2; color: #e11d48; padding: 20px; border-radius: 16px; border: 1px solid #fda4af; text-align: center;">
                        <i class="fa-solid fa-circle-exclamation" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                        <?= $error ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($mostrar_pop_up): ?>
    <div id="popup-camino" class="popup-overlay">
        <div class="popup-card">
            <div class="truck-icon-animate"><i class="fa-solid fa-truck-fast"></i></div>
            <h2 style="color: #1e293b; margin-bottom: 10px;">¡Ya casi llegamos!</h2>
            <p style="color: #64748b; line-height: 1.6;">Tu pedido con folio <strong><?= $pedido['Folio'] ?></strong> ya está en camino.</p>
            <button class="btn-popup" onclick="document.getElementById('popup-camino').style.display='none'">¡ENTENDIDO!</button>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Limpia la URL inmediatamente para evitar re-envíos
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.pathname);
        }

        // lo mandaremos a panel.php.
        window.history.pushState(null, null, window.location.href);
        window.onpopstate = function() {
            window.location.href = "panel.php";
        };
    </script>
</body>
</html>