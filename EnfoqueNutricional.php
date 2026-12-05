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
    <title>Enfoque Nutricional-Nutrilife</title>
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
    <section class="contenedor-enfoque">
        <p class="subtitulo-metodologia"> METODOLOGÍA Y ENFOQUE</p>
        <h1 class="titulo-principal">¿Cuál es nuestro enfoque nutricional?</h1>
        <p class="descripcion">Un sistema basado en evidencia, flexibilidad y metas, sostenibles a largo plazo.</p>

        <!-- TARJETAS DE CONTENIDO BLANCAS-->
        <table class="tabla-tarjetas">
            <tr>
                <td class="tarjeta-blanca">
                    <div class="icono icono-rojo">🎯</div>
                    <h3>Planes 100% personalizados</h3>
                    <p>No existen dos cuerpos iguales. Tu plan se diseña considerando tus gustos, ritmo de vida, horarios de trabajo y objetivos corporales específicos</p>
                </td>
                <td class="tarjeta-blanca">
                    <div class="icono icono-rojo">🥗</div>
                    <h3>Sin dieta Restrictivas</h3>
                    <p>Bajo la filosofía de "No comas menos, come mejor", aprenderás a disfrutar de tus alimentos favoritos mediante el sistema de equivalencias</p>
                </td>
                <td class="tarjeta-blanca">
                    <div class="icoco icono-rojo">⚡</div>
                    <h3>Salud y Rendimiento</h3>
                    <p>Tratamiento Integral para el control de peso, padecimientos metabólicos (diabetes, gastritis etc.) y optimización del rendimiento físico.</p>
                </td>
            </tr>
        </table>

        <!-- TARJETAS DE CONTENIDO NEGRAS -->
        <div class="banner-oscuro">
            <h2>¿Como es el proceso de atención con la Lic. Brenda?</h2>
            <table class="tabla-tarjetas">
            <tr>
                <td class="tarjeta-oscura">
                    <h3 class="paso paso-uno">01. Agenda tu cita</h3>
                    <p>Selecciona el día disponible y modalidad (en línea o presencial).</p>
                </td>

                <td class="tarjeta-oscura">
                    <h3 class="paso paso-dos">02. Valoración y Plan</h3>
                    <p>Analizamos tus metas corporales para crear tu guía de alimentación</p>
                </td>

                <td class="tarjeta-oscura">
                    <h3 class="paso paso-tres">03. Seguimiento y Éxito</h3>
                    <p>Consulta tus próximas citas y asiste a tus consultas de control.</p>
                </td>
            </tr>
            </table>
        </div>
    </section>
    
    <script src="js/script.js"></script>
</body>
</html>
