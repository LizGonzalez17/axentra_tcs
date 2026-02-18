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

// FILTRO POR FOLIO 
$filtro_folio = '';
$folio_busqueda = isset($_GET['folio']) ? $conn->real_escape_string($_GET['folio']) : '';
$folio_no_existe = false;
$ultimo_pedido = null;

if ($folio_busqueda !== '') {
    $check = $conn->query("SELECT COUNT(*) total FROM pedidos WHERE cliente_id = $id_cliente AND Folio LIKE '%$folio_busqueda%'");
    $existe = ($check) ? $check->fetch_assoc()['total'] : 0;

    if ($existe == 0) {
        $folio_no_existe = true;
        $u = $conn->query("SELECT * FROM pedidos WHERE cliente_id = $id_cliente ORDER BY Fecha_Pedido DESC LIMIT 1");
        if ($u && $u->num_rows > 0) $ultimo_pedido = $u->fetch_assoc();
    } else {
        $filtro_folio = " AND Folio LIKE '%$folio_busqueda%'";
    }
}

// PAGINACIÓN
$por_pagina = 12; 
$pagina = (isset($_GET['pagina']) && is_numeric($_GET['pagina'])) ? (int)$_GET['pagina'] : 1;
$pagina = max($pagina, 1);
$inicio = ($pagina - 1) * $por_pagina;

$total_q = $conn->query("SELECT COUNT(*) total FROM pedidos WHERE cliente_id = $id_cliente $filtro_folio");
$total_pedidos = ($total_q) ? $total_q->fetch_assoc()['total'] : 0;
$total_paginas = max(ceil($total_pedidos / $por_pagina), 1);

$result = $conn->query("SELECT * FROM pedidos WHERE cliente_id = $id_cliente $filtro_folio ORDER BY Fecha_Pedido DESC LIMIT $inicio, $por_pagina");
$tienePedidos = ($result && $result->num_rows > 0);
?>

<div id="misPedidosVista" style="width: 100%; font-family: 'Inter', sans-serif; box-sizing: border-box;">
    
    <?php if($folio_no_existe && $ultimo_pedido): ?>
    <div id="modalFolio" style="position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center; z-index: 9999; padding: 15px;">
        <div style="background: #fff; width: 100%; max-width: 350px; padding: 30px; border-radius: 20px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
            <i class="fa-solid fa-triangle-exclamation" style="font-size: 40px; color: #f59e0b; margin-bottom: 15px;"></i>
            <h3 style="margin: 0 0 10px 0; color: #1e293b;">Folio no encontrado</h3>
            <p style="color: #64748b; font-size: 14px;">El folio no existe en tus registros.</p>
            <div style="background: #f1f5f9; padding: 15px; border-radius: 12px; margin: 15px 0;">
                <small style="color: #94a3b8; font-weight: bold;">ÚLTIMO PEDIDO:</small>
                <div style="font-weight: 800; color: #2563eb; font-size: 18px;"><?= htmlspecialchars($ultimo_pedido['Folio']) ?></div>
            </div>
            <button onclick="document.getElementById('modalFolio').style.display='none'" style="background: #2563eb; color: #fff; border: none; padding: 12px; border-radius: 10px; font-weight: bold; width: 100%; cursor: pointer;">Entendido</button>
        </div>
    </div>
    <?php endif; ?>

    <div style="background: #2563eb; color: #fff; padding: 25px; border-radius: 20px; margin-bottom: 25px; box-shadow: 0 4px 12px rgba(37,99,235,0.2);">
        <div style="margin-bottom: 15px;">
            <h2 style="margin: 0; font-size: 24px; font-weight: 800;">Mis pedidos</h2>
            <span style="font-size: 13px; opacity: 0.8;">Gestión de servicios solicitados</span>
        </div>

        <div style="display: flex; align-items: center; gap: 10px; width: 100%;">
            <form onsubmit="event.preventDefault(); cargarPagina('mis_pedidos.php?folio=' + document.getElementById('buscadorFolio').value);" style="flex: 1; margin: 0;">
                <input type="text" id="buscadorFolio" placeholder="Buscar folio..." value="<?= htmlspecialchars($folio_busqueda) ?>" 
                       style="padding: 12px 15px; border-radius: 12px; border: none; width: 100%; outline: none; box-sizing: border-box; font-size: 14px; color: #334155;">
            </form>
            
            <a href="panel.php" style="background: rgba(255,255,255,0.2); color: #fff; height: 42px; padding: 0 15px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 8px; flex-shrink: 0; backdrop-filter: blur(5px);">
                <i class="fa-solid fa-house"></i> <span>Inicio</span>
            </a>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; width: 100%;">
        <?php if(!$tienePedidos && $folio_busqueda == ''): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 80px 20px; color: #cbd5e1;">
                <i class="fa-solid fa-box-open" style="font-size: 60px;"></i>
                <p style="margin-top: 15px; color: #64748b;">No hay pedidos registrados.</p>
            </div>
        <?php else: ?>
            <?php 
            $dataset = ($folio_no_existe && $ultimo_pedido) ? [$ultimo_pedido] : $result;
            foreach($dataset as $row): 
                $m3 = (float)$row['Capacidad'];
                $litros = number_format($m3 * 1000);
            ?>
                <div style="background: #fff; border-radius: 16px; padding: 20px; border: 1px solid #e2e8f0; position: relative; display: flex; flex-direction: column; gap: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); transition: transform 0.2s;">
                    <div style="position: absolute; left: 0; top: 20px; bottom: 20px; width: 4px; background: #2563eb; border-radius: 0 4px 4px 0;"></div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <span style="font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Folio de Servicio</span>
                        <div style="padding: 4px 10px; border-radius: 6px; font-size: 10px; font-weight: 800; background: #eff6ff; color: #1e40af; border: 1px solid #dbeafe; text-transform: uppercase;">
                            <?= htmlspecialchars($row['Estatus']) ?>
                        </div>
                    </div>

                    <div style="font-size: 20px; font-weight: 800; color: #1e293b; margin-bottom: 5px;">
                        <?= htmlspecialchars($row['Folio']) ?>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <p style="margin: 0; font-size: 14px; color: #475569;"><i class="fa-solid fa-truck" style="width: 20px; color: #2563eb;"></i> <?= $m3 ?> m³ (<?= $litros ?> Lts)</p>
                        <p style="margin: 0; font-size: 14px; color: #475569;"><i class="fa-solid fa-droplet" style="width: 20px; color: #2563eb;"></i> <?= htmlspecialchars($row['Tipo_Agua']) ?></p>
                        <p style="margin: 0; font-size: 12px; color: #94a3b8;"><i class="fa-solid fa-calendar" style="width: 20px;"></i> <?= date('d/m/Y', strtotime($row['Fecha_Pedido'])) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if($total_paginas > 1): ?>
    <div style="display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; padding: 40px 0; width: 100%;">
        <?php for($i=1; $i<=$total_paginas; $i++): ?>
            <a href="javascript:void(0)" 
               onclick="cargarPagina('mis_pedidos.php?pagina=<?= $i ?>&folio=<?= urlencode($folio_busqueda) ?>')" 
               style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; border-radius: 10px; text-decoration: none; font-weight: 700; border: 1px solid #e2e8f0; transition: 0.2s; <?= ($i==$pagina) ? 'background: #2563eb; color: #fff; border-color: #2563eb;' : 'background: #fff; color: #64748b;' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

</div>