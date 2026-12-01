<?php
// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// PERMITIR EL ACCESO A PACIENTES Y NUTRIÓLOGOS
if ($_SESSION["rol"] !== "Paciente" && $_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para acceder a esta página.");
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar cita</title>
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
             <a href="cerrarSesion.php">Cerrar sesión</a>
        </nav>
        <div>
            <a href="iniciarSesion.html" class="btn-login">Iniciar Sesión</a>
            <a href="crearCuenta.html"  class="btn-registro">Crear Cuenta</a>
        </div>
    </header>


<section class="contenedorCita">
    <p class="tituloCita">
        Agendar cita con tu nutrióloga
    </p>
    <p class="subtituloCita">
        Lic. Brenda Segovia - Selecciona la fecha y hora de tu consulta
    </p>
    <div class="contenidoCita">
        <!-- FORMULARIO DE LA IZQUIERDA -->
        <main class="form_Cita">
            <h3>1. Selecciona Fecha y Hora</h3>
            <div class="mesCalendario">
                <button type="button" class="flechaMes" id="mesAnterior">&lsaquo;</button>
                <strong id="tituloMes"></strong>
                <button type="button" class="flechaMes" id="mesSiguiente">&rsaquo;</button>
            </div>
            <div class="calendario">
    <!-- Aquí van los nombres de los días -->
    <div class="encabezadoCalendario">
                <span>Dom</span>
        <span>Lun</span>
        <span>Mar</span>
        <span>Mié</span>
        <span>Jue</span>
        <span>Vie</span>
        <span>Sáb</span>
    </div>
            <!-- fechas del mes Calendario -->
     <div class="diasCalendario"></div>
</div>
            <p class="etiquetaHorario">
                Selecciona un dia para ver los horarios
            </p>
            <div class="horarios"></div>
            <h3>2. Selecciona la Modalidad</h3>
            <div class="modalidades">
                <button type="button" class="modalidad seleccionado">
                    <span class="iconoModalidad">💻</span>
                    <span>
                        <strong>En Línea (Videollamada)</strong>
                        <small>Enlace de acceso por correo y WhatsApp</small>
                    </span>
                </button>

                <button type="button" class="modalidad">
                    <span class="iconoModalidad">🏥</span>
                    <span>
                        <strong>Presencial (Consultorio)</strong>
                        <small>Atención directa en clínica NutriLife</small>
                    </span>
                </button>

            </div>

            <h3>3. Motivo de Consulta / Observaciones</h3>

            <textarea
                class="observaciones"
                placeholder="Escribe brevemente tu objetivo o si es tu primera cita de valoración..."
            ></textarea>

            <button type="button" class="btnConfirmar">
                Confirmar y Agendar Cita
            </button>

        </main>

        <!-- RESUMEN DE LA DERECHA -->
        <aside class="resumenCita">

            <h3>Resumen de tu Cita</h3>

            <div class="perfilNutriologa">
                <div class="avatarNutriologa">
                    <img src="img/nutri.jpg" alt="Lic. Brenda Segovia" class="avarNutri">
                </div>
                <div>
                    <strong>Lic. Brenda Segovia</strong>
                    <span>Nutrición Clínica y Deportiva</span>
                </div>
            </div>

            <div class="detalleCita">
                <p>📅 <span>Fecha:</span>
                    <strong id="resumenFecha">Sin Confirmar</strong>
                </p>

                <p>⏰ <span>Hora:</span>
                    <strong id="resumenHora">sin Confirmar</strong>
                </p>

                <p>📍 <span>Modalidad:</span>
                    <strong id="resumenModalidad" class="textoVerde">sin Confirmar</strong>
                </p>
            </div>

            <div class="politicaCancelacion">
                <strong>📌 Política de Cancelación:</strong>
                <p>
                    Podrás cancelar o reprogramar tu cita sin penalización
                    hasta 24 horas antes de la consulta.
                </p>
            </div>
        </aside>
    </div>
</section>
<script src="js/script.js"></script>
</body>
</html>
