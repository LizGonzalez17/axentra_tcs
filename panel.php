<?php 
session_start();
require 'conexion.php';

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}
$id_cliente = $_SESSION['id_cliente'];

// --- SERVIR PDF ---
if (isset($_GET['ver_mi_constancia'])) {
    $stmt_pdf = $conn->prepare("SELECT constancia FROM clientes WHERE id_cliente = ?");
    $stmt_pdf->bind_param("i", $id_cliente);
    $stmt_pdf->execute();
    $res_pdf = $stmt_pdf->get_result()->fetch_assoc();
    if ($res_pdf && !empty($res_pdf['constancia'])) {
        header("Content-type: application/pdf");
        echo $res_pdf['constancia'];
        exit;
    }
}

// --- PROCESAR SUBIDA ---
if (isset($_POST['subir_constancia']) && isset($_FILES['constancia'])) {
    if ($_FILES['constancia']['size'] > 0) {
        $null = NULL;
        $contenido = file_get_contents($_FILES['constancia']['tmp_name']);
        $stmt_up = $conn->prepare("UPDATE clientes SET constancia = ? WHERE id_cliente = ?");
        $stmt_up->bind_param("bi", $null, $id_cliente);
        $stmt_up->send_long_data(0, $contenido);
        if($stmt_up->execute()){
            $_SESSION['popup_visto'] = true; 
            header("Location: panel.php?upload=success");
            exit;
        }
    }
}

// --- DATOS CLIENTE ---
$stmt = $conn->prepare("SELECT encargado, nombre, correo, telefono, rfc, constancia FROM clientes WHERE id_cliente=?");
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();

$vacioEnBD = empty($cliente['constancia']);
$mostrarPopUpAviso = ($vacioEnBD && !isset($_SESSION['popup_visto']) && !isset($_GET['upload']));
if ($mostrarPopUpAviso) { $_SESSION['popup_visto'] = true; }

// --- DATOS DASHBOARD ---
$pedidosTotales = $conn->query("SELECT COUNT(*) AS total FROM pedidos WHERE cliente_id = $id_cliente")->fetch_assoc()['total'] ?? 0;
$pedidosPendientes = $conn->query("SELECT COUNT(*) AS total FROM pedidos WHERE cliente_id = $id_cliente AND Estatus='PENDIENTE'")->fetch_assoc()['total'] ?? 0;
$pedidosEnRuta = $conn->query("SELECT COUNT(*) AS total FROM pedidos WHERE cliente_id = $id_cliente AND Estatus='EN RUTA'")->fetch_assoc()['total'] ?? 0;
$pedidosCancelados = $conn->query("SELECT COUNT(*) AS total FROM pedidos WHERE cliente_id = $id_cliente AND Estatus='CANCELADO'")->fetch_assoc()['total'] ?? 0;
$pedidosEntregados = $conn->query("SELECT COUNT(*) AS total FROM pedidos WHERE cliente_id = $id_cliente AND Estatus='ENTREGADO'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel TCS | Axentra</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="panel.css">
    <style>
        .icon-ruta { background: #fef9c3; color: #a16207; }
        .grid-graficas { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 20px; }
        .contenedor-final { display: flex; justify-content: flex-end; margin-top: 100px; padding-bottom: 50px; }
        .contenedor-final .dash-card { width: 280px; border: 1px solid #e2e8f0; }

        /* Modales */
        .modal-overlay { position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(15, 23, 42, 0.7); display: none; justify-content: center; align-items: center; z-index: 9999; backdrop-filter: blur(4px); }
        .modal-content { background: white; width: 450px; border-radius: 24px; padding: 35px; position: relative; text-align: center; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; font-weight: 800; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }
        .doc-icon-circle { background: #fff7ed; width: 80px; height: 80px; border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; color: #ea580c; font-size: 40px; }
        .success-icon-circle { background: #ecfdf5; width: 80px; height: 80px; border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; color: #10b981; font-size: 40px; }
        .btn-entendido { background: #2563eb; color: white; border: none; width: 100%; padding: 16px; border-radius: 12px; font-weight: 700; cursor: pointer; font-size: 16px; transition: 0.3s; }
        .btn-success-close { background: #10b981; color: white; border: none; width: 100%; padding: 16px; border-radius: 12px; font-weight: 700; cursor: pointer; font-size: 16px; }
        .upload-area { border: 2px dashed #cbd5e1; padding: 30px; border-radius: 16px; margin-bottom: 20px; cursor: pointer; background: #f8fafc; }
        .hidden-file { display: none; }
        .close-x { background: none; border: none; font-size: 24px; cursor: pointer; color: #94a3b8; }
    </style>
</head>
<body>

<?php if ($mostrarPopUpAviso): ?>
<div class="modal-overlay" id="modalAviso" style="display: flex;">
    <div class="modal-content">
        <div class="modal-header"><span><i class="fa-solid fa-shield-halved"></i> Aviso Importante</span><button class="close-x" onclick="cerrarModal('modalAviso')">×</button></div>
        <div class="doc-icon-circle"><i class="fa-solid fa-file-invoice-dollar"></i></div>
        <h2>Estimado usuario,</h2>
        <p style="color: #64748b; margin-bottom: 20px;">Detectamos que aún no ha subido su <strong>Constancia de Situación Fiscal</strong>.</p>
        <button class="btn-entendido" onclick="cerrarModal('modalAviso')">Entendido</button>
    </div>
</div>
<?php endif; ?>

<div class="modal-overlay" id="modalSubida">
    <div class="modal-content">
        <div class="modal-header"><span><i class="fa-solid fa-cloud-arrow-up"></i> Cargar Constancia</span><button class="close-x" onclick="cerrarModal('modalSubida')">×</button></div>
        <form method="POST" enctype="multipart/form-data" id="formSubida">
            <div class="upload-area" onclick="document.getElementById('constancia').click()">
                <i class="fa-solid fa-file-pdf" style="font-size: 40px; color: #ea580c; margin-bottom: 10px;"></i>
                <p id="fileStatus" style="color: #64748b;">Haz clic para elegir PDF</p>
                <input type="file" id="constancia" name="constancia" class="hidden-file" accept=".pdf" onchange="actualizarArchivo(this)">
            </div>
            <input type="hidden" name="subir_constancia" value="1">
            <button type="button" class="btn-entendido" onclick="enviarFormulario()">Confirmar Subida</button>
        </form>
    </div>
</div>

<?php if (isset($_GET['upload']) && $_GET['upload'] == 'success'): ?>
<div class="modal-overlay" id="modalExito" style="display: flex;">
    <div class="modal-content">
        <div class="success-icon-circle"><i class="fa-solid fa-circle-check"></i></div>
        <p style="color: #64748b; margin-bottom: 25px;">Su constancia ha sido subida y guardada exitosamente.</p>
        <button class="btn-success-close" onclick="cerrarModal('modalExito')">Cerrar</button>
    </div>
</div>
<?php endif; ?>

<div class="app">
    <div class="topbar">Axentra•TCS</div>
    <div class="layout">
        <div class="menu">
            <button class="menu-btn profile" id="togglePerfil"><i class="fa-solid fa-user-gear"></i> Mi Perfil</button>
            <div class="perfil-info" id="perfilInfo">
                <div class="perfil-card-modern">
                    <div class="perfil-item"><i class="fa-solid fa-user-check"></i><div><label>NOMBRE</label><span><?=htmlspecialchars($cliente['encargado'])?></span></div></div>
                    <div class="perfil-item"><i class="fa-solid fa-building"></i><div><label>EMPRESA</label><span><?=htmlspecialchars($cliente['nombre'])?></span></div></div>
                    <div class="perfil-item"><i class="fa-solid fa-id-card"></i><div><label>RFC</label><span><?=htmlspecialchars($cliente['rfc'])?></span></div></div>
                    <div class="perfil-item"><i class="fa-solid fa-envelope"></i><div><label>CORREO</label><span><?=htmlspecialchars($cliente['correo'])?></span></div></div>
                    <div class="perfil-item"><i class="fa-solid fa-phone"></i><div><label>TELÉFONO</label><span><?=htmlspecialchars($cliente['telefono'])?></span></div></div>
                    <div class="perfil-item">
                        <i class="fa-solid fa-file-invoice"></i>
                        <div>
                            <label>CONSTANCIA DE SITUACIÓN FISCAL</label>
                            <span>
                                <?php if($vacioEnBD): ?>
                                    <a href="javascript:void(0)" onclick="abrirModal('modalSubida')" style="color:#e11d48; font-weight:800; text-decoration:none; font-size:12px;">
                                        <i class="fa-solid fa-triangle-exclamation"></i> SUBIR ARCHIVO PDF
                                    </a>
                                <?php else: ?>
                                    <a href="panel.php?ver_mi_constancia=1" target="_blank" style="color:#2563eb; font-weight:800; text-decoration:none; font-size:12px;">
                                        <i class="fa-solid fa-circle-check"></i> VER CONSTANCIA
                                    </a>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <a href="pedido.php" class="menu-btn"><i class="fa-solid fa-plus-circle"></i> Hacer pedido</a>
            <a href="mis_pedidos.php" class="menu-btn"><i class="fa-solid fa-boxes-packing"></i> Mis pedidos</a>
            <a href="rastrear.php" class="menu-btn"><i class="fa-solid fa-location-dot"></i> Rastrear pedido</a>
            <a href="logout.php" class="menu-btn logout"><i class="fa-solid fa-power-off"></i> Finalizar Sesión</a>
        </div>

        <div class="content">
            <div class="block">
                <div class="saludo">Hola, <?=explode(' ', htmlspecialchars($cliente['encargado']))[0]?></div>
                <div class="sub">Gestiona tus servicios de logística aquí.</div>
            </div>
            
            <div class="dashboard">
                <div class="dash-card"><div class="dash-icon icon-totales"><i class="fa-solid fa-file-invoice"></i></div><div><div class="dash-num"><?=$pedidosTotales?></div><div class="sub">Pedidos Totales</div></div></div>
                <div class="dash-card"><div class="dash-icon icon-pendiente"><i class="fa-solid fa-clock"></i></div><div><div class="dash-num"><?=$pedidosPendientes?></div><div class="sub">Pedidos Pendientes</div></div></div>
                <div class="dash-card"><div class="dash-icon icon-cancelado"><i class="fa-solid fa-circle-xmark"></i></div><div><div class="dash-num"><?=$pedidosCancelados?></div><div class="sub">Cancelados</div></div></div>
                <div class="dash-card"><div class="dash-icon icon-entregado"><i class="fa-solid fa-circle-check"></i></div><div><div class="dash-num"><?=$pedidosEntregados?></div><div class="sub">Entregados</div></div></div>
            </div>

            <div class="grid-graficas">
                <div class="grafica-box"><h4>Totales</h4><canvas id="graf1"></canvas></div>
                <div class="grafica-box"><h4>Pendientes</h4><canvas id="graf2"></canvas></div>
                <div class="grafica-box"><h4>Cancelados</h4><canvas id="graf_cancel"></canvas></div>
                <div class="grafica-box"><h4>Entregados</h4><canvas id="graf3"></canvas></div>
            </div>

            <div class="contenedor-final">
                <div class="dash-card"><div class="dash-icon icon-ruta"><i class="fa-solid fa-truck-fast"></i></div><div><div class="dash-num"><?=$pedidosEnRuta?></div><div class="sub">En ruta</div></div></div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('togglePerfil').onclick = function() {
    const p = document.getElementById('perfilInfo');
    p.style.display = (p.style.display === 'block') ? 'none' : 'block';
};

function abrirModal(id) { document.getElementById(id).style.display = 'flex'; }
function cerrarModal(id) { 
    document.getElementById(id).style.display = 'none';
    if(id === 'modalExito') window.history.replaceState({}, document.title, "panel.php");
}

function actualizarArchivo(input) {
    if(input.files && input.files[0]) {
        document.getElementById('fileStatus').textContent = "Seleccionado: " + input.files[0].name;
    }
}

function enviarFormulario() {
    if(!document.getElementById('constancia').files[0]) { alert("Selecciona un archivo PDF."); return; }
    document.getElementById('formSubida').submit();
}

function animar(){
    // Establecemos el valor máximo basado en los pedidos totales para igualar las escalas
    const valorMaximoEje = <?=$pedidosTotales > 0 ? $pedidosTotales : 10?>;

    const conf = (label, dato, color) => ({
        type: 'bar',
        data: { 
            labels: [label], 
            datasets: [{ 
                data: [dato], 
                backgroundColor: color, 
                borderRadius: 12, 
                barThickness: 45 
            }] 
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false, 
            plugins: { legend: { display: false } }, 
            scales: { 
                y: { 
                    beginAtZero: true,
                    max: valorMaximoEje // todas las barras se comparan contra el mismo total
                }, 
                x: { grid: { display: false } } 
            } 
        }
    });

    new Chart(document.getElementById('graf1'), conf('Totales', <?=$pedidosTotales?>, '#64748b'));
    new Chart(document.getElementById('graf2'), conf('Pendientes', <?=$pedidosPendientes?>, '#f97316'));
    new Chart(document.getElementById('graf_cancel'), conf('Cancelados', <?=$pedidosCancelados?>, '#ef4444'));
    new Chart(document.getElementById('graf3'), conf('Entregados', <?=$pedidosEntregados?>, '#22c55e'));
}
window.onload = function() { setTimeout(animar, 100); };
</script>
</body>
</html>