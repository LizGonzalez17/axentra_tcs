<?php
session_start();
$datos = $_SESSION['datos_temporales'] ?? [];
unset($_SESSION['datos_temporales']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Clientes | Axentra•TCS</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" rel="stylesheet" />

    <style>
        :root {
            --primary: #7c3aed;
            --accent: #0ea5e9;
            --bg-dark: #0f172a;
            --white: #ffffff;
            --gradient: linear-gradient(135deg, var(--primary), var(--accent));
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .main-card {
            width: 100%;
            max-width: 1000px; 
            background: rgba(30, 41, 59, 0.7);
            border-radius: 24px;
            display: flex;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        /* --- SECCIÓN LATERAL IZQUIERDA: IMAGEN PURA --- */
        .side-info {
            flex: 1;
            /* Solo la imagen, sin capas de color */
            background-image: url('../assets/img/camion1.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        /* Sombra al texto para legibilidad sobre la foto nítida */
        .side-info h2 { 
            font-size: 2.2rem; 
            font-weight: 800; 
            color: white;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.8); 
            margin-bottom: 15px;
        }
        
        .side-info p { 
            color: white;
            font-size: 1.1rem;
            line-height: 1.5;
            text-shadow: 1px 1px 8px rgba(0,0,0,0.9);
        }

        .side-footer {
            font-size: 0.85rem;
            color: white;
            text-shadow: 1px 1px 5px rgba(0,0,0,0.9);
        }

        /* --- FORMULARIO --- */
        .form-section {
            flex: 1.5;
            padding: 50px;
        }

        .form-header { margin-bottom: 30px; }
        .logo-style { font-size: 1.8rem; margin-bottom: 5px; color: white; }
        .logo-bold { font-weight: 900; }
        .logo-dot { color: var(--accent); }
        .logo-thin { font-weight: 300; opacity: 0.8; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .campo.full { grid-column: span 2; }

        .campo label {
            display: block;
            font-size: 0.75rem;
            font-weight: 800;
            color: var(--accent);
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            font-size: 0.95rem;
            color: white;
            background: rgba(15, 23, 42, 0.6);
            transition: 0.3s;
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            background: rgba(15, 23, 42, 0.8);
        }

        .input-wrapper { position: relative; }
        .inner-icon { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: var(--accent); cursor: pointer; }
        .toggle-text { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8; cursor: pointer; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; }

        .btn-submit {
            grid-column: span 2;
            padding: 16px;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 800;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.4s;
            text-transform: uppercase;
            margin-top: 10px;
        }

        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(124, 58, 237, 0.3); }

        .footer-link { text-align: center; margin-top: 25px; font-size: 0.9rem; color: #94a3b8; }
        .footer-link a { color: var(--accent); text-decoration: none; font-weight: 700; }

        /* AJUSTES RESPONSIVOS SIN MOVER TU ESTRUCTURA */
        @media (max-width: 850px) {
            body { padding: 10px; }
            .main-card { flex-direction: column; height: auto; }
            .side-info { display: none; } /* Oculta imagen en móvil para evitar scroll infinito */
            .form-section { padding: 30px 20px; }
            .form-grid { grid-template-columns: 1fr; gap: 15px; }
            .campo.full { grid-column: span 1; }
            .btn-submit { grid-column: span 1; }
        }
    </style>
</head>
<body>

<div class="main-card">
    <div class="side-info">
        <div>
            <h2>Bienvenido</h2>
            <p>Crea tu cuenta en segundos y comienza a gestionar tus pedidos.</p>
        </div>
        <div class="side-footer">
            © Axentra • Sistema de Gestión
        </div>
    </div>

    <div class="form-section">
        <div class="form-header">
            <h1 class="logo-style">
                <span class="logo-bold">Axentra</span><span class="logo-dot">•</span><span class="logo-thin">TCS</span>
            </h1>
            <p style="color: #94a3b8; font-size: 0.9rem;">Nuevo registro.</p>
        </div>

        <form action="../acciones/guardar_registro.php" method="POST" class="form-grid">
            <div class="campo full">
                <label>Empresa</label>
                <input type="text" name="nombre" placeholder="Empresa S.A de C.V." value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required>
            </div>

            <div class="campo">
                <label>RFC</label>
                <input type="text" name="rfc" maxlength="13" placeholder="RFC" value="<?= htmlspecialchars($datos['rfc'] ?? '') ?>" required style="text-transform: uppercase;">
            </div>

            <div class="campo">
                <label>Nombre</label>
                <input type="text" name="encargado" placeholder="Nombre" value="<?= htmlspecialchars($datos['encargado'] ?? '') ?>" required>
            </div>

            <div class="campo">
                <label>Correo Electrónico</label>
                <input type="email" name="correo" placeholder="correo@empresa.com" value="<?= htmlspecialchars($datos['correo'] ?? '') ?>" required>
            </div>

            <div class="campo">
                <label>Teléfono</label>
                <input type="text" name="telefono" maxlength="10" placeholder="Teléfono" value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>" required>
            </div>

            <div class="campo full">
                <label>Ubicación</label>
                <div class="input-wrapper">
                    <input type="text" name="ubicacion" id="ubicacion" placeholder="Calle, Número, Ciudad" value="<?= htmlspecialchars($datos['ubicacion'] ?? '') ?>">
                    <span class="inner-icon material-symbols-rounded" onclick="usarUbicacion()">location_on</span>
                </div>
            </div>

            <input type="hidden" name="latitud" id="latitud">
            <input type="hidden" name="longitud" id="longitud">

            <div class="campo full">
                <label>Contraseña</label>
                <div class="input-wrapper">
                    <input type="password" name="password" id="password" placeholder=".........." required>
                    <span class="toggle-text" id="togglePassword">Mostrar</span>
                </div>
            </div>

            <button type="submit" class="btn-submit">CREAR CUENTA</button>
        </form>

        <div class="footer-link">
            ¿Ya tienes una cuenta? <a href="login.php">Inicia sesión</a>
        </div>
    </div>
</div>

<script>
    const btnToggle = document.getElementById("togglePassword");
    const inputPass = document.getElementById("password");
    btnToggle.addEventListener("click", () => {
        const isPass = inputPass.type === "password";
        inputPass.type = isPass ? "text" : "password";
        btnToggle.textContent = isPass ? "OCULTAR" : "MOSTRAR";
    });

    function usarUbicacion(){
        const input = document.getElementById("ubicacion");
        if (!navigator.geolocation) return alert("No soportado");
        input.value = "Localizando...";
        navigator.geolocation.getCurrentPosition(pos => {
            document.getElementById("latitud").value = pos.coords.latitude;
            document.getElementById("longitud").value = pos.coords.longitude;
            fetch(`../acciones/obtener_direccion_mapbox.php?lat=${pos.coords.latitude}&lng=${pos.coords.longitude}`)
                .then(r => r.json())
                .then(d => { input.value = d.status === "OK" ? d.direccion : "Ubicación detectada"; });
        }, () => { input.value = "Error al localizar"; });
    }
</script>

</body>
</html>