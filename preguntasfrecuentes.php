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
    <title>Preguntas Frecuentes - Nutrilife</title>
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

    <!-- Contenedor general en dos columnas para aprovechar el espacio -->
    <div class="faq-layout-principal">

        <!-- COLUMNA IZQUIERDA: Títulos, Descripción e Ilustración -->
        <div class="columna-izquierda">
            <section class="contenedor-preguntas">
                <p class="subtitulo-centro">CENTRO DE AYUDA</p>
                <h1 class="titulo-principal">Preguntas Frecuentes</h1>
                <p class="descripcion1">Encuentra respuestas inmediatas sobre tus citas, horarios y cancelaciones</p>
            </section>

            <!-- Imagen ilustrativa sugerida por la maestra para aprovechar el espacio -->
            <div class="imagen-ilustrativa">
                <img src="img/ayuda.png" alt="Soporte Nutrilife">
            </div>
        </div>

        <!-- COLUMNA DERECHA: Las preguntas desplegables más compactas -->
        <div class="columna-derecha">

            <div class="contenedor-faq" onclick="toggleFaq(this)">
                <div class="faq-header">
                    <h3>¿Cómo puedo agendar una cita con la Lic. Brenda?</h3> 
                    <span class="flecha">v</span>
                </div>
                <div class="faq-content">   
                    <p>Solo necesitas crear una cuenta de paciente, seleccionar el apartado de agendar cita, elegir la fecha, el horario disponible y la modalidad de tu preferencia (en línea o presencial). El sistema bloqueará tu espacio en automático.</p>
                </div>
            </div>

            <div class="contenedor-faq" onclick="toggleFaq(this)">
                <div class="faq-header">
                    <h3>¿Con cuánto tiempo de anticipación puedo cancelar mi cita?</h3>
                    <span class="flecha">v</span>
                </div>
                <div class="faq-content">
                    <p>Puedes cancelar tu cita desde tu panel de paciente. Para reprogramarla, contacta a tu nutrióloga y agenda una nueva fecha.</p>
                </div>
            </div>

            <div class="contenedor-faq" onclick="toggleFaq(this)">
                <div class="faq-header">
                    <h3>¿Qué pasa si intento cancelar con menos de 24 horas?</h3>
                    <span class="flecha">v</span>
                </div>
                <div class="faq-content"> 
                    <p>Puedes cancelar con menos de 24 horas, pero deberás pagar la consulta; si ya la pagaste, no será reembolsable.</p>
                </div>
            </div>

            <div class="contenedor-faq" onclick="toggleFaq(this)">
                <div class="faq-header">
                    <h3>¿Cómo funcionan los recordatorios de mis consultas?</h3>
                    <span class="flecha">v</span>
                </div>
                <div class="faq-content"> 
                    <p>Por ahora los avisos se coordinan directamente con tu nutrióloga. Puedes consultar tus próximas citas en el sistema.</p>
                </div>
            </div>

            <div class="contenedor-faq" onclick="toggleFaq(this)">
                <div class="faq-header">
                    <h3>¿Las consultas son presenciales o en línea?</h3>
                    <span class="flecha">v</span>
                </div>
                <div class="faq-content"> 
                    <p>Ofrecemos ambas modalidades para adaptarnos a tus necesidades. Puedes elegir presencial en el consultorio o virtual mediante videollamada.</p>
                </div>
            </div>

        </div>

    </div>

    <!-- Banner inferior de duda adicional (Abarca todo el ancho abajo) -->
    <div class="banner-negro">
        <div> 
            <h3>¿Tienes alguna duda adicional?</h3>
            <p>Comunícate directamente con la clínica o agenda tu consulta para resolverla de forma personalizada</p>
        </div>
         <a href="agendarCita.php" class="boton-Agendar">Agendar cita</a>
       
    <script src="js/script.js"></script>
</body>
</html>
