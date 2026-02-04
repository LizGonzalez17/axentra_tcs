<?php  
session_start();
require 'conexion.php';

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

$id_cliente = $_SESSION['id_cliente'];

/* VALIDAR TOTAL DE PEDIDOS ACTIVOS */
$sql = $conn->prepare("
    SELECT COUNT(*) AS total 
    FROM pedidos 
    WHERE cliente_id = ? 
    AND (Estatus = 'PENDIENTE' OR Estatus = 'EN RUTA')
");
$sql->bind_param("i", $id_cliente);
$sql->execute();
$result = $sql->get_result()->fetch_assoc();

$pedidos_activos = (int)$result['total'];
$bloqueado = ($pedidos_activos >= 5);
$disponibles = 5 - $pedidos_activos;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nuevo pedido</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
* { box-sizing: border-box; font-family: 'Inter', sans-serif; margin: 0; padding: 0; }

body {
    background: #f1f5f9;
    color: #1f2937;
    height: 100vh;
    width: 100vw;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.page {
    width: 100%;
    height: 100vh;
    padding: 20px 60px;
    display: flex;
    flex-direction: column;
}

.content-wrapper {
    max-width: 1400px;
    margin: 0 auto;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 15px;
}

.header h2 { font-size: 28px; font-weight: 800; color: #0f172a; }

.btn-salir {
    background: #ef4444; color: #ffffff; border: none; border-radius: 12px;
    padding: 10px 24px; font-size: 14px; font-weight: 700; cursor: pointer;
    display: flex; align-items: center; gap: 8px;
}

.status-info {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 20px;
    background: <?= $bloqueado ? '#fee2e2' : '#dcfce7' ?>;
    color: <?= $bloqueado ? '#b91c1c' : '#15803d' ?>;
    align-self: flex-start;
}

.box {
    background: #ffffff;
    border-radius: 24px; 
    padding: 35px 50px; 
    border: 1px solid #e2e8f0;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    <?php if($bloqueado): ?>
        opacity: 0.6; pointer-events: none;
    <?php endif; ?>
}

.grid-main { display: grid; grid-template-columns: 1fr 1.5fr; gap: 40px; }

.capacidad-cards { display: flex; gap: 15px; margin-top: 10px; }

.card-capacidad {
    flex: 1; border: 2px solid #e2e8f0; border-radius: 18px;
    padding: 20px 10px; text-align: center; cursor: pointer; background: #fff; transition: all 0.2s ease;
}

.card-capacidad:hover { border-color: #cbd5e1; }
.card-capacidad.activa { border-color: #2563eb; background: #f0f7ff; transform: translateY(-2px); }

.card-capacidad .icon { font-size: 32px; color: #2563eb; margin-bottom: 8px; }
.card-capacidad .nombre { font-weight: 800; font-size: 15px; color: #1e293b; }
.card-capacidad .capacidad { font-size: 13px; color: #2563eb; font-weight: 600; }

#capacidadTexto {
    margin-top: 12px;
    font-size: 14px;
    font-weight: 700;
    color: #2563eb;
    min-height: 20px;
    display: flex;
    align-items: center;
    gap: 6px;
}

label { font-size: 14px; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; color: #475569; }

select, input[type="time"], textarea {
    width: 100%; padding: 14px; border-radius: 14px; border: 1px solid #cbd5e1; font-size: 15px; outline: none;
}

select:focus, input[type="time"]:focus, textarea:focus { border-color: #2563eb; ring: 2px solid #bfdbfe; }

.horario-container { display: flex; align-items: center; gap: 20px; }
.arrow-icon { color: #2563eb; font-size: 20px; }

textarea { resize: none; height: 90px; }

.actions { display: flex; justify-content: flex-end; margin-top: 20px; }

.btn-enviar {
    background: #2563eb; color: #fff; padding: 20px 80px; border: none;
    border-radius: 20px; font-size: 18px; font-weight: 800; cursor: pointer;
    box-shadow: 0 10px 20px rgba(37,99,235,0.2); transition: 0.2s;
}

.btn-enviar:hover { background: #1d4ed8; transform: translateY(-2px); }
.btn-enviar:disabled { background: #94a3b8; cursor: not-allowed; transform: none; box-shadow: none; }

#modalCapacidad {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.7);
    display: none; align-items: center; justify-content: center; z-index: 99;
}
</style>
</head>

<body>

<div class="page">
    <div class="content-wrapper">

        <div class="header">
            <h2>Nuevo pedido</h2>
            <button class="btn-salir" onclick="window.location.href='panel.php'">
                <i class="fa-solid fa-arrow-left"></i> Salir
            </button>
        </div>

        <div class="status-info">
            <i class="fa-solid <?= $bloqueado ? 'fa-lock' : 'fa-circle-check' ?>"></i>
            <?= $bloqueado ? "Máximo de pedidos alcanzado" : "Tienes $disponibles solicitudes disponibles" ?>
        </div>

        <form action="guardar_pedido.php" method="POST" onsubmit="return validarEnvio();" style="display:contents;">

            <div class="box">
                <div class="grid-main">
                    <div>
                        <label><i class="fa-solid fa-droplet"></i> Tipo de agua requerida</label>
                        <select name="tipo_agua" required>
                            <option value="">Seleccionar tipo...</option>
                            <option value="Potable">Agua Potable</option>
                            <option value="Tratada">Agua Tratada</option>
                        </select>
                    </div>

                    <div>
                        <label><i class="fa-solid fa-truck"></i> Seleccionar Capacidad de Unidad</label>
                        <input type="hidden" name="capacidad" id="input_capacidad">
                        
                        <div class="capacidad-cards">
                            <div class="card-capacidad" onclick="seleccionarCapacidad(this, 10, 'Rabona')">
                                <div class="icon"><i class="fa-solid fa-truck-fast"></i></div>
                                <div class="nombre">Rabona</div>
                                <div class="capacidad">10 m³</div>
                            </div>
                            <div class="card-capacidad" onclick="seleccionarCapacidad(this, 22, 'Torton')">
                                <div class="icon"><i class="fa-solid fa-truck"></i></div>
                                <div class="nombre">Torton</div>
                                <div class="capacidad">22 m³</div>
                            </div>
                            <div class="card-capacidad" onclick="seleccionarCapacidad(this, 45, 'Trailer')">
                                <div class="icon"><i class="fa-solid fa-trailer"></i></div>
                                <div class="nombre">Tráiler</div>
                                <div class="capacidad">45 m³</div>
                            </div>
                        </div>
                        
                        <div id="capacidadTexto"></div>
                    </div>
                </div>

                <div>
                    <label><i class="fa-solid fa-clock"></i> Horario preferente de recepción</label>
                    <div class="horario-container">
                        <div style="flex:1">
                            <input type="time" name="inicio" value="09:00" required>
                        </div>
                        <div class="arrow-icon"><i class="fa-solid fa-arrow-right"></i></div>
                        <div style="flex:1">
                            <input type="time" name="fin" value="18:00" required>
                        </div>
                    </div>
                </div>

                <div>
                    <label><i class="fa-solid fa-comment-dots"></i> Observaciones o instrucciones de entrega</label>
                    <textarea name="observaciones" placeholder="Ej: Dejar recibo en caseta o entrar por portón secundario..."></textarea>
                </div>

                <div class="actions">
                    <button type="submit" class="btn-enviar" <?= $bloqueado ? 'disabled' : '' ?>>
                        <?= $bloqueado ? 'Límite alcanzado' : 'Realizar pedido' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="modalCapacidad">
    <div style="background:#fff; padding:30px; border-radius:20px; text-align:center; max-width:400px;">
        <i class="fa-solid fa-circle-exclamation" style="font-size:40px; color:#2563eb; margin-bottom:15px;"></i>
        <h3 style="margin-bottom:10px;">Falta información</h3>
        <p style="color:#64748b;">Por favor, selecciona una capacidad antes de continuar.</p>
        <button onclick="cerrarModal()" style="margin-top:20px; background:#2563eb; color:#fff; border:none; padding:12px 30px; border-radius:10px; cursor:pointer; font-weight:700;">Entendido</button>
    </div>
</div>

<script>
function seleccionarCapacidad(elemento, valor, nombre) {
    // Quitar clase activa de todos
    document.querySelectorAll('.card-capacidad').forEach(card => card.classList.remove('activa'));
    
    // Agregar a la seleccionada
    elemento.classList.add('activa');
    
    // Guardar valor en el input hidden
    document.getElementById('input_capacidad').value = valor;
    
    // Mostrar el texto de confirmación que pediste
    const textoDiv = document.getElementById('capacidadTexto');
    textoDiv.innerHTML = `<i class="fa-solid fa-check-circle"></i> Seleccionaste: <strong>${nombre} (${valor} m³)</strong>`;
}

function validarEnvio() {
    const cap = document.getElementById('input_capacidad').value;
    if (!cap) {
        document.getElementById('modalCapacidad').style.display = 'flex';
        return false;
    }
    return true;
}

function cerrarModal() {
    document.getElementById('modalCapacidad').style.display = 'none';
}
</script>

</body>
</html>