<?php
session_start();
require_once("../config/conexion.php");

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

$id_cliente = $_SESSION['id_cliente'];
$estatus_excluidos = "('ENTREGADO', 'CANCELADO')";

$query_pedidos = "SELECT Folio, Estatus, Fecha_Pedido, Tipo_Agua, Capacidad 
                  FROM pedidos 
                  WHERE Cliente_id = ? 
                  AND Estatus NOT IN $estatus_excluidos 
                  ORDER BY Fecha_Pedido DESC 
                  LIMIT 5";

$stmt_list = $conn->prepare($query_pedidos);
$stmt_list->bind_param("i", $id_cliente);
$stmt_list->execute();
$todos_los_pedidos = $stmt_list->get_result();

function getStatusClass($estatus) {
    $e = strtoupper($estatus);
    if ($e == 'PENDIENTE') return 'bg-naranja';
    if ($e == 'EN RUTA' || $e == 'EN CAMINO') return 'bg-amarillo';
    if ($e == 'ENTREGADO') return 'bg-verde';
    if ($e == 'CANCELADO') return 'bg-rojo';
    return '';
}
?>

<div class="content">
    <style>
        :root {
            --primary: #7c3aed;
            --primary-dark: #6d28d9;
            --secondary: #0ea5e9;
            --accent: #f59e0b;
            --bg-primary: #f8fafc;
            --bg-secondary: #ffffff;
            --bg-card: #ffffff;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --text-light: #94a3b8;
            --border: #e2e8f0;
            --border-light: #f1f5f9;
            --shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            --radius-md: 12px;
            --radius-xl: 24px;
        }

        /* 1. AJUSTE DE ALTURA Y ALINEACIÓN (LO ÚNICO QUE CAMBIÓ) */
        .content {
            padding: 10px 15px 30px 15px; 
        }

        .block { 
            border-left: 6px solid var(--primary); 
            padding: 5px 20px; 
            margin-bottom: 30px; 
            margin-top: 0px; /* Pegado arriba */
            margin-left: 0px; /* Alineado a la raya */
        }

        /* 2. TU DISEÑO ORIGINAL DE TARJETAS (RESTAURADO) */
        .saludo { font-size: 32px; font-weight: 800; color: var(--text-primary); line-height: 1.1; }
        .grid-pedidos { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px; }
        .card-pedido { background: var(--bg-card); border-radius: 15px; padding: 20px; cursor: pointer; transition: all 0.3s ease; border: 1px solid var(--border); display: block; }
        .card-pedido:hover { transform: translateY(-5px); box-shadow: var(--shadow); border-color: var(--primary); }
        .status-badge { font-size: 11px; padding: 5px 12px; border-radius: 20px; font-weight: 700; text-transform: uppercase; }
        .bg-naranja { background: #fff7ed; color: var(--accent); }
        .bg-amarillo { background: #fefce8; color: #eab308; }
        .bg-verde { background: #f0fdf4; color: #22c55e; }
        .bg-rojo { background: #fef2f2; color: #ef4444; }
        .blur-content { filter: blur(8px); pointer-events: none; transition: filter 0.3s ease; }

        /* 3. TU DISEÑO ORIGINAL DE MODAL Y RASTREO (RESTAURADO) */
        .modal-overlay-rastreo {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.4);
            display: none; justify-content: center; align-items: center;
            z-index: 10000; backdrop-filter: blur(2px);
        }
        .modal-content-rastreo {
            background: var(--bg-card); border-radius: var(--radius-xl); padding: 35px;
            width: 95%; max-width: 700px; position: relative;
            box-shadow: var(--shadow-lg);
            animation: slideUpRastreo 0.3s ease-out;
        }
        @keyframes slideUpRastreo { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .close-modal-rastreo { position: absolute; top: 20px; right: 20px; font-size: 24px; cursor: pointer; color: var(--text-light); border: none; background: none; }
        .step-container { position: relative; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; margin: 40px 0; }
        .step-line { position: absolute; top: 27px; left: 50px; right: 50px; height: 4px; background: var(--border-light); z-index: 1; border-radius: 2px; }
        .step-line-fill { height: 100%; background: var(--primary); transition: width 0.5s ease; border-radius: 2px; }
        .step-box { position: relative; z-index: 2; text-align: center; width: 80px; }
        .step-icon { width: 50px; height: 50px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto; font-size: 18px; }
        .banner-fase { background: var(--bg-primary); border-radius: 16px; padding: 15px 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; border: 1px solid var(--border-light); }
        .active-glow { box-shadow: 0 0 15px var(--primary); }
    </style>

    <div id="modalRastreo" class="modal-overlay-rastreo" onclick="if(event.target == this) cerrarRastreo()">
        <div class="modal-content-rastreo">
            <button class="close-modal-rastreo" onclick="cerrarRastreo()">&times;</button>
            <div id="detallePedidoContent"></div>
        </div>
    </div>

    <div id="rastreoApp">
        <div class="block">
            <div class="saludo">Mis Pedidos en Curso</div>
            <p style="color: var(--text-secondary);">Selecciona una tarjeta para ver el estado en tiempo real.</p>
        </div>

        <div class="grid-pedidos">
            <?php if ($todos_los_pedidos->num_rows > 0): ?>
                <?php while($p = $todos_los_pedidos->fetch_assoc()): 
                    $m3 = (float)$p['Capacidad'];
                    $litros_formateados = number_format($m3 * 1000);
                ?>
                    <div class="card-pedido" onclick='abrirRastreo(<?= json_encode($p) ?>)'>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span style="font-weight: 800; color: var(--text-primary); font-size: 18px;">#<?= htmlspecialchars($p['Folio']) ?></span>
                            <span class="status-badge <?= getStatusClass($p['Estatus']) ?>">
                                <?= htmlspecialchars($p['Estatus']) ?>
                            </span>
                        </div>
                        <div style="font-size: 14px; color: var(--text-secondary); line-height: 1.8;">
                            <div><i class="fa-solid fa-droplet" style="color: var(--secondary); width: 20px;"></i> <?= htmlspecialchars($p['Tipo_Agua']) ?></div>
                            <div><i class="fa-solid fa-box" style="color: var(--text-light); width: 20px;"></i> <?= $m3 ?> m³ (<?= $litros_formateados ?> litros)</div>
                            <div style="margin-top: 10px; font-size: 12px; border-top: 1px solid var(--border-light); padding-top: 10px;">
                                <i class="fa-solid fa-calendar" style="width: 20px;"></i> <?= date('d M, Y', strtotime($p['Fecha_Pedido'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-pedidos-container" style="grid-column: 1/-1; text-align: center; padding: 50px; border: 2px dashed var(--border); border-radius: 20px; background: var(--bg-primary);">
                    <i class="fa-solid fa-box-open" style="font-size: 48px; color: var(--text-light); margin-bottom: 15px; display: block;"></i>
                    <h3 style="color: var(--text-primary);">Actualmente no cuenta con pedidos. Una vez que realice una solicitud, podrá consultar los detalles en este apartado.</h3>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function abrirRastreo(pedido) {
        const modal = document.getElementById('modalRastreo');
        const content = document.getElementById('detallePedidoContent');
        const rastreoApp = document.getElementById('rastreoApp');

        const estatus = pedido.Estatus.toUpperCase();
        let paso = 1;
        let mensaje = "Solicitud registrada. Estamos preparando tu pedido.";
        let color = "var(--primary)";

        if (estatus === 'EN RUTA' || estatus === 'EN CAMINO') {
            paso = 2;
            mensaje = "El operador está en camino";
        } else if (estatus === 'ENTREGADO') {
            paso = 3;
            mensaje = "Entrega completada con éxito.";
            color = "#22c55e";
        }

        const m3_val = parseFloat(pedido.Capacidad);
        const litros_val = (m3_val * 1000).toLocaleString('en-US');
        const pct = paso === 1 ? '0%' : (paso === 2 ? '50%' : '100%');

        content.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px;">
                <div>
                    <span style="color: var(--text-light); font-size: 12px; font-weight: 800; text-transform: uppercase;">Folio del Pedido</span>
                    <h2 style="margin: 5px 0 0 0; color: var(--text-primary); font-size: 32px; font-weight: 800;">#${pedido.Folio}</h2>
                </div>
            </div>

            <div class="banner-fase">
                <div style="background: var(--bg-secondary); width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <i class="fa-solid ${paso === 3 ? 'fa-check' : 'fa-info'}" style="color: ${color};"></i>
                </div>
                <span style="font-size: 15px; font-weight: 600; color: var(--text-primary);">${mensaje}</span>
            </div>

            <div class="step-container">
                <div class="step-line"><div class="step-line-fill" style="width: ${pct};"></div></div>
                <div class="step-box">
                    <div class="step-icon ${paso === 1 ? 'active-glow' : ''}" style="background: ${paso >= 1 ? (paso > 1 ? '#22c55e' : 'var(--primary)') : 'var(--border-light)'}; color: white;">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <p style="margin-top: 15px; font-size: 12px; font-weight: 700; color: var(--text-secondary);">Recibido</p>
                </div>
                <div class="step-box">
                    <div class="step-icon ${paso === 2 ? 'active-glow' : ''}" style="background: ${paso >= 2 ? (paso > 2 ? '#22c55e' : 'var(--primary)') : 'var(--border-light)'}; color: ${paso >= 2 ? 'white' : 'var(--text-light)'};">
                        <i class="fa-solid fa-truck-fast"></i>
                    </div>
                    <p style="margin-top: 15px; font-size: 12px; font-weight: 700; color: var(--text-secondary);">En Camino</p>
                </div>
                <div class="step-box">
                    <div class="step-icon" style="background: ${paso >= 3 ? '#22c55e' : 'var(--border-light)'}; color: ${paso >= 3 ? 'white' : 'var(--text-light)'};">
                        <i class="fa-solid fa-house-chimney-check"></i>
                    </div>
                    <p style="margin-top: 15px; font-size: 12px; font-weight: 700; color: var(--text-secondary);">Entregado</p>
                </div>
            </div>

            <div style="background: var(--bg-primary); border-radius: 20px; padding: 25px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="background: var(--bg-secondary); width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--secondary);"><i class="fa-solid fa-droplet"></i></div>
                    <div><span style="display: block; font-size: 11px; color: var(--text-light); font-weight: 700;">TIPO DE AGUA</span><span style="font-weight: 700; color: var(--text-primary);">${pedido.Tipo_Agua}</span></div>
                </div>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="background: var(--bg-secondary); width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--text-secondary);"><i class="fa-solid fa-box"></i></div>
                    <div><span style="display: block; font-size: 11px; color: var(--text-light); font-weight: 700;">CAPACIDAD</span><span style="font-weight: 700; color: var(--text-primary);">${m3_val} m³ (${litros_val} litros)</span></div>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
        rastreoApp.classList.add('blur-content');
    }

    function cerrarRastreo() {
        document.getElementById('modalRastreo').style.display = 'none';
        document.getElementById('rastreoApp').classList.remove('blur-content');
    }
    </script>
</div>