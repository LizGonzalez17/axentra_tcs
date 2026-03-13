<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once("../config/conexion.php");

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

$id_cliente = $_SESSION['id_cliente'];
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] == 1;

// --- FILTRO POR FOLIO (LÓGICA DUAL: RELACIONADOS AL ESCRIBIR / ESTRICTO AL DAR ENTER) ---
$filtro_folio = '';
$folio_busqueda = isset($_GET['folio']) ? $conn->real_escape_string($_GET['folio']) : '';
$es_estricto = isset($_GET['estricto']) && $_GET['estricto'] == 1;
$folio_no_existe = false;
$ultimo_pedido_folio = "";

if ($folio_busqueda !== '') {
    if ($es_estricto) {
        // Validación EXACTA para el ENTER
        $condicion_sql = " AND CONCAT('PED-2026-', LPAD(SUBSTRING_INDEX(Folio, '-', -1), 4, '0')) = '$folio_busqueda'";
    } else {
        // Validación PARCIAL para el autocompletado (mientras escribe)
        $condicion_sql = " AND (Folio LIKE '%$folio_busqueda%' OR CONCAT('PED-2026-', LPAD(SUBSTRING_INDEX(Folio, '-', -1), 4, '0')) LIKE '%$folio_busqueda%')";
    }
    
    $check = $conn->query("SELECT COUNT(*) total FROM pedidos WHERE cliente_id = $id_cliente $condicion_sql");
    $existe = ($check) ? $check->fetch_assoc()['total'] : 0;

    if ($existe == 0 && $es_estricto) {
        $folio_no_existe = true;
        $u = $conn->query("SELECT Folio FROM pedidos WHERE cliente_id = $id_cliente ORDER BY Fecha_Pedido DESC LIMIT 1");
        if ($u && $u->num_rows > 0) {
            $res_u = $u->fetch_assoc();
            $p = explode('-', $res_u['Folio']);
            $ultimo_pedido_folio = (count($p) == 3) ? $p[0].'-'.$p[1].'-'.str_pad($p[2], 4, "0", STR_PAD_LEFT) : $res_u['Folio'];
        }
        $filtro_folio = " AND 1=0 "; 
    } else {
        $filtro_folio = $condicion_sql;
    }
}

// PAGINACIÓN FIJA 4x2
$por_pagina = 8; 
$pagina = (isset($_GET['pagina']) && is_numeric($_GET['pagina'])) ? (int)$_GET['pagina'] : 1;
$pagina = max($pagina, 1);
$inicio = ($pagina - 1) * $por_pagina;

$total_q = $conn->query("SELECT COUNT(*) total FROM pedidos WHERE cliente_id = $id_cliente $filtro_folio");
$total_pedidos = ($total_q) ? $total_q->fetch_assoc()['total'] : 0;
$total_paginas = max(ceil($total_pedidos / $por_pagina), 1);

$result = $conn->query("SELECT * FROM pedidos WHERE cliente_id = $id_cliente $filtro_folio ORDER BY Fecha_Pedido DESC LIMIT $inicio, $por_pagina");
$tienePedidos = ($result && $result->num_rows > 0);

if ($is_ajax) {
    if ($folio_no_existe) {
        header('X-Folio-Status: error');
        header('X-Ultimo-Folio: ' . $ultimo_pedido_folio);
    }
    ob_start();
    include_grid_content($tienePedidos, $result, $total_paginas, $pagina, $folio_busqueda);
    echo ob_get_clean();
    exit;
}

function include_grid_content($tienePedidos, $result, $total_paginas, $pagina, $folio_busqueda) {
    ?>
    <div class="grid-4x2">
        <?php if($tienePedidos): ?>
            <?php foreach($result as $row): 
                $m3 = (float)$row['Capacidad'];
                $status_clean = strtoupper(trim($row['Estatus']));
                $color_status = '#f59e0b';
                if ($status_clean == 'ENTREGADO') $color_status = '#10b981';
                if ($status_clean == 'CANCELADO') $color_status = '#ef4444';

                $folio_raw = $row['Folio']; 
                $partes = explode('-', $folio_raw);
                $folio_formateado = (count($partes) == 3) ? $partes[0].'-'.$partes[1].'-'.str_pad($partes[2], 4, "0", STR_PAD_LEFT) : $folio_raw;
            ?>
                <div class="card-pedido-custom">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <span style="font-size: 10px; font-weight: 800; color: #94a3b8; letter-spacing: 0.5px;">FOLIO SERVICIO</span>
                            <div style="font-size: 10px; font-weight: 700; color: <?= $color_status ?>; display: flex; align-items: center; gap: 5px;">
                                <span class="status-dot" style="background-color: <?= $color_status ?>;"></span>
                                <?= htmlspecialchars($row['Estatus']) ?>
                            </div>
                        </div>
                        <div style="font-size: 20px; font-weight: 800; color: #1e293b; margin-bottom: 12px;">
                            <?= htmlspecialchars($folio_formateado) ?>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: #64748b;">
                                <i class="fa-solid fa-truck-moving" style="color: #8b5cf6; width: 16px;"></i>
                                <span><b><?= $m3 ?> m³</b> (<?= number_format($m3 * 1000) ?> L)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: #64748b;">
                                <i class="fa-solid fa-faucet-drip" style="color: #0ea5e9; width: 16px;"></i>
                                <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 150px;">
                                    <?= htmlspecialchars($row['Tipo_Agua']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                        <span style="font-size: 11px; color: #94a3b8; font-weight: 600;">
                            <i class="fa-regular fa-calendar-days"></i> <?= date('d/m/Y', strtotime($row['Fecha_Pedido'])) ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: span 4; text-align: center; padding: 60px 0; color: #94a3b8;">
                <i class="fa-solid fa-folder-open" style="font-size: 50px; opacity: 0.5; margin-bottom: 15px;"></i>
                <p>No se encontraron resultados para "<?= htmlspecialchars($folio_busqueda) ?>"</p>
            </div>
        <?php endif; ?>
    </div>

    <?php if($total_paginas > 1): ?>
    <div style="display: flex; justify-content: center; margin-top: 25px;">
        <div style="display: flex; gap: 8px; background: #fff; padding: 6px; border-radius: 12px; border: 1px solid #e2e8f0; align-items: center;">
            <?php 
            $rango = 3; 
            $bloqueActual = ceil($pagina / $rango);
            $inicioBloque = (($bloqueActual - 1) * $rango) + 1;
            $finBloque = min($inicioBloque + ($rango - 1), $total_paginas);
            ?>
            <a href="javascript:void(0)" onclick="buscarFolio(<?= max(1, $pagina - 1) ?>, false)" style="width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 8px; color: #64748b; text-decoration: none; <?= ($pagina <= 1) ? 'opacity: 0.3; pointer-events: none;' : '' ?>"><i class="fa-solid fa-chevron-left"></i></a>
            
            <?php for($i = $inicioBloque; $i <= $finBloque; $i++): ?>
                <a href="javascript:void(0)" onclick="buscarFolio(<?= $i ?>, false)" style="width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 700; <?= ($i == $pagina) ? 'background: #7c3aed; color: #fff;' : 'color: #64748b;' ?>"><?= $i ?></a>
            <?php endfor; ?>
            
            <a href="javascript:void(0)" onclick="buscarFolio(<?= min($total_paginas, $pagina + 1) ?>, false)" style="width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 8px; color: #64748b; text-decoration: none; <?= ($pagina >= $total_paginas) ? 'opacity: 0.3; pointer-events: none;' : '' ?>"><i class="fa-solid fa-chevron-right"></i></a>
        </div>
    </div>
    <?php endif; 
} ?>

<style>
    #misPedidosVista { width: 100%; font-family: 'Inter', sans-serif; background: #f8fafc; padding: 0px 15px 30px 5px; box-sizing: border-box; }
    .header-banner-pedidos { background: linear-gradient(135deg, #7c3aed, #0ea5e9); color: white; padding: 20px; border-radius: 12px; margin-top: 0px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; }
    .grid-4x2 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; width: 100%; }
    .card-pedido-custom { background: #ffffff; border-radius: 12px; padding: 15px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.1); transition: all 0.3s ease; display: flex; flex-direction: column; justify-content: space-between; min-height: 160px; }
    .card-pedido-custom:hover { transform: translateY(-5px); border-color: #7c3aed; box-shadow: 0 10px 20px -5px rgba(124, 58, 237, 0.2); }
    .status-dot { height: 8px; width: 8px; border-radius: 50%; display: inline-block; }
    @media (max-width: 1200px) { .grid-4x2 { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .grid-4x2 { grid-template-columns: 1fr; } }

    .modal-error { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); align-items: center; justify-content: center; }
    .modal-content { background: white; padding: 30px; border-radius: 20px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2); }
    .btn-close-modal { margin-top: 20px; background: #7c3aed; color: white; border: none; padding: 12px 25px; border-radius: 10px; font-weight: 700; cursor: pointer; width: 100%; }
</style>

<div id="modalErrorFolio" class="modal-error" onclick="cerrarModalAfuera(event)">
    <div class="modal-content" onclick="event.stopPropagation()">
        <i class="fa-solid fa-circle-xmark" style="font-size: 50px; color: #ef4444; margin-bottom: 15px;"></i>
        <h3 style="margin: 0; color: #1e293b; font-size: 20px; font-weight: 800;">¡Folio no encontrado!</h3>
        <p id="modalMsg" style="color: #64748b; margin: 15px 0; font-size: 14px; line-height: 1.5;"></p>
        <button type="button" class="btn-close-modal" onclick="cerrarModalManual()">ENTENDIDO</button>
    </div>
</div>

<div id="misPedidosVista">
    <div class="header-banner-pedidos">
        <div>
            <h2 style="margin: 0; font-size: 20px; font-weight: 800;">Mis Pedidos</h2>
            <p style="margin: 2px 0 0 0; opacity: 0.9; font-size: 12px;">Gestión de servicios</p>
        </div>
        <div style="display: flex; gap: 12px;">
            <div style="position: relative;">
                <input type="text" id="buscadorFolio" placeholder="Buscar folio..." 
                       onkeyup="manejarBusqueda(event)" 
                       style="padding: 10px 15px; border-radius: 10px; border: none; width: 180px; font-size: 13px; color: #1e293b; outline: none;">
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; right: 12px; top: 12px; color: #94a3b8; font-size: 12px;"></i>
            </div>
            <a href="panel.php" style="background: rgba(255,255,255,0.2); color: #fff; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; border: 1px solid rgba(255,255,255,0.3);"><i class="fa-solid fa-house"></i></a>
        </div>
    </div>

    <div id="contenedorPedidos">
        <?php include_grid_content($tienePedidos, $result, $total_paginas, $pagina, $folio_busqueda); ?>
    </div>
</div>

<script>
let modalVisible = false;
let timeoutRelacionados = null;

function manejarBusqueda(event) {
    const esEnter = (event.key === 'Enter');
    if (esEnter) {
        buscarFolio(1, true);
    } else {
        clearTimeout(timeoutRelacionados);
        timeoutRelacionados = setTimeout(() => {
            buscarFolio(1, false);
        }, 300);
    }
}

function buscarFolio(pagina, esEstricto) {
    const query = document.getElementById('buscadorFolio').value.trim();
    const url = `mis_pedidos.php?ajax=1&pagina=${pagina}&folio=${encodeURIComponent(query)}${esEstricto ? '&estricto=1' : ''}`;

    fetch(url)
        .then(response => {
            const status = response.headers.get('X-Folio-Status');
            const ultimo = response.headers.get('X-Ultimo-Folio');
            if (esEstricto && status === 'error' && !modalVisible && query !== "") {
                abrirModal(query, ultimo);
            }
            return response.text();
        })
        .then(html => {
            document.getElementById('contenedorPedidos').innerHTML = html;
        });
}

function abrirModal(folio, ultimo) {
    modalVisible = true;
    // Agregamos <br> después de los dos puntos y un estilo de bloque al folio
    const msg = `El folio <b>${folio}</b> no existe.<br><br> 
                 Tu último pedido es:<br>
                 <b style="color:#7c3aed; display: block; margin-top: 5px; font-size: 18px;">${ultimo}</b>`;
    
    document.getElementById('modalMsg').innerHTML = msg;
    document.getElementById('modalErrorFolio').style.display = 'flex';
}

function cerrarModalManual() {
    document.getElementById('modalErrorFolio').style.display = 'none';
    modalVisible = false;
    document.getElementById('buscadorFolio').value = '';
    // Recargar todo al cerrar
    buscarFolio(1, false);
}

function cerrarModalAfuera(event) {
    if (event.target === document.getElementById('modalErrorFolio')) {
        cerrarModalManual();
    }
}
</script>