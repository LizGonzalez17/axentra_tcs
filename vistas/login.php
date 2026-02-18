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
    <link rel="stylesheet" href="../assets/css/login.css">
    <style>
        /* Estilo rápido para la alerta de error */
        .error-message {
            background-color: #fee2e2;
            color: #dc2626;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #fecaca;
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

    <?php if (isset($_SESSION['error_login'])): ?>
        <div class="error-message">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?php 
                echo $_SESSION['error_login']; 
                unset($_SESSION['error_login']); // Para que el mensaje desaparezca al recargar
            ?>
        </div>
    <?php endif; ?>

    <form action="../acciones/validar.php" method="POST" id="formLogin" autocomplete="off">
        
        <div class="input-group">
            <i class="fa-solid fa-user left"></i>
            <input type="text" name="field_abc_123" id="fake_user" placeholder="Usuario" required autocomplete="off">
        </div>

        <div class="input-group">
            <i class="fa-solid fa-lock left"></i>
            <input type="text" id="fake_pass" name="field_xyz_789" placeholder="Contraseña" required autocomplete="off" onfocus="this.type='password'">
            <i class="fa-solid fa-eye right" id="togglePassword"></i>
        </div>

        <input type="hidden" name="usuario" id="real_user">
        <input type="hidden" name="password" id="real_pass">

        <button type="submit">
            <i class="fa-solid fa-right-to-bracket"></i> Entrar
        </button>
    </form>

    <div class="footer">
        ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
    </div>
</div>

<script>
    const form = document.getElementById("formLogin");
    const fakeUser = document.getElementById("fake_user");
    const fakePass = document.getElementById("fake_pass");
    const realUser = document.getElementById("real_user");
    const realPass = document.getElementById("real_pass");
    const toggle = document.getElementById("togglePassword");

    // Lógica para mostrar/ocultar contraseña
    toggle.addEventListener("click", () => {
        if(fakePass.type === "password"){
            fakePass.type = "text";
            toggle.classList.replace("fa-eye", "fa-eye-slash");
        }else{
            fakePass.type = "password";
            toggle.classList.replace("fa-eye-slash", "fa-eye");
        }
    });

    // Antes de enviar, pasamos los datos a los campos ocultos
    form.addEventListener("submit", (e) => {
        realUser.value = fakeUser.value;
        realPass.value = fakePass.value;
        
        // NOTA: Si limpias los fakeUser aquí, el usuario verá los campos vacíos 
        // un milisegundo antes de que cargue la página. Es normal.
    });
</script>
</body>
</html>