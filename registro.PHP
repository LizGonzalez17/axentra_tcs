<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registro de Clientes</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" rel="stylesheet" />

<style>
*{
    box-sizing:border-box;
    font-family:'Inter',sans-serif;
    margin:0;
    padding:0;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:
        radial-gradient(circle at top,#1e3a8a 0%,transparent 45%),
        linear-gradient(180deg,#0f172a,#020617);
}

.card{
    width:100%;
    max-width:400px;
    background:#ffffff;
    border-radius:30px;
    padding:40px 28px;
    box-shadow:0 30px 80px rgba(0,0,0,.45);
    position:relative;
    overflow:hidden;
}

/* 🔴 SOLO ESTO SE AGREGÓ: QUITAR OJO DEL NAVEGADOR */
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear{
    display:none;
}

input[type="password"]::-webkit-credentials-auto-fill-button{
    display:none !important;
}

/* HEADER */
.card-header{
    text-align:center;
    margin-bottom:34px;
}

.badge{
    display:inline-block;
    padding:6px 14px;
    font-size:12px;
    font-weight:700;
    color:#1e3a8a;
    background:#e0e7ff;
    border-radius:999px;
    margin-bottom:14px;
}

.card-header h1{
    font-size:34px;
    font-weight:900;
    background:linear-gradient(90deg,#2563eb,#1d4ed8,#60a5fa);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
}

.card-header p{
    font-size:14px;
    color:#64748b;
    margin-top:10px;
}

.divider{
    width:70px;
    height:5px;
    background:linear-gradient(90deg,#2563eb,#60a5fa);
    border-radius:999px;
    margin:18px auto 0;
}

/* CAMPOS */
.campo{
    position:relative;
    margin-bottom:18px;
}

.campo input{
    width:100%;
    background:#f8fafc;
    border:none;
    border-radius:999px;
    padding:15px 44px 15px 20px;
    font-size:14px;
    color:#0f172a;
    box-shadow:0 8px 18px rgba(0,0,0,.08);
}

/* MOSTRAR / OCULTAR TEXTO */
.toggle-text{
    position:absolute;
    right:18px;
    top:50%;
    transform:translateY(-50%);
    font-size:13px;
    font-weight:700;
    color:#2563eb;
    cursor:pointer;
    user-select:none;
}

/* ICONO UBICACIÓN */
.icono-ubicacion{
    position:absolute;
    right:16px;
    top:50%;
    transform:translateY(-50%);
    cursor:pointer;
    display:flex;
    align-items:center;
}

.material-symbols-rounded{
    font-variation-settings:
        'FILL' 1,
        'wght' 500,
        'GRAD' 0,
        'opsz' 24;
    font-size:18px;
    color:#2563eb;
    user-select:none;
}

/* BOTÓN */
button{
    width:100%;
    margin-top:20px;
    border:none;
    border-radius:999px;
    padding:16px;
    font-size:15px;
    font-weight:800;
    color:#fff;
    cursor:pointer;
    background:linear-gradient(90deg,#2563eb,#1d4ed8);
    box-shadow:0 14px 30px rgba(37,99,235,.55);
}

/* FOOTER */
.footer{
    text-align:center;
    margin-top:22px;
    font-size:13px;
    color:#94a3b8;
}

.footer a{
    color:#2563eb;
    font-weight:700;
    text-decoration:none;
}

/* RESPONSIVE */
@media (max-width: 480px){
    body{
        align-items:center;
        padding:20px 14px;
    }

    .card{
        max-width:100%;
        max-height:90vh;
        overflow-y:auto;
        border-radius:22px;
        padding:26px 18px;
    }
}
</style>
</head>

<body>

<div class="card">

    <div class="card-header">
        <div class="badge">Nuevo registro</div>
        <h1>Bienvenido</h1>
        <p>
            Crea tu cuenta en segundos y<br>
            comienza a gestionar tus pedidos
        </p>
        <div class="divider"></div>
    </div>

    <form action="guardar_registro.php" method="POST" autocomplete="off">

        <div class="campo">
            <input type="text" name="nombre" placeholder="Empresa S.A. de C.V." required>
        </div>

        <div class="campo">
            <input type="text" name="rfc" placeholder="RFC" maxlength="13" required>
        </div>

        <div class="campo">
            <input type="text" name="encargado" placeholder="Nombre" required>
        </div>

        <div class="campo">
            <input type="email" name="correo" placeholder="Correo" required>
        </div>

        <div class="campo">
            <input type="text" name="telefono" placeholder="Teléfono" maxlength="10"
                   inputmode="numeric"
                   pattern="[0-9]{10}"
                   oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                   required>
        </div>

        <!-- UBICACIÓN -->
        <div class="campo">
            <input type="text" name="ubicacion" id="ubicacion"
                   placeholder="Ubicación (escribe o presiona)">
            <span class="icono-ubicacion material-symbols-rounded"
                  onclick="usarUbicacion()">
                location_on
            </span>
        </div>

        <input type="hidden" name="latitud" id="latitud">
        <input type="hidden" name="longitud" id="longitud">

        <!-- CONTRASEÑA -->
        <div class="campo">
            <input type="password" name="password" id="password"
                   placeholder="Contraseña" required>
            <span class="toggle-text" id="togglePassword">Mostrar</span>
        </div>

        <button type="submit">CREAR CUENTA</button>
    </form>

    <div class="footer">
        ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
    </div>

</div>

<script>
/* MOSTRAR / OCULTAR CONTRASEÑA */
const toggle = document.getElementById("togglePassword");
const password = document.getElementById("password");

toggle.addEventListener("click", () => {
    if(password.type === "password"){
        password.type = "text";
        toggle.textContent = "Ocultar";
    }else{
        password.type = "password";
        toggle.textContent = "Mostrar";
    }
});

/* UBICACIÓN */
document.getElementById("ubicacion").addEventListener("input", ()=>{
    latitud.value = "";
    longitud.value = "";
});

function usarUbicacion(){
    const input = document.getElementById("ubicacion");
    input.value = "Obteniendo ubicación...";

    navigator.geolocation.getCurrentPosition(
        pos => {
            latitud.value = pos.coords.latitude;
            longitud.value = pos.coords.longitude;

            fetch(`obtener_direccion_mapbox.php?lat=${latitud.value}&lng=${longitud.value}`)
                .then(r => r.json())
                .then(d => {
                    input.value = d.status === "OK" ? d.direccion : "";
                });
        },
        () => input.value = ""
    );
}
</script>

</body>
</html>
