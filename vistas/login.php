<?php 
session_start();
$user_val = isset($_GET['u']) ? htmlspecialchars($_GET['u']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Login Clientes | Axentra•TCS</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
:root {
    --primary: #7c3aed;
    --secondary: #0ea5e9;
    --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
    --bg-dark: #0f172a;
}

input::-ms-reveal, input::-ms-clear { display: none !important; }
input::-webkit-password-toggle-button { display: none !important; }

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Inter', sans-serif;
    background-color: var(--bg-dark);
    height: 100vh;
    width: 100vw;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden; 
    padding: 10px;
}

.main-wrapper {
    display: flex;
    width: 100%;
    max-width: 1000px;
    height: 100%;
    max-height: 620px; 
    background: rgba(30, 41, 59, 0.5);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
}

.form-section {
    flex: 1;
    padding: clamp(20px, 4vh, 50px);
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: rgba(15, 23, 42, 0.95);
    z-index: 10;
}

.brand-header { margin-bottom: clamp(10px, 2.5vh, 20px); }

.brand-header h1 {
    color: white;
    font-size: clamp(1.2rem, 3.5vw, 1.8rem);
    font-weight: 800;
    display: flex;
    align-items: center;
}

.brand-header .dot { color: #38bdf8; margin: 0 4px; }
.brand-header .tcs { font-weight: 200; opacity: 0.85; }

.brand-header p {
    color: #0ea5e9;
    font-size: 0.55rem;
    font-weight: 700;
    letter-spacing: 2px;
    margin-top: 4px;
}

.avatar {
    width: clamp(30px, 5vh, 45px);
    height: clamp(30px, 5vh, 45px);
    background: var(--gradient);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-bottom: clamp(10px, 2vh, 15px);
}

h2 { color: white; font-size: clamp(1.1rem, 2.8vh, 1.5rem); }
.subtitle { color: #94a3b8; font-size: 0.8rem; margin-bottom: clamp(15px, 2.5vh, 25px); }

.input-group { position: relative; margin-bottom: clamp(10px, 1.5vh, 15px); }

.input-group i {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    color: #475569;
}

.input-group i.left { left: 15px; }
.input-group i.right { right: 15px; cursor: pointer; color: #64748b; }

input {
    width: 100%;
    padding: clamp(10px, 1.5vh, 14px) 45px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    color: white;
    font-size: 16px;
}

button {
    width: 100%;
    padding: clamp(10px, 1.5vh, 14px);
    background: var(--gradient);
    border: none;
    border-radius: 12px;
    color: white;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-bottom: 15px;
}

/* REGISTRO / CUENTA */
.register-link {
    text-align: center;
    font-size: 0.85rem;
    color: #94a3b8;
}

.register-link a {
    color: #38bdf8;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s;
}

.register-link a:hover { color: #7c3aed; }

.visual-section {
    flex: 1.2;
    position: relative;
    overflow: hidden;
}

.slide-bg {
    position: absolute;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    opacity: 0;
    transition: opacity 1.5s ease-in-out;
}

.slide-bg.active { opacity: 1; }
.visual-overlay {
    position: absolute;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.4));
}

.help-button {
    position: fixed;
    bottom: 15px;
    right: 15px;
    width: 45px;
    height: 45px;
    background: var(--gradient);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    z-index: 999;
}

.video-modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.9);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.video-content { width: 90%; max-width: 700px; position: relative; }
.video-content video { width: 100%; border-radius: 12px; }

@media (max-width: 900px) {
    .visual-section { display: none; }
    .main-wrapper { max-width: 400px; max-height: 580px; }
}

@media (max-height: 550px) {
    .avatar { display: none; }
    .brand-header p { display: none; }
    .main-wrapper { max-height: 98vh; }
    .subtitle { margin-bottom: 10px; }
}
</style>
</head>

<body>

<div class="main-wrapper">
    <div class="form-section">
        <div class="brand-header">
            <h1>Axentra<span class="dot">•</span><span class="tcs">TCS</span></h1>
            <p>CON AXENTRA•TCS, TU OPERACIÓN FLUYE SIN COMPLICACIONES.</p>
        </div>

        <div class="avatar">
            <i class="fa-solid fa-user-shield"></i>
        </div>

        <h2>Iniciar sesión</h2>
        <div class="subtitle">Bienvenido de nuevo</div>

        <?php if (isset($_SESSION['error_login'])): ?>
        <div class="error-message" style="margin-bottom: 10px; padding: 8px; background: rgba(239, 68, 68, 0.2); color: #fca5a5; border-radius: 10px; font-size: 0.8rem;">
            <?php echo $_SESSION['error_login']; unset($_SESSION['error_login']); ?>
        </div>
        <?php endif; ?>

        <form action="../acciones/validar.php" method="POST" id="formLogin">
            <div class="input-group">
                <i class="fa-solid fa-user left"></i>
                <input type="text" name="field_abc_123" id="fake_user" placeholder="Usuario" value="<?php echo $user_val; ?>" required>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-lock left"></i>
                <input type="password" id="fake_pass" name="field_xyz_789" placeholder="Contraseña" required>
                <i class="fa-solid fa-eye right" id="togglePassword"></i>
            </div>

            <input type="hidden" name="usuario" id="real_user">
            <input type="hidden" name="password" id="real_pass">

            <button type="submit">
                <span>Entrar al sistema</span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <div class="register-link">
            ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
        </div>
    </div>

    <div class="visual-section">
        <div class="slide-bg active" style="background-image: url('../assets/img/camion1.jpg');"></div>
        <div class="visual-overlay"></div>
    </div>
</div>

<div class="help-button" id="openHelp">
    <i class="fa-solid fa-circle-question"></i>
</div>

<div class="video-modal" id="videoModal">
    <div class="video-content">
        <i class="fa-solid fa-xmark close-video" id="closeVideo" style="position: absolute; top: -30px; right: 0; color: white; cursor: pointer; font-size: 1.5rem;"></i>
        <video id="helpVideo" controls>
            <source src="../assets/videos/tutorial.mp4" type="video/mp4">
        </video>
    </div>
</div>

<script>
const toggle = document.getElementById("togglePassword");
const fakePass = document.getElementById("fake_pass");

toggle.addEventListener("click", () => {
    const type = fakePass.type === "password" ? "text" : "password";
    fakePass.type = type;
    toggle.classList.toggle("fa-eye");
    toggle.classList.toggle("fa-eye-slash");
});

document.getElementById("formLogin").addEventListener("submit", () => {
    document.getElementById("real_user").value = document.getElementById("fake_user").value;
    document.getElementById("real_pass").value = document.getElementById("fake_pass").value;
});

const openHelp = document.getElementById("openHelp");
const videoModal = document.getElementById("videoModal");
const closeVideo = document.getElementById("closeVideo");
const helpVideo = document.getElementById("helpVideo");

openHelp.addEventListener("click", () => {
    videoModal.style.display = "flex";
    helpVideo.play();
});

closeVideo.addEventListener("click", () => {
    videoModal.style.display = "none";
    helpVideo.pause();
    helpVideo.currentTime = 0;
});
</script>

</body>
</html>