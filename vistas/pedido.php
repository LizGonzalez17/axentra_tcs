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

// Lógica de validación de pedidos activos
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
:root {
    --primary: #7c3aed;
    --primary-dark: #6d28d9;
    --secondary: #0ea5e9;
    --accent: #f59e0b;
    --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
    --bg-primary: #f8fafc;
    --bg-secondary: #ffffff;
    --text-primary: #1e293b;
    --text-secondary: #64748b;
    --border: #e2e8f0;
    --shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 24px;
}

#pedidoFull { 
    width: 100%; 
    padding: 20px 20px 40px 10px; 
    font-family: 'Inter', sans-serif;
    background-color: var(--bg-primary);
    color: var(--text-primary);
    box-sizing: border-box;
}

#pedidoFull .header-top { 
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    margin-bottom: 20px;
    gap: 10px;
}

#pedidoFull h2 { 
    font-size: clamp(20px, 5vw, 30px); /* Tamaño fluido */
    font-weight: 800; 
    display: flex; 
    align-items: center; 
    gap: 12px; 
    margin: 0;
    background: var(--gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

#pedidoFull .btn-volver {
    padding: 10px 18px; 
    border-radius: var(--radius-md); 
    border: 1px solid var(--border);
    background: var(--bg-secondary); 
    color: var(--text-secondary); 
    font-weight: 700; 
    cursor: pointer;
    display: flex; 
    align-items: center; 
    gap: 8px;
    text-decoration: none;
    transition: 0.3s;
    font-size: 13px;
    white-space: nowrap;
}
#pedidoFull .btn-volver:hover { border-color: var(--primary); color: var(--primary); }

#pedidoFull .alerta-ok { 
    font-weight: 700; 
    margin-bottom: 25px; 
    display: flex; 
    align-items: center; 
    gap: 10px; 
    color: #15803d;
    padding: 15px 20px;
    background: #f0fdf4;
    border-radius: var(--radius-md);
    border-left: 4px solid #22c55e;
}

#pedidoFull .grid { 
    display: grid; 
    grid-template-columns: 1fr 1fr; 
    gap: 30px; 
    margin-bottom: 25px; 
}

#pedidoFull label { 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    font-weight: 700; 
    margin-bottom: 10px; 
    margin-top: 15px;
    color: var(--text-primary);
    font-size: 14px;
}

#pedidoFull select, #pedidoFull input[type="time"], #pedidoFull textarea {
    width: 100%; 
    padding: 14px; 
    border-radius: var(--radius-md); 
    border: 2px solid var(--border);
    background: var(--bg-secondary); 
    font-size: 15px;
    transition: 0.3s;
    color: var(--text-primary);
    box-sizing: border-box;
}
#pedidoFull select:focus, #pedidoFull input:focus { border-color: var(--primary); outline: none; }

#pedidoFull .horario { display: flex; gap: 10px; align-items: center; }

#pedidoFull .cards { display: flex; gap: 10px; margin-top: 5px; }

#pedidoFull .cards div {
    flex: 1; padding: 12px 8px; border-radius: var(--radius-lg); border: 2px solid var(--border);
    text-align: center; cursor: pointer; background: var(--bg-secondary); font-weight: 700;
    transition: 0.3s ease;
    font-size: 12px;
}

#pedidoFull .cards div i { font-size: 20px; margin-bottom: 8px; display: block; color: #cbd5e1; }

#pedidoFull .cards div.activo { 
    background: #f5f3ff; 
    border-color: var(--primary); 
    color: var(--primary);
}
#pedidoFull .cards div.activo i { color: var(--primary); }

#pedidoFull .acciones { 
    text-align: center; 
    margin-top: 40px; 
    display: flex; 
    justify-content: center; 
    width: 100%;
}

#pedidoFull .btn-principal {
    padding: 18px 40px;
    border-radius: var(--radius-md); 
    border: none;
    background: var(--gradient); 
    color: white;
    font-weight: 800; 
    font-size: 16px; 
    cursor: pointer; 
    display: inline-flex; 
    align-items: center; 
    justify-content: center;
    gap: 12px; 
    box-shadow: 0 10px 20px -5px rgba(124, 58, 237, 0.4);
    transition: all 0.3s ease;
    width: 100%;
    max-width: 400px;
}

/* --- RESPONSIVIDAD PARA CELULARES --- */
@media (max-width: 768px) {
    #pedidoFull { padding: 10px 15px; }
    
    #pedidoFull .header-top { 
        flex-direction: column; 
        align-items: flex-start; 
        gap: 15px;
    }
    
    #pedidoFull .btn-volver { width: 100%; justify-content: center; }

    #pedidoFull .grid { 
        grid-template-columns: 1fr; /* Una sola columna en móvil */
        gap: 10px; 
    }

    #pedidoFull .cards { 
        flex-direction: column; /* Tarjetas de capacidad una debajo de otra */
    }

    #pedidoFull .cards div {
        display: flex;
        align-items: center;
        text-align: left;
        gap: 15px;
        padding: 15px;
    }

    #pedidoFull .cards div i { margin-bottom: 0; }
    
    #pedidoFull .horario {
        flex-direction: row; /* Mantener horizontal o cambiar a col si es muy estrecho */
    }
}

/* Modal y Bloqueo */
#pedidoFull .caja-bloqueo {
    border: 2px dashed var(--accent);
    background-color: #fffbeb;
    padding: 40px 20px;
    border-radius: var(--radius-xl);
    text-align: center;
}
#modalError {
    display: none; position: fixed; z-index: 10000; left: 0; top: 0;
    width: 100%; height: 100%; background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(4px); align-items: center; justify-content: center;
}
.modal-content { background: #fff; padding: 25px; border-radius: var(--radius-xl); width: 85%; max-width: 380px; text-align: center; }
</style>

<div class="header-top">
    <h2><i class="fa-solid fa-clipboard-list"></i> Nuevo Pedido</h2>
    <a href="panel.php" class="btn-volver">
        <i class="fa-solid fa-arrow-left"></i> Volver al Panel
    </a>
</div>

<hr style="border: none; border-top: 1px solid var(--border); margin: 0 0 25px 0;">

<?php if($disponibles > 0): ?>
    <div class="alerta-ok">
        <i class="fa-solid fa-circle-check"></i>
        <span>Tienes <?= $disponibles . " " . $textoSolicitud ?></span>
    </div>

    <form action="../acciones/guardar_pedido.php" method="POST" onsubmit="return validarEnvio();">
        <div class="grid">
            <div>
                <label><i class="fa-solid fa-droplet" style="color: var(--secondary)"></i> Tipo de Agua</label>
                <select name="tipo_agua" required>
                    <option value="Agua Potable">Agua Potable</option>
                    <option value="Agua Tratada">Agua Tratada</option>
                </select>

                <label><i class="fa-solid fa-clock" style="color: var(--primary)"></i> Horario de entrega sugerido</label>
                <div class="horario">
                    <input type="time" name="inicio" value="09:00">
                    <span style="font-weight: bold; color: var(--text-secondary);">→</span>
                    <input type="time" name="fin" value="18:00">
                </div>
            </div>

            <div>
                <label><i class="fa-solid fa-truck" style="color: var(--accent)"></i> Capacidad de unidad</label>
                <input type="hidden" name="capacidad" id="capacidadInput">
                <div class="cards">
                    <div onclick="setCap(this,10)">
                        <i class="fa-solid fa-truck-fast"></i>
                        <span>Rabona<br>10 m³ (10k Lts)</span>
                    </div>
                    <div onclick="setCap(this,22)">
                        <i class="fa-solid fa-truck"></i>
                        <span>Torton<br>22 m³ (22k Lts)</span>
                    </div>
                    <div onclick="setCap(this,45)">
                        <i class="fa-solid fa-truck-ramp-box"></i>
                        <span>Tráiler<br>45 m³ (45k Lts)</span>
                    </div>
                </div>
            </div>
        </div>

        <label><i class="fa-solid fa-message" style="color: var(--text-secondary)"></i> Observaciones adicionales</label>
        <textarea name="observaciones" rows="3" placeholder="Ej: Entrar por portón azul, llamar al llegar..."></textarea>

        <div class="acciones">
            <button type="submit" class="btn-principal">
                <i class="fa-solid fa-paper-plane"></i> ENVIAR SOLICITUD
            </button>
        </div>
    </form>

<?php else: ?>
    <div class="caja-bloqueo">
        <i class="fa-solid fa-lock" style="font-size: 50px; color: var(--accent); margin-bottom: 20px; display: block;"></i>
        <h3>Has alcanzado el límite de pedidos activos.</h3>
        <p>En cuanto tus solicitudes actuales sean entregadas, podrás realizar nuevos pedidos.</p>
    </div>
<?php endif; ?>

<div id="modalError">
    <div class="modal-content">
        <i class="fa-solid fa-circle-exclamation" style="font-size: 50px; color: var(--accent); margin-bottom: 20px; display: block;"></i>
        <h3 style="margin:0">¡Atención!</h3>
        <p id="mensajeModal" style="color: var(--text-secondary); margin: 15px 0;"></p>
        <button type="button" class="btn-principal" style="padding: 12px; width: 100%; justify-content: center;" onclick="cerrarModal()">Aceptar</button>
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