<?php 
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Clientes</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
*{
    box-sizing:border-box;
    margin:0;
    padding:0;
    font-family:'Inter',sans-serif;
}

body{
    min-height:100vh;
    background:linear-gradient(135deg,#0f172a,#1e3a8a);
    display:flex;
    justify-content:center;
    align-items:center;
}

/* CONTENEDOR */
.card{
    position:relative;
    width:100%;
    max-width:420px;
    background:#ffffff;
    border-radius:26px;
    padding:60px 32px 36px;
    box-shadow:0 30px 70px rgba(0,0,0,.45);
}

/* AVATAR */
.avatar{
    position:absolute;
    top:-48px;
    left:50%;
    transform:translateX(-50%);
    width:96px;
    height:96px;
    border-radius:50%;
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    display:flex;
    justify-content:center;
    align-items:center;
    box-shadow:0 12px 30px rgba(37,99,235,.55);
}

.avatar i{
    font-size:42px;
    color:#ffffff;
}

/* TITULO */
.card h2{
    text-align:center;
    font-size:24px;
    font-weight:700;
    color:#0f172a;
    margin-bottom:6px;
}

.card .subtitle{
    text-align:center;
    font-size:14px;
    color:#64748b;
    margin-bottom:26px;
}

/* INPUTS */
.input-group{
    position:relative;
    margin-bottom:18px;
}

.input-group i.left{
    position:absolute;
    top:50%;
    left:16px;
    transform:translateY(-50%);
    color:#2563eb;
    font-size:15px;
}

.input-group i.right{
    position:absolute;
    top:50%;
    right:16px;
    transform:translateY(-50%);
    color:#64748b;
    font-size:15px;
    cursor:pointer;
}

.input-group input{
    width:100%;
    padding:14px 44px;
    border-radius:14px;
    border:1px solid #cbd5e1;
    font-size:15px;
    background:#f8fafc;
}

/* OCULTAR OJO  */
input[type="password"]::-ms-reveal,
input[type="password"]::-ms-clear{
    display:none;
}

input[type="password"]::-webkit-credentials-auto-fill-button{
    display:none !important;
}

/* BOTON */
button{
    width:100%;
    margin-top:10px;
    padding:14px;
    border-radius:16px;
    border:none;
    background:linear-gradient(90deg,#2563eb,#1d4ed8);
    color:#ffffff;
    font-size:16px;
    font-weight:600;
    cursor:pointer;
}

/* FOOTER */
.footer{
    text-align:center;
    margin-top:22px;
    font-size:14px;
    color:#64748b;
}

.footer a{
    color:#2563eb;
    font-weight:600;
    text-decoration:none;
}

/* MOBILE */
@media (max-width:480px){
    body{
        min-height:100dvh;
        padding:40px 14px;
        align-items:stretch;
    }

    .card{
        margin:auto;
        max-width:100%;
        padding:56px 22px 30px;
        border-radius:22px;
    }

    .avatar{
        width:82px;
        height:82px;
        top:-41px;
    }

    .avatar i{
        font-size:36px;
    }
}
</style>
</head>

<body>

<div class="card">

    <div class="avatar">
        <i class="fa-solid fa-user"></i>
    </div>

    <h2>Iniciar sesión</h2>
    <div class="subtitle">Acceso a usuarios Axentra•TCS</div>

    <form action="validar.php" method="POST">

        <div class="input-group">
            <i class="fa-solid fa-user left"></i>
            <input type="text" name="usuario" placeholder="Usuario" required>
        </div>

        <div class="input-group">
            <i class="fa-solid fa-lock left"></i>
            <input type="password" id="password" name="password" placeholder="Contraseña" required>
            <i class="fa-solid fa-eye right" id="togglePassword"></i>
        </div>

        <button type="submit">
            <i class="fa-solid fa-right-to-bracket"></i> Entrar
        </button>
    </form>

    <div class="footer">
        ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
    </div>

</div>

<script>
const toggle = document.getElementById("togglePassword");
const password = document.getElementById("password");

toggle.addEventListener("click", () => {
    if(password.type === "password"){
        password.type = "text";
        toggle.classList.remove("fa-eye");
        toggle.classList.add("fa-eye-slash");
    }else{
        password.type = "password";
        toggle.classList.remove("fa-eye-slash");
        toggle.classList.add("fa-eye");
    }
});
</script>

</body>
</html>
