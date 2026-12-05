<?php
// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "conexion.php";
require "verificarCuentaActiva.php";
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NUTRILIFE-Lic. Brenda Segovia</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body>
    <div id="navbar-placeholder" data-nutriologo="<?php echo (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Nutriologo') ? '1' : '0'; ?>"
     data-administrador="<?php echo (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador') ? '1' : '0'; ?>"
     data-paciente="<?php echo (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Paciente') ? '1' : '0'; ?>"
     data-usuario="<?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
     data-sesion="1">
    </div>
    <section class="hero">
        <div class="hero-texto">
        <h1>Nutrióloga Lic. Brenda Segovia</h1>
        <h2>Logra tu objetivo y mejora tu estilo de vida</h2>
        <p>"No comas menos, come mejor"</p>
        <p>Planes de Alimnetación 100% personalizados, sin dietas restrictivas ni rebotes.</p>
        <a href="agendarCita.php" class="btn-agenda">Agendar cita ahora</a>
        </div>
<div class="hero-imagen">
    <img src="img/nutri.jpg" alt="Lic. Brenda Segovia">
</div>

    </section>

    <section class="seccion-columnas">
        <h2>"¿Para quién es esta consulta?"</h2>
        <div class="contenedor-flex">

            <div class="columna">
                <h3>Control de peso</h3>
                <p>Ideal para perder grasa o aumentar de forma sostenible </p>
            </div>

            <div class="columna">
                <h3>Nutricion clínica</h3>
                <p>Atención especilizada para gastritis, colitis, diabetes o hipertensión</p>
            </div>
            
            <div class="columna">
                <h3>Reeducación Alimnetaria</h3>
                <p>Aprender a comer rico y blanceado sin prohibiciones extremas</p>
            </div>
        </div>
    </section>

    <script src="js/script.js"></script>
</body>
</html>
