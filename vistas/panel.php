<?php 
session_start();
require_once("../config/conexion.php");

// 1. VERIFICACIÓN DE SESIÓN
if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}
$id_cliente = $_SESSION['id_cliente'];

$seccion_activa = isset($_GET['p']) ? $_GET['p'] : 'dashboard';

// 2. SERVIR PDF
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

// 3. PROCESAR SUBIDA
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

// 4. DATOS CLIENTE
$stmt = $conn->prepare("SELECT encargado, nombre, correo, telefono, rfc, constancia FROM clientes WHERE id_cliente=?");
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$vacioEnBD = empty($cliente['constancia']);
$mostrarPopUpAviso = ($vacioEnBD && !isset($_SESSION['popup_visto']) && !isset($_GET['upload']));
if ($mostrarPopUpAviso) { $_SESSION['popup_visto'] = true; }

// 5. CONTEOS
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Panel TCS | Axentra</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { margin: 0; background: #f4f7fa; display: flex; min-height: 100vh; overflow-x: hidden; }
        .app { width: 100%; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar { height: 60px; background: #fff; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; padding: 0 25px; font-weight: 700; font-size: 20px; color: #1e293b; flex-shrink: 0; justify-content: space-between; position: sticky; top: 0; z-index: 1001; }
        .menu-toggle { display: none; background: none; border: none; font-size: 22px; cursor: pointer; color: #1e293b; }
        .layout { display: flex; flex: 1; position: relative; }
        .menu { width: 280px; background: #fff; border-right: 1px solid #e5e7eb; padding: 20px; display: flex; flex-direction: column; flex-shrink: 0; transition: transform 0.3s ease; }
        .menu-scroll { flex: 1; overflow-y: auto; }
        .menu-btn { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #e5e7eb; background: #fff; margin-bottom: 10px; cursor: pointer; text-decoration: none; color: #374151; font-weight: 600; display: block; font-size: 14px; text-align: left; transition: 0.2s; }
        .menu-btn i { margin-right: 10px; width: 18px; text-align: center; }
        .menu-btn.profile { background: #1e293b; color: #fff; border: none; }
        .menu-btn.logout { background: #fee2e2; color: #991b1b; border: none; margin-top: auto; }
        .perfil-info { display: none; margin-bottom: 20px; }
        .perfil-card-modern { background: #1e293b; border-radius: 16px; padding: 20px; color: #fff; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15); }
        .perfil-item { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); padding-bottom: 6px; }
        .perfil-item i { color: #3b82f6; width: 20px; text-align: center; }
        .perfil-item label { display: block; font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: 800; letter-spacing: 1px; margin-bottom: 2px; }
        .perfil-item span { font-size: 12px; font-weight: 500; color: #f8fafc; display: block; word-break: break-all; }
        .content { flex: 1; background: #f8fafc; padding: 30px; transition: opacity 0.3s ease; }
        .block { border-left: 5px solid #3b82f6; padding-left: 18px; margin-bottom: 30px; }
        .saludo { font-size: 36px; font-weight: 800; color: #0f172a; line-height: 1.1; }
        .sub { font-size: 15px; color: #64748b; font-weight: 600; margin-top: 4px; }
        
        .dashboard { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .dash-card { background: #fff; padding: 15px; border-radius: 18px; display: flex; align-items: center; gap: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .dash-icon { width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 18px; flex-shrink: 0; }
        .icon-totales { background: #64748b; }
        .icon-pendiente { background: #f97316; }
        .icon-ruta { background: #eab308; }
        .icon-cancelado { background: #ef4444; }
        .icon-entregado { background: #22c55e; }
        .dash-num { font-size: 22px; font-weight: 800; color: #1e293b; }
        
        .grid-graficas { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .grafica-box { background: #fff; padding: 25px; border-radius: 20px; height: 320px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .modal-overlay { position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(15, 23, 42, 0.7); display: none; justify-content: center; align-items: center; z-index: 9999; backdrop-filter: blur(4px); }
        .modal-content { background: white; width: 90%; max-width: 450px; border-radius: 24px; padding: 35px; text-align: center; }
        .btn-entendido { background: #2563eb; color: white; border: none; width: 100%; padding: 16px; border-radius: 12px; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .upload-area { border: 2px dashed #3b82f6; border-radius: 15px; padding: 30px; background: #f8fafc; cursor: pointer; }

        @media (max-width: 992px) {
            .menu-toggle { display: block; }
            .menu { position: fixed; left: 0; top: 0; bottom: 0; z-index: 1100; transform: translateX(-100%); height: 100vh; }
            .menu.open { transform: translateX(0); }
            .content { padding: 20px; }
        }

        @media (max-width: 500px) {
            .dashboard { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .dash-card { flex-direction: column; text-align: center; padding: 15px 5px; }
            .dash-icon { margin-bottom: 8px; }
            .saludo { font-size: 28px; }
        }

        /* REGLA CRITICA: Estilos para que las cards de pedido se pinten moradas */
        .cards div.activo { 
            background: #f5f3ff !important; 
            border-color: #7c3aed !important; 
            color: #7c3aed !important;
        }
        .cards div.activo i { color: #7c3aed !important; }
    </style>
</head>
<body>

<?php if ($mostrarPopUpAviso): ?>
<div class="modal-overlay" id="modalAviso" style="display: flex; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); justify-content: center; align-items: center; z-index: 9999;">
    <div class="modal-content" style="background: #ffffff; padding: 40px; border-radius: 24px; width: 90%; max-width: 450px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3); border: 1px solid rgba(124, 58, 237, 0.1); position: relative;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="font-weight: 900; color: #000000; display: flex; align-items: center; gap: 8px; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px;">
                <i class="fa-solid fa-triangle-exclamation" style="color: #f59e0b;"></i> Aviso Importante
            </span>
            <button onclick="cerrarModal('modalAviso')" style="background:none; border:none; font-size:28px; cursor:pointer; color: #000000;">&times;</button>
        </div>
        <h2 style="margin-top: 20px; color: #000000; font-size: 26px; font-weight: 800;">Estimado usuario,</h2>
        <p style="color: #000000; font-size: 16px; line-height: 1.6; margin: 20px 0;">
            Detectamos que aún no ha subido su <strong>Constancia de Situación Fiscal.</strong>
            <br><br>
            Cuenta con <strong style="color: #000000;">5 días hábiles</strong> para cargarla al sistema; de lo contrario, 
            <span style="color: #ef4444; font-weight: 800;">su cuenta será bloqueada temporalmente.</span>
        </p>
        <button class="btn-entendido" onclick="cerrarModal('modalAviso')" style="width: 100%; padding: 16px; background: linear-gradient(135deg, #7c3aed, #0ea5e9); color: white; border: none; border-radius: 14px; font-weight: 700; font-size: 16px; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);">
            <i class="fa-solid fa-check-double" style="margin-right: 8px;"></i> Entendido
        </button>
    </div>
</div>
<?php endif; ?>

<div class="modal-overlay" id="modalSubida">
    <div class="modal-content" style="max-width: 500px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <span style="font-weight: 800; font-size: 18px;"><i class="fa-solid fa-cloud-arrow-up"></i> Cargar Documento</span>
            <button class="close-x" onclick="cerrarModal('modalSubida')" style="background:none; border:none; font-size:28px; cursor:pointer;">&times;</button>
        </div>
        <form action="panel.php" method="POST" enctype="multipart/form-data" onsubmit="return validarAntesDeEnviar(event)">
            <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                <i class="fa-solid fa-file-pdf" style="font-size: 45px; color: #94a3b8; margin-bottom: 15px;"></i>
                <p id="fileNameDisplay" style="color: #64748b; font-weight: 600; font-size: 14px; margin: 0;">Haz clic para seleccionar PDF</p>
                <input type="file" name="constancia" id="fileInput" accept="application/pdf" style="display: none;" onchange="handleFileSelect(this)">
            </div>
            <button type="submit" name="subir_constancia" class="btn-entendido" style="margin-top: 25px;">Subir Constancia</button>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalErrorEnvio">
    <div class="modal-content" style="max-width: 400px; border-top: 5px solid #ef4444;">
        <i class="fa-solid fa-circle-exclamation" style="font-size: 50px; color: #ef4444; margin-bottom: 15px;"></i>
        <h3 style="margin: 0; color: #1e293b;">¡Atención!</h3>
        <p style="color: #64748b; margin: 15px 0;">Debes seleccionar un archivo antes de intentar subirlo.</p>
        <button class="btn-entendido" onclick="cerrarModal('modalErrorEnvio')" style="background: #ef4444;">Aceptar</button>
    </div>
</div>

<div class="modal-overlay" id="modalExitoSubida">
    <div class="modal-content" style="max-width: 400px; border-top: 5px solid #22c55e;">
        <i class="fa-solid fa-circle-check" style="font-size: 50px; color: #22c55e; margin-bottom: 15px;"></i>
        <h3 style="margin: 0; color: #1e293b;">¡Éxito!</h3>
        <p style="color: #64748b; margin: 15px 0;">La constancia ha sido subida correctamente.</p>
        <button class="btn-entendido" onclick="cerrarModal('modalExitoSubida')" style="background: #22c55e;">Entendido</button>
    </div>
</div>

<div class="app">
    <div class="topbar">
        <button class="menu-toggle" id="btnMenu"><i class="fa-solid fa-bars"></i></button>
        Axentra•TCS
        <div style="width: 25px;"></div>
    </div>
    
    <div class="layout">
        <div class="menu" id="sidebar">
            <div class="menu-scroll">
                <button class="menu-btn profile" id="togglePerfil"><i class="fa-solid fa-user-gear"></i> Mi Perfil</button>
                <div class="perfil-info" id="perfilInfo">
                    <div class="perfil-card-modern">
                        <div class="perfil-item"><i class="fa-solid fa-user-check"></i><div><label>NOMBRE</label><span><?=htmlspecialchars($cliente['encargado'])?></span></div></div>
                        <div class="perfil-item"><i class="fa-solid fa-building"></i><div><label>EMPRESA</label><span><?=htmlspecialchars($cliente['nombre'])?></span></div></div>
                        <div class="perfil-item"><i class="fa-solid fa-id-card"></i><div><label>RFC</label><span><?=htmlspecialchars($cliente['rfc'])?></span></div></div>
                        <div class="perfil-item"><i class="fa-solid fa-envelope"></i><div><label>CORREO</label><span><?=htmlspecialchars($cliente['correo'])?></span></div></div>
                        <div class="perfil-item"><i class="fa-solid fa-phone"></i><div><label>TELÉFONO</label><span><?=htmlspecialchars($cliente['telefono'])?></span></div></div>
                        <div class="perfil-item"><i class="fa-solid fa-file-invoice"></i>
                            <div>
                                <label>CONSTANCIA</label>
                                <span>
                                    <?= $vacioEnBD 
                                        ? '<a href="javascript:void(0)" onclick="abrirModalSubida()" style="color:#ef4444; font-weight:bold; text-decoration:none;">PENDIENTE</a>' 
                                        : '<a href="panel.php?ver_mi_constancia=1" target="_blank" style="color:#3b82f6; text-decoration:none; font-weight:bold;">VER PDF</a>' 
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="panel.php" class="menu-btn"><i class="fa-solid fa-house"></i> Dashboard</a>
                <a href="javascript:void(0)" onclick="cargarPagina('pedido.php')" class="menu-btn"><i class="fa-solid fa-plus-circle"></i> Hacer pedido</a>
                <a href="javascript:void(0)" onclick="cargarPagina('mis_pedidos.php')" class="menu-btn"><i class="fa-solid fa-boxes-packing"></i> Mis pedidos</a>
                <a href="javascript:void(0)" onclick="cargarPagina('rastrear.php')" class="menu-btn"><i class="fa-solid fa-location-dot"></i> Rastrear pedido</a>
            </div>
            <div class="logout-box">
                <a href="../acciones/logout.php" class="menu-btn logout"><i class="fa-solid fa-power-off"></i> Finalizar Sesión</a>
            </div>
        </div>

        <div class="content" id="main-content">
            <?php if ($seccion_activa == 'mis-pedidos') { include("mis_pedidos.php"); } else { ?>
                <div class="block">
                    <div class="saludo">HOLA, <?=explode(' ', htmlspecialchars($cliente['encargado']))[0]?></div>
                    <div class="sub">Gestiona tus servicios de logística aquí.</div>
                </div>
                <div class="dashboard">
                    <div class="dash-card"><div class="dash-icon icon-totales"><i class="fa-solid fa-file-invoice"></i></div><div><div class="dash-num"><?=$pedidosTotales?></div><div class="sub">Totales</div></div></div>
                    <div class="dash-card"><div class="dash-icon icon-pendiente"><i class="fa-solid fa-clock"></i></div><div><div class="dash-num"><?=$pedidosPendientes?></div><div class="sub">Pendientes</div></div></div>
                    <div class="dash-card"><div class="dash-icon icon-cancelado"><i class="fa-solid fa-circle-xmark"></i></div><div><div class="dash-num"><?=$pedidosCancelados?></div><div class="sub">Cancelados</div></div></div>
                    <div class="dash-card"><div class="dash-icon icon-entregado"><i class="fa-solid fa-circle-check"></i></div><div><div class="dash-num"><?=$pedidosEntregados?></div><div class="sub">Entregados</div></div></div>
                </div>
                <div class="grid-graficas">
                    <div class="grafica-box"><h4>Totales</h4><canvas id="graf1"></canvas></div>
                    <div class="grafica-box"><h4>Pendientes</h4><canvas id="graf2"></canvas></div>
                    <div class="grafica-box"><h4>Cancelados</h4><canvas id="graf_cancel"></canvas></div>
                    <div class="grafica-box"><h4>Entregados</h4><canvas id="graf3"></canvas></div>
                </div>
                <div class="contenedor-final" style="display:flex; justify-content: flex-end; margin-top: 20px; padding-bottom: 40px;">
                    <div class="dash-card" style="width:280px; border: 1px solid #e2e8f0;">
                        <div class="dash-icon icon-ruta"><i class="fa-solid fa-truck-fast"></i></div>
                        <div><div class="dash-num"><?=$pedidosEnRuta?></div><div class="sub">En ruta</div></div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<script>
const btnMenu = document.getElementById('btnMenu');
const sidebar = document.getElementById('sidebar');
btnMenu.onclick = () => sidebar.classList.toggle('open');

function cerrarModal(id) { document.getElementById(id).style.display = 'none'; }
function abrirModalSubida() { document.getElementById('modalSubida').style.display = 'flex'; }

function validarAntesDeEnviar(event) {
    const input = document.getElementById('fileInput');
    if (input.files.length === 0) {
        event.preventDefault();
        document.getElementById('modalErrorEnvio').style.display = 'flex';
        return false;
    }
    return true;
}

function handleFileSelect(input) {
    const display = document.getElementById('fileNameDisplay');
    if (input.files.length > 0) {
        display.innerText = "Archivo: " + input.files[0].name;
        display.style.color = "#2563eb";
    }
}

function animar(){
    const canvasTest = document.getElementById('graf1');
    if(!canvasTest) return; 
    const maxV = <?=$pedidosTotales > 0 ? $pedidosTotales : 10?>;
    const conf = (label, dato, color) => ({
        type: 'bar',
        data: { labels: [label], datasets: [{ data: [dato], backgroundColor: color, borderRadius: 8 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: maxV } } }
    });
    new Chart(document.getElementById('graf1'), conf('Totales', <?=$pedidosTotales?>, '#64748b'));
    new Chart(document.getElementById('graf2'), conf('Pendientes', <?=$pedidosPendientes?>, '#f97316'));
    new Chart(document.getElementById('graf_cancel'), conf('Cancelados', <?=$pedidosCancelados?>, '#ef4444'));
    new Chart(document.getElementById('graf3'), conf('Entregados', <?=$pedidosEntregados?>, '#22c55e'));
}

window.onload = function() { 
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('upload') === 'success') {
        document.getElementById('modalExitoSubida').style.display = 'flex';
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    setTimeout(animar, 100); 
};

// --- ESTE ES EL CODIGO QUE ARREGLA TODO ---
function cargarPagina(url) {
    if(window.innerWidth <= 992) sidebar.classList.remove('open');
    const contenedor = document.getElementById('main-content');
    contenedor.style.opacity = '0.5';
    fetch(url)
        .then(response => response.text())
        .then(html => {
            contenedor.innerHTML = html;
            contenedor.style.opacity = '1';
            window.scrollTo({top: 0, behavior: 'smooth'});
            
            // Motor de inyección de scripts: Esto hace que setCap() y validarEnvio() funcionen
            const scripts = contenedor.querySelectorAll('script');
            scripts.forEach(s => {
                const ns = document.createElement('script');
                if (s.src) {
                    ns.src = s.src;
                } else {
                    ns.text = s.text;
                }
                document.body.appendChild(ns).parentNode.removeChild(ns);
            });
        }).catch(err => { contenedor.style.opacity = '1'; });
}

document.getElementById('togglePerfil').onclick = function() {
    const p = document.getElementById('perfilInfo');
    p.style.display = (p.style.display === 'block') ? 'none' : 'block';
};
</script>
</body>
</html>