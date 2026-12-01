<?php
// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// PERMITIR EL ACCESO SOLO A PACIENTES
if ($_SESSION["rol"] !== "Paciente") {
    exit("No tienes permiso para acceder a esta página.");
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MisCistas</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
     <!-- //ESTA ES LA BARRA DE NAVEGACIÓN -->
        <header class="navbar">
        <div class ="logo">Nutrilife </div>
        <nav>
            <a href="index.php">Inicio</a>
            <a href="sobremi.html">Sobre Mí</a>
            <a href="EnfoqueNutricional.html">Enfoque</a>
            <a href="agendarCita.php">Agendar cita</a>
            <a href="misCitas.php">Mis citas</a>
            <a href="preguntasfrecuentes.html">Preguntas Frecuentes</a>
        </nav>
        <div>
            <a href="iniciarSesion.html" class="btn-login">Iniciar Sesión</a>
            <a href="crearCuenta.html"  class="btn-registro">Crear Cuenta</a>
        </div>
    </header>

    <section class="contenedorCita">
    <p class="tituloCita">
        Panel de Citas Clínicas
    </p>
    <p class="subtituloCita">
        Consulta el estado de tu prócima cita o agenda una nueva consulta de seguimiento
    </p>
    <div class="contenidoCita">
    <!-- PANEL DE LA IZQUIERDA -->
        <main class="form_Cita">
            <h3 id="estadoCita">Sin cita agendada</h3>
            <div class="nutrioloCita">
                <div class="avatarNutriologa">
                    <img src="img/nutri.jpg" alt="Lic. Brenda Segovia" class="avarNutri">
                </div>
                <div>
                    <b>Lic. Brenda Segovia</b>
                    <br>
                    <span>Nutrición Clínica y Deportiva</span>
                </div>
            </div>
            
            <div class="datosCita">
                <div class="infoCita">
                    <span>FECHA PROGRAMADA</span>
                    <br>
                    <b id="citaFecha">Sin cita agendada</b>
                </div>
                <div class="infoCita">
                    <span>HORA DE CONSULTA</span>
                    <br>
                    <b id="citaHora">-</b>
                </div>
                <div class="infoCita">
                    <span>MODALIDAD</span>
                    <br>
                    <strong id="citaModalidad">-</strong>
                </div>
            </div>
            <div class="btnMisCitas">
                <button class="btnUnirseVideollamada"> Unirse a la Videollamada</button>
                <button class="btnCancelarCita"> Cancelar Cita</button>
            </div>

            <div class="advertenciaCancelacion">
                <p>
                    ℹ️ Puedes cancelar o reprogramar esta cita sin penalización hasta 24 horas antes del horario programado.
                </p>
                <b id="limiteCancelacion">-</b>
            </div>
        </main>

        
        <!-- SEGUNDO PANEL: INDICACIONES -->
        <aside class="panelIndicaciones">

            <h3>Indicaciones para tu Consulta</h3>

            <ul>
                <li>Conéctate 5 minutos antes de tu horario.</li>
                <li>Ten a la mano tus estudios clínicos o pesajes recientes.</li>
                <li>Anota tus dudas principales sobre tu alimentación diaria.</li>
            </ul>

            <div class="recordatorios">
                <strong>📩 Recordatorios Programados:</strong>
                <p>
                    Recibirás alertas por WhatsApp 24h antes y el día de la cita.
                </p>
            </div>

            </aside>
    </div>       
    <!-- PARA IR A LA PAGINA DE AGENDAR UNA NUEVA CITA -->
    <a href="agendarCita.php" class="btnAgendarNuevaCita">
        + Agendar Nueva Cita
    </a>
<script src="js/script.js"></script>
</body>
</html>
