<?php
session_start();

// Recuperamos los datos si hubo un error previo
$datos = $_SESSION['datos_temporales'] ?? [];

// Limpiamos la sesión de datos inmediatamente. 
// Si el usuario refresca (F5), los campos aparecerán vacíos.
unset($_SESSION['datos_temporales']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Clientes | Axentra</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" rel="stylesheet" />

    <link rel="stylesheet" href="../assets/css/registro.css">

    <style>
        /* Capa superior borrosa */
        .overlay-blur {
            position: fixed; inset: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
            display: flex; justify-content: center; align-items: center;
            z-index: 10000; padding: 20px;
        }
        /* Tarjeta del mensaje de error */
        .modal-error {
            background: white; width: 100%; max-width: 400px;
            border-radius: 40px; padding: 40px; text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.4);
            animation: popIn 0.3s ease-out;
        }
        @keyframes popIn { from { transform: scale(0.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        
        .icon-red {
            width: 70px; height: 70px; border-radius: 50%; background: #fff1f2;
            color: #ef4444; border: 2px solid #fee2e2; display: flex;
            align-items: center; justify-content: center; margin: 0 auto 20px;
            font-size: 30px; font-weight: bold;
        }
        .info-box {
            background: #f8fafc; padding: 15px; border-radius: 20px;
            border: 1px solid #e2e8f0; margin-bottom: 25px;
        }
        .btn-regresar {
            width: 100%; background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white; border: none; padding: 18px; border-radius: 25px;
            font-weight: 700; cursor: pointer; text-transform: uppercase;
        }
    </style>
</head>

<body>

<?php 
// Mostrar modal solo si hay un error de duplicado en la sesión
if (isset($_SESSION['error_duplicado'])): 
    $err = $_SESSION['error_duplicado'];
    unset($_SESSION['error_duplicado']); 
?>
    <div class="overlay-blur">
        <div class="modal-error">
            
            <p style="color:#64748b; margin-bottom:20px;">Lo sentimos, no podemos craer la cuenta porque este dato ya se encuentra registrado:</p>
            <div class="info-box">
                <small style="display:block; color:#94a3b8; text-transform:uppercase; font-size:10px; font-weight:800;"><?php echo $err['tipo']; ?> detectado</small>
                <strong style="color:#1e293b; font-size:16px;"><?php echo htmlspecialchars($err['valor']); ?></strong>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="btn-regresar">Corregir datos</button>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="badge">Nuevo registro</div>
        <h1>Bienvenido</h1>
        <p>Crea tu cuenta en segundos y<br>comienza a gestionar tus pedidos</p>
        <div class="divider"></div>
    </div>

    <form action="../acciones/guardar_registro.php" method="POST" autocomplete="off">
        <div class="campo">
            <input type="text" name="nombre" placeholder="Empresa S.A. de C.V." 
                   value="<?php echo htmlspecialchars($datos['nombre'] ?? ''); ?>" required>
        </div>

        <div class="campo">
            <input type="text" name="rfc" placeholder="RFC" maxlength="13" 
                   value="<?php echo htmlspecialchars($datos['rfc'] ?? ''); ?>" required>
        </div>

        <div class="campo">
            <input type="text" name="encargado" placeholder="Nombre" 
                   value="<?php echo htmlspecialchars($datos['encargado'] ?? ''); ?>" required>
        </div>

        <div class="campo">
            <input type="email" name="correo" placeholder="Correo" 
                   value="<?php echo htmlspecialchars($datos['correo'] ?? ''); ?>" required>
        </div>

        <div class="campo">
            <input type="text" name="telefono" placeholder="Teléfono" maxlength="10"
                   inputmode="numeric" pattern="[0-9]{10}"
                   oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                   value="<?php echo htmlspecialchars($datos['telefono'] ?? ''); ?>" required>
        </div>

        <div class="campo">
            <input type="text" name="ubicacion" id="ubicacion" 
                   placeholder="Ubicación (escribe o presiona)"
                   value="<?php echo htmlspecialchars($datos['ubicacion'] ?? ''); ?>">
            <span class="icono-ubicacion material-symbols-rounded" onclick="usarUbicacion()">location_on</span>
        </div>

        <input type="hidden" name="latitud" id="latitud" value="<?php echo $datos['latitud'] ?? ''; ?>">
        <input type="hidden" name="longitud" id="longitud" value="<?php echo $datos['longitud'] ?? ''; ?>">

        <div class="campo">
            <input type="password" name="password" id="password" placeholder="Contraseña" required>
            <span class="toggle-text" id="togglePassword">Mostrar</span>
        </div>

        <button type="submit">CREAR CUENTA</button>
    </form>

    <div class="footer">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></div>
</div>

<script>
    /* MOSTRAR / OCULTAR CONTRASEÑA */
    const toggle = document.getElementById("togglePassword");
    const password = document.getElementById("password");
    toggle.addEventListener("click", () => {
        password.type = (password.type === "password") ? "text" : "password";
        toggle.textContent = (password.type === "password") ? "Ocultar" : "Mostrar";
    });

    /* GEOLOCALIZACIÓN MAPBOX */
    const latInput = document.getElementById("latitud");
    const lngInput = document.getElementById("longitud");
    function usarUbicacion(){
        const input = document.getElementById("ubicacion");
        input.value = "Obteniendo ubicación...";
        navigator.geolocation.getCurrentPosition(pos => {
            latInput.value = pos.coords.latitude;
            lngInput.value = pos.coords.longitude;
            fetch(`../acciones/obtener_direccion_mapbox.php?lat=${latInput.value}&lng=${lngInput.value}`)
                .then(r => r.json()).then(d => {
                    input.value = d.status === "OK" ? d.direccion : "Ubicación detectada";
                }).catch(() => { input.value = "Error al conectar con Mapbox"; });
        }, () => { input.value = "Error: Permiso denegado"; });
    }
</script>
</body>
</html>