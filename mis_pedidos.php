<?php 
session_start();
require 'conexion.php';

// Verificación de sesión
if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

$id_cliente = $_SESSION['id_cliente'];

/* ======================
   FILTRO POR FOLIO
====================== */
$filtro_folio = '';
$folio_busqueda = '';
$folio_no_existe = false;
$ultimo_pedido = null;

// Corregimos el acceso a $_GET para evitar Warnings si no existe el parámetro
if (isset($_GET['folio']) && $_GET['folio'] !== '') {
    $folio_busqueda = $conn->real_escape_string($_GET['folio']);

    $check = $conn->query("
        SELECT COUNT(*) total 
        FROM pedidos 
        WHERE cliente_id = $id_cliente 
        AND Folio LIKE '%$folio_busqueda%'
    ");
    
    $existe = ($check) ? $check->fetch_assoc()['total'] : 0;

    if ($existe == 0) {
        $folio_no_existe = true;
        $u = $conn->query("
            SELECT * FROM pedidos 
            WHERE cliente_id = $id_cliente 
            ORDER BY Fecha_Pedido DESC 
            LIMIT 1
        ");
        if ($u && $u->num_rows > 0) {
            $ultimo_pedido = $u->fetch_assoc();
        }
    } else {
        $filtro_folio = " AND Folio LIKE '%$folio_busqueda%'";
    }
}

/* ======================
   PAGINACIÓN (Sin errores de $_GET)
====================== */
$por_pagina = 12; 
// Validación robusta de la variable de página
$pagina = (isset($_GET['pagina']) && is_numeric($_GET['pagina'])) ? (int)$_GET['pagina'] : 1;
$pagina = max($pagina, 1);
$inicio = ($pagina - 1) * $por_pagina;

// Cálculo de total de páginas
$total_q = $conn->query("SELECT COUNT(*) total FROM pedidos WHERE cliente_id = $id_cliente $filtro_folio");
$total_pedidos = ($total_q) ? $total_q->fetch_assoc()['total'] : 0;
$total_paginas = ceil($total_pedidos / $por_pagina);
$total_paginas = max($total_paginas, 1);

// Consulta principal
$result = $conn->query("
    SELECT * FROM pedidos 
    WHERE cliente_id = $id_cliente $filtro_folio
    ORDER BY Fecha_Pedido DESC
    LIMIT $inicio, $por_pagina
");

$tienePedidos = ($result && $result->num_rows > 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis pedidos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }

        body {
            background: #f8fafc;
            height: 100vh;
            width: 100vw;
            overflow: hidden; /* Evita el scroll global */
            display: flex;
            flex-direction: column;
            padding: 20px 40px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        /* Banner */
        .banner {
            background: #2563eb;
            color: #ffffff;
            padding: 18px 30px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(37,99,235,0.15);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        .banner-info h2 { font-size: 24px; font-weight: 800; }
        .banner-info span { font-size: 13px; opacity: 0.8; }

        .banner-actions { display: flex; align-items: center; gap: 15px; }

        /* Buscador */
        .search { position: relative; }
        .search input {
            width: 280px; height: 42px; padding: 0 15px 0 45px;
            border-radius: 12px; border: none; font-size: 14px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05); outline: none;
        }
        .search::before {
            content: "\f002"; font-family: "Font Awesome 6 Free"; font-weight: 900;
            position: absolute; left: 18px; top: 50%; transform: translateY(-50%);
            color: #94a3b8;
        }

        .btn-panel {
            background: #ef4444; color: #fff; padding: 0 20px; height: 42px;
            border-radius: 12px; display: flex; align-items: center; gap: 8px;
            text-decoration: none; font-weight: 700; font-size: 14px;
        }

        /* pedidos (4 Columnas) */
        .cards-wrapper { flex-grow: 1; overflow: hidden; }
        
        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            padding: 5px;
        }

        .pedido {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px;
            border: 2px solid #e2e8f0;
            position: relative;
            transition: all 0.2s ease;
        }
        .pedido:hover { border-color: #2563eb; transform: translateY(-3px); }

        /* Indicador lateral */
        .pedido::before {
            content: ''; position: absolute; left: 0; top: 20px; bottom: 20px;
            width: 4px; background: #2563eb; border-radius: 0 4px 4px 0;
        }

        .pedido p { margin: 6px 0; font-size: 14px; display: flex; align-items: center; gap: 10px; color: #334155; }
        .pedido p i { color: #2563eb; width: 18px; font-size: 16px; }
        .pedido strong { color: #1e293b; font-weight: 600; }

        /* Badge de Estatus */
        .status-badge {
            margin-top: 12px; padding: 5px 12px; border-radius: 8px;
            font-size: 11px; font-weight: 800; display: inline-block;
            background: #eff6ff; color: #1e40af; border: 1px solid #dbeafe;
            text-transform: uppercase;
        }

        /* Paginación */
        .paginacion {
            display: flex; justify-content: center; gap: 8px;
            padding: 25px 0; flex-shrink: 0;
        }
        .paginacion a {
            width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;
            border-radius: 10px; background: #fff; color: #2563eb;
            text-decoration: none; font-weight: 700; border: 1px solid #e2e8f0;
        }
        .paginacion a.activa { background: #2563eb; color: #fff; border-color: #2563eb; }

        /* Modal para error de folio */
        .modal {
            position: fixed; inset: 0; background: rgba(15,23,42,0.6);
            display: flex; align-items: center; justify-content: center; z-index: 1000;
        }
        .modal-content {
            background: #fff; width: 380px; border-radius: 20px; padding: 30px; text-align: center;
        }
        .modal-content h3 { color: #1e293b; margin-bottom: 10px; }
        .modal-content button {
            background: #2563eb; color: #fff; border: none; padding: 10px 25px;
            border-radius: 10px; font-weight: 700; cursor: pointer; margin-top: 20px;
        }
    </style>
</head>
<body>

<?php if($folio_no_existe && $ultimo_pedido): ?>
<div class="modal" id="modalFolio">
    <div class="modal-content">
        <i class="fa-solid fa-triangle-exclamation" style="font-size: 40px; color: #f59e0b;"></i>
        <h3>Folio no encontrado</h3>
        <p style="color: #64748b; font-size: 14px;">Ese folio no existe en tus registros.</p>
        <div style="background: #f1f5f9; padding: 15px; border-radius: 12px; margin-top: 15px;">
            <small>ÚLTIMO PEDIDO REALIZADO:</small>
            <div style="font-weight: 800; color: #2563eb; font-size: 18px;"><?= htmlspecialchars($ultimo_pedido['Folio']) ?></div>
        </div>
        <button onclick="cerrarModal()">Entendido</button>
    </div>
</div>
<?php endif; ?>

<div class="container">

    <div class="banner">
        <div class="banner-info">
            <h2>Mis pedidos</h2>
            <span>Gestión de servicios solicitados</span>
        </div>

        <div class="banner-actions">
            <form class="search" method="GET">
                <input type="text" id="buscadorFolio" name="folio" placeholder="Buscar por folio..." value="<?= htmlspecialchars($folio_busqueda) ?>">
            </form>
            <a href="panel.php" class="btn-panel"><i class="fa-solid fa-house"></i> Panel</a>
        </div>
    </div>

    <div class="cards-wrapper">
        <div class="cards">
            <?php if(!$tienePedidos && $folio_busqueda == ''): ?>
                <div style="grid-column: span 4; text-align: center; padding: 80px;">
                    <i class="fa-solid fa-box-open" style="font-size: 60px; color: #cbd5e1;"></i>
                    <p style="margin-top: 20px; color: #64748b;">No hay pedidos registrados en tu historial.</p>
                    <a href="pedido.php" style="color: #2563eb; font-weight: 700; text-decoration: none; margin-top: 10px; display: block;">Solicitar servicio ahora</a>
                </div>
            <?php else: ?>
                <?php 
                // Si buscó un folio que no existe, mostramos el último pedido destacado
                $dataset = ($folio_no_existe && $ultimo_pedido) ? [$ultimo_pedido] : $result;
                foreach($dataset as $row): 
                ?>
                    <div class="pedido">
                        <p class="folio-row"><i class="fa-solid fa-hashtag"></i><strong>Folio:</strong> <?= htmlspecialchars($row['Folio']) ?></p>
                        <p><i class="fa-solid fa-truck"></i><strong>Capacidad:</strong> <?= htmlspecialchars($row['Capacidad']) ?> m³</p>
                        <p><i class="fa-solid fa-droplet"></i><strong>Tipo:</strong> <?= htmlspecialchars($row['Tipo_Agua']) ?></p>
                        <div class="status-badge"><?= htmlspecialchars($row['Estatus']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if($total_paginas > 1): ?>
    <div class="paginacion">
        <?php if($pagina > 1): ?>
            <a href="?pagina=<?= $pagina-1 ?>&folio=<?= urlencode($folio_busqueda) ?>"><i class="fa-solid fa-chevron-left"></i></a>
        <?php endif; ?>

        <?php for($i=1; $i<=$total_paginas; $i++): ?>
            <a href="?pagina=<?= $i ?>&folio=<?= urlencode($folio_busqueda) ?>" class="<?= ($i==$pagina)?'activa':'' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if($pagina < $total_paginas): ?>
            <a href="?pagina=<?= $pagina+1 ?>&folio=<?= urlencode($folio_busqueda) ?>"><i class="fa-solid fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<script>
function cerrarModal(){
    const m = document.getElementById('modalFolio');
    if(m) m.style.display='none';
}

// Filtro rápido en el navegador
document.getElementById('buscadorFolio').addEventListener('input', function () {
    const texto = this.value.toLowerCase();
    document.querySelectorAll('.pedido').forEach(p => {
        const folioTxt = p.querySelector('.folio-row').innerText.toLowerCase();
        p.style.display = folioTxt.includes(texto) ? '' : 'none';
    });
});
</script>

</body>
</html>