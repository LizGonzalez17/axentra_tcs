<?php  
session_start();
require_once("../config/conexion.php");

if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.php");
    exit;
}

$id_cliente = $_SESSION['id_cliente'];

// Contamos pedidos activos
$sql = $conn->prepare("SELECT COUNT(*) AS total 
                       FROM pedidos 
                       WHERE cliente_id = ? 
                       AND (Estatus = 'PENDIENTE' OR Estatus = 'EN RUTA')");
$sql->bind_param("i", $id_cliente);
$sql->execute();
$result = $sql->get_result()->fetch_assoc();

$max_pedidos = 5;
$disponibles = $max_pedidos - (int)$result['total'];
$textoSolicitud = ($disponibles == 1) ? "solicitud disponible" : "solicitudes disponibles";
?>

<div id="pedidoFull">
<style>
/* ============================================================
   1. ESTILOS BASE Y UI
   ============================================================ */
#pedidoFull { 
    width: 100%; 
    padding: 30px 40px; 
    font-family: 'Segoe UI', sans-serif; 
}

#pedidoFull .header-top { 
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    margin-bottom: 10px; 
}

#pedidoFull h2 { 
    font-size: 32px; 
    font-weight: 800; 
    display: flex; 
    align-items: center; 
    gap: 10px; 
    margin: 0; 
}

#pedidoFull .btn-volver {
    padding: 10px 20px; 
    border-radius: 12px; 
    border: 2px solid #2563eb;
    background: #ffffff; 
    color: #2563eb; 
    font-weight: 700; 
    cursor: pointer;
    display: flex; 
    align-items: center; 
    gap: 8px;
    text-decoration: none;
    font-size: 14px;
}

/* Alerta de éxito (cuando hay cupo) */
#pedidoFull .alerta-ok { 
    font-weight: 700; 
    margin-bottom: 25px; 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    font-size: 16px; 
    color: #15803d;
}

/* Alerta de error (cuando NO hay cupo) */
#pedidoFull .alerta-error-top {
    color: #dc2626;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
}

/* Caja del candado (Límite alcanzado) */
#pedidoFull .caja-bloqueo {
    border: 2px dashed #fecaca;
    background-color: #fef2f2;
    padding: 60px 20px;
    border-radius: 24px;
    text-align: center;
    margin-top: 10px;
}

#pedidoFull .caja-bloqueo i {
    font-size: 50px;
    color: #ef4444;
    margin-bottom: 20px;
    display: block;
}

#pedidoFull .caja-bloqueo h3 {
    color: #991b1b;
    font-size: 22px;
    margin-bottom: 10px;
    font-weight: 800;
}

#pedidoFull .caja-bloqueo p {
    color: #b91c1c;
    font-size: 16px;
}

/* Formulario */
#pedidoFull .grid { 
    display: grid; 
    grid-template-columns: 1fr 1fr; 
    gap: 60px; 
    margin-bottom: 30px; 
}

#pedidoFull label { 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    font-weight: 700; 
    margin-bottom: 8px; 
    margin-top: 20px; 
}

#pedidoFull select, #pedidoFull input[type="time"], #pedidoFull textarea {
    width: 100%; 
    padding: 14px; 
    border-radius: 12px; 
    border: 2px solid #e2e8f0;
    background: #f8fafc; 
    font-size: 15px;
}

#pedidoFull .horario { display: flex; gap: 20px; align-items: center; }

#pedidoFull .cards { display: flex; gap: 25px; margin-top: 10px; }

#pedidoFull .cards div {
    flex: 1; padding: 25px; border-radius: 16px; border: 2px solid #e2e8f0;
    text-align: center; cursor: pointer; background: #ffffff; font-weight: 700;
    transition: 0.2s;
}

#pedidoFull .cards div i { font-size: 28px; margin-bottom: 10px; display: block; color: #2563eb; }

#pedidoFull .cards div.activo { background: #eff6ff; border-color: #2563eb; box-shadow: 0 0 0 1px #2563eb; }

#pedidoFull .acciones { text-align: center; margin-top: 40px; }

#pedidoFull .btn-principal {
    padding: 16px 60px; border-radius: 12px; border: none;
    background: linear-gradient(135deg,#2563eb,#1e40af); color: white;
    font-weight: 800; font-size: 16px; cursor: pointer; display: inline-flex; 
    align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
}

@media (max-width: 900px) {
    #pedidoFull { padding: 20px 15px; }
    #pedidoFull .grid { grid-template-columns: 1fr; gap: 0; }
    #pedidoFull .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    #pedidoFull .cards div { padding: 12px 5px; font-size: 10px; }
    #pedidoFull .header-top { flex-direction: column; gap: 15px; align-items: flex-start; }
    #pedidoFull .btn-volver { width: 100%; justify-content: center; }
}

/* MODAL */
#modalError {
    display: none; position: fixed; z-index: 9999; left: 0; top: 0;
    width: 100%; height: 100%; background: rgba(0,0,0,0.5);
    backdrop-filter: blur(4px); align-items: center; justify-content: center;
}
.modal-content { background: #fff; padding: 30px; border-radius: 20px; width: 90%; max-width: 400px; text-align: center; }
.btn-cerrar { background: #2563eb; color: #fff; border: none; padding: 12px; border-radius: 10px; width: 100%; cursor: pointer; font-weight: 700; margin-top: 20px;}
</style>

<div class="header-top">
    <h2><i class="fa-solid fa-clipboard-list"></i> Nuevo Pedido</h2>
    <a href="panel.php" class="btn-volver">
        <i class="fa-solid fa-arrow-left"></i> Volver al Panel
    </a>
</div>

<hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">

<?php if($disponibles > 0): ?>
    <div class="alerta-ok">
        <i class="fa-solid fa-circle-check"></i>
        Tienes <?= $disponibles . " " . $textoSolicitud ?>
    </div>

    <form action="../acciones/guardar_pedido.php" method="POST" onsubmit="return validarEnvio();">
        <div class="grid">
            <div>
                <label><i class="fa-solid fa-droplet"></i> Tipo de Agua</label>
                <select name="tipo_agua" required>
                    <option value="Agua Potable">Agua Potable</option>
                    <option value="Agua Tratada">Agua Tratada</option>
                </select>

                <label><i class="fa-solid fa-clock"></i> Horario de entrega</label>
                <div class="horario">
                    <input type="time" name="inicio" value="09:00">
                    <span style="font-weight: bold; color: #94a3b8;">→</span>
                    <input type="time" name="fin" value="18:00">
                </div>
            </div>

            <div>
                <label><i class="fa-solid fa-truck"></i> Seleccione capacidad de unidad</label>
                <input type="hidden" name="capacidad" id="capacidadInput">
                <div class="cards">
                    <div onclick="setCap(this,10)">
                        <i class="fa-solid fa-truck-fast"></i>
                        Rabona<br>10 m³
                    </div>
                    <div onclick="setCap(this,22)">
                        <i class="fa-solid fa-truck"></i>
                        Torton<br>22 m³
                    </div>
                    <div onclick="setCap(this,45)">
                        <i class="fa-solid fa-truck-ramp-box"></i>
                        Tráiler<br>45 m³
                    </div>
                </div>
            </div>
        </div>

        <label><i class="fa-solid fa-message"></i> Observaciones</label>
        <textarea name="observaciones" placeholder="Indique puntos de referencia o detalles adicionales..."></textarea>

        <div class="acciones">
            <button type="submit" class="btn-principal">
                <i class="fa-solid fa-paper-plane"></i> REALIZAR SOLICITUD AHORA
            </button>
        </div>
    </form>

<?php else: ?>
    <div class="alerta-error-top">
        <i class="fa-solid fa-circle-xmark"></i> Límite alcanzado
    </div>

    <div class="caja-bloqueo">
        <i class="fa-solid fa-lock"></i>
        <h3>Has alcanzado el límite máximo de pedidos activos.</h3>
        <p>En cuanto tus solicitudes actuales sean entregadas, podrás realizar nuevos pedidos.</p>
    </div>
<?php endif; ?>

<div id="modalError">
    <div class="modal-content">
        <i class="fa-solid fa-circle-exclamation" style="font-size: 50px; color: #2563eb; margin-bottom: 20px; display: block;"></i>
        <h3>¡Atención!</h3>
        <p id="mensajeModal">Selecciona una capacidad de unidad.</p>
        <button class="btn-cerrar" onclick="cerrarModal()">Aceptar</button>
    </div>
</div>

<script>
function setCap(el,val){
    document.querySelectorAll('#pedidoFull .cards div').forEach(c => c.classList.remove('activo'));
    el.classList.add('activo');
    document.getElementById('capacidadInput').value = val;
}
function mostrarModal(mensaje) {
    document.getElementById('mensajeModal').innerText = mensaje;
    document.getElementById('modalError').style.display = 'flex';
}
function cerrarModal() {
    document.getElementById('modalError').style.display = 'none';
}
function validarEnvio(){
    if(!document.getElementById('capacidadInput').value){
        mostrarModal("Por favor, elige el tamaño de la unidad antes de continuar.");
        return false;
    }
    return true;
}
</script>
</div>