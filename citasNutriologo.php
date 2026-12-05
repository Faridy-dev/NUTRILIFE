<?php

// COMPROBAR QUE EL NUTRIÓLOGO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para acceder a esta página.");
}

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "verificarCuentaActiva.php";

// PROTEGER LOS FORMULARIOS DE CANCELACIÓN DEL NUTRIÓLOGO
if (empty($_SESSION["token_cancelacion_nutriologo"])) {
    $_SESSION["token_cancelacion_nutriologo"] = bin2hex(random_bytes(32));
}

// OBTENER LA FECHA DE HOY EN MÉXICO
date_default_timezone_set("America/Mexico_City");
$inicioHoy = date("Y-m-d") . " 00:00:00";
$ahora = new DateTime();

// CONSULTAR LAS CITAS ACTIVAS DEL NUTRIÓLOGO
$sqlCitas = "SELECT c.id, c.inicio, c.fin,
                    persona.nombre_completo AS paciente,
                    modalidad.descripcion AS modalidad,
                    consultorio.nombre_consultorio
    FROM tb_cita AS c
    INNER JOIN tb_nutriologo AS nutriologo
        ON c.id_tb_nutriologo = nutriologo.id
    INNER JOIN tb_paciente AS paciente
        ON c.id_tb_paciente = paciente.id
    INNER JOIN tb_usuario AS usuario_paciente
        ON paciente.id_tb_usuario = usuario_paciente.id
    INNER JOIN tb_persona AS persona
        ON usuario_paciente.id_tb_persona = persona.id
    INNER JOIN cat_cita_modalidad AS modalidad
        ON c.id_cat_cita_modalidad = modalidad.id
    LEFT JOIN cat_consultorio AS consultorio
        ON c.id_cat_consultorio = consultorio.id
    WHERE nutriologo.id_tb_usuario = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.inicio >= ?
    ORDER BY c.inicio";

$stmtCitas = $db->prepare($sqlCitas);
$stmtCitas->bind_param("is", $_SESSION["usuario_id"], $inicioHoy);
$stmtCitas->execute();

$citas = $stmtCitas->get_result();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citas programadas - Nutrilife</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body>
<?php require "components/mensaje.php"; ?>
 <!-- MOSTRAR EL USUARIO QUE INICIÓ SESIÓN -->
<p>👤 <?php echo htmlspecialchars($_SESSION["nombre_usuario"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>

    <!-- BARRA DE NAVEGACIÓN DEL NUTRIÓLOGO -->
    <header class="navbar">
        <div class="logo">Nutrilife</div>

        <nav>
            <a href="index.php">Inicio</a>
            <a href="horariosNutriologo.php">Mis horarios</a>
            <a href="citasNutriologo.php">Mis citas</a>
            <a href="agendarCita.php">Agendar cita</a>
            <a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a>
        </nav>
    </header>

    <main class="contenedorCita">
        <h1 class="tituloCita">Mis citas programadas</h1>
        <p class="subtituloCita">
            Consulta tus citas de hoy y de los próximos días.
        </p>

        <section class="form_Cita">

            <?php if ($citas->num_rows > 0): ?>

                <?php
                $fechaAnterior = "";
                $hoy = date("Y-m-d");
                $manana = date("Y-m-d", strtotime("+1 day"));
                ?>

                <?php while ($cita = $citas->fetch_assoc()): ?>

                    <?php
                    $inicio = new DateTime($cita["inicio"]);
                    $fin = new DateTime($cita["fin"]);
                    $fechaCita = $inicio->format("Y-m-d");

                    // PONER UN TÍTULO CADA VEZ QUE CAMBIE EL DÍA
                    if ($fechaCita !== $fechaAnterior) {
                        if ($fechaCita === $hoy) {
                            $titulo = "Hoy";
                        } elseif ($fechaCita === $manana) {
                            $titulo = "Mañana";
                        } else {
                            $titulo = $inicio->format("d/m/Y");
                        }

                        echo "<h3>" . htmlspecialchars($titulo) . "</h3>";
                        $fechaAnterior = $fechaCita;
                    }
                    ?>

                    <div class="datosCita">
                        <div class="infoCita">
                            <span>HORARIO</span>
                            <br>
                            <b>
                                <?php echo $inicio->format("H:i"); ?>
                                a
                                <?php echo $fin->format("H:i"); ?>
                            </b>
                        </div>

                        <div class="infoCita">
                            <span>PACIENTE</span>
                            <br>
                            <b><?php echo htmlspecialchars($cita["paciente"]); ?></b>
                        </div>

                        <div class="infoCita">
                            <span>MODALIDAD</span>
                            <br>
                            <strong><?php echo htmlspecialchars($cita["modalidad"]); ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($cita["nombre_consultorio"])): ?>
                        <p><strong>Consultorio:</strong>
                            <?php echo htmlspecialchars($cita["nombre_consultorio"], ENT_QUOTES, "UTF-8"); ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($inicio > $ahora): ?>
                        <!-- CADA BOTÓN CANCELA SOLO LA CITA CORRESPONDIENTE -->
                        <form class="cancelar-cita-nutriologo" action="cancelarCitaNutriologo.php" method="post"
                              data-confirmacion="¿Deseas cancelar esta cita? La cita dejará de estar activa y deberás avisar al paciente; el sistema no envía un aviso automático.">
                            <input type="hidden" name="cita_id" value="<?php echo (int) $cita["id"]; ?>">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["token_cancelacion_nutriologo"], ENT_QUOTES, "UTF-8"); ?>">
                            <button type="submit" class="btnCancelarCita">Cancelar cita</button>
                        </form>
                    <?php endif; ?>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No tienes citas programadas por ahora.</p>

            <?php endif; ?>

        </section>
    </main>

</body>
</html>
