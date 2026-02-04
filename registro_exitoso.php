<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Registro exitoso</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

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
    background:#f1f5f9;
}

/* FONDO OSCURO */
.overlay{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(15,23,42,.6);
    display:flex;
    justify-content:center;
    align-items:center;
}

/* MODAL */
.modal{
    background:#ffffff;
    border-radius:16px;
    padding:30px 26px;
    width:100%;
    max-width:360px;
    text-align:center;
    box-shadow:0 25px 50px rgba(0,0,0,.35);
    animation:scaleIn .3s ease;
}

@keyframes scaleIn{
    from{transform:scale(.9); opacity:0;}
    to{transform:scale(1); opacity:1;}
}

/* ICONO */
.icon{
    width:60px;
    height:60px;
    border-radius:50%;
    background:#22c55e;
    color:#fff;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:30px;
    margin:0 auto 16px;
}

/* TEXTO */
.modal h2{
    font-size:20px;
    color:#0f172a;
    margin-bottom:8px;
}

.modal p{
    font-size:14px;
    color:#64748b;
    margin-bottom:22px;
}

/* BOTON */
.modal a{
    display:inline-block;
    width:100%;
    background:#2563eb;
    color:#fff;
    padding:12px;
    border-radius:10px;
    font-size:15px;
    font-weight:600;
    text-decoration:none;
}

.modal a:hover{
    background:#1d4ed8;
}
</style>
</head>

<body>

<div class="overlay">
    <div class="modal">
        <div class="icon">✓</div>
        <h2>Registro exitoso</h2>
        <p>Tu cuenta ha sido creada correctamente.</p>
        <a href="login.php">Iniciar sesión</a>
    </div>
</div>

</body>
</html>
