<?php
// COMPROBAR QUE LA PERSONA HAYA INICIADO SESIÓN
session_start();
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}
require "conexion.php";
require "verificarCuentaActiva.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre Mí- Nutrilife</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body>
      
    <div id="navbar-placeholder"
     data-sesion="<?php echo isset($_SESSION['usuario_id']) ? '1' : '0'; ?>"
     data-usuario="<?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
     data-paciente="<?php echo ($_SESSION['rol'] ?? '') === 'Paciente' ? '1' : '0'; ?>"
     data-nutriologo="<?php echo ($_SESSION['rol'] ?? '') === 'Nutriologo' ? '1' : '0'; ?>"
     data-administrador="<?php echo ($_SESSION['rol'] ?? '') === 'Administrador' ? '1' : '0'; ?>">
</div>

<!-- Esta es la parte donde va todo el texto -->
    <main class="main-container">
        <div class="profile-card">
        <div class="foto-perfil">
        <img src="img/nutri.jpg" alt="">
        <h2>Lic. Brenda Segovia</h2>
        <p class="especialidad">Especialista en Nutrición clínica y Deportiva</p>
        <p class="cedula">Cédula Profesional: xxxxxx</p>
        <p class="consultas">Atención presencial y consultas en línea</p>
        </div>

        <!-- TEXTO DE LADO DERECHO -->
        <div class="contenido-perfil">
            <span class="conocer">CONOCE A TU NUTRIÓLOGA</span>
            <h1>"Mi compromiso es enseñarte a comer sin culpa ni restricciones"</h1>
            <p class="biotext">Hola, soy Brenda Segovia, mi objetivo como Nutrióloga es transformar la manera en que te relacionas con la comida. Creo firmemente en que una vida saludable, no se logra sufriendo dietas restrictivas, sino adaptando la nutrición a tu estilo de vida real.</p>
            <p class="biotext">A lo largo de mi trayectoria he ayudado a cientos de pacientes a alcanzar sus metas de composición corporal, mejorar padecimientos metabólicos y,sobre todo, mantener hábitos sostenibles a largo plazo</p>


            <div class="cajas-informacion caja-mitad">
                <h2> Formacion Académica</h2>
                <ul>
                    <li>Licenciatura en Nutrición</li>
                    <li>Certificación en Nutrición Aplicada</li>
                </ul>
            </div>
            <div class="cajas-informacion caja-mitad">
                <h2>Filosofía Nutrilife</h2>
                <ul>
                    <li>No comas menos, come mejor</li>
                    <li>Planes 100% personalizados</li>
                </ul>
            </div>
            <div class="cajas-informacion">
                <h1>¿Qué incluye la consulta con la Lic. Brenda?</h1>
                <ul>
                    <li>Evaluación completa y diagnóstico nutricional</li>
                    <li>Plan de alimentación adaptado a tus gustos y horarios</li>
                    <li>Seguimineto contínuo y resolución de dudas</li>
                </ul>

                <div style="text-align: right;">
                <a href="agendarCita.php" class="boton-Agendar">Agendar cita</a>
                </div>
            </div>
        </div>
    </main>
    <script src="js/script.js"></script>
</body>
</html>