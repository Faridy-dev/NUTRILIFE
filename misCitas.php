<?php
// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

// CREAR UN TOKEN PARA PROTEGER EL FORMULARIO DE CANCELACIÓN
if (empty($_SESSION["token_cancelacion"])) {
    $_SESSION["token_cancelacion"] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// PERMITIR EL ACCESO SOLO A PACIENTES
if ($_SESSION["rol"] !== "Paciente") {
    exit("No tienes permiso para acceder a esta página.");
}

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";
require "verificarCuentaActiva.php";

// OBTENER LA FECHA Y HORA ACTUALES DE MÉXICO
date_default_timezone_set("America/Mexico_City");
$ahora = date("Y-m-d H:i:s");

// BUSCAR TODAS LAS PRÓXIMAS CITAS ACTIVAS DEL PACIENTE
$sqlCita = "SELECT c.id, c.inicio, c.fin, c.link_cita,
                   modalidad.descripcion AS modalidad,
                   persona.nombre_completo AS nutriologo,
                   consultorio.nombre_consultorio,
                   direccion.calle, direccion.numero_ext, direccion.numero_int,
                   direccion.colonia, direccion.municipio,
                   direccion.localidad, direccion.estado,
                   direccion.codigo_postal
    FROM tb_cita AS c
    INNER JOIN tb_paciente AS paciente
        ON c.id_tb_paciente = paciente.id
    INNER JOIN tb_nutriologo AS nutriologo
        ON c.id_tb_nutriologo = nutriologo.id
    INNER JOIN tb_usuario AS usuario_nutriologo
        ON nutriologo.id_tb_usuario = usuario_nutriologo.id
    INNER JOIN tb_persona AS persona
        ON usuario_nutriologo.id_tb_persona = persona.id
    INNER JOIN cat_cita_modalidad AS modalidad
        ON c.id_cat_cita_modalidad = modalidad.id
    LEFT JOIN cat_consultorio AS consultorio
    ON c.id_cat_consultorio = consultorio.id
    LEFT JOIN cat_direccion AS direccion
    ON consultorio.id_cat_direccion = direccion.id
    WHERE paciente.id_tb_usuario = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.inicio >= ?
    ORDER BY c.inicio, c.id";

$stmtCita = $db->prepare($sqlCita);
$stmtCita->bind_param("is", $_SESSION["usuario_id"], $ahora);
$stmtCita->execute();

$citas = $stmtCita->get_result();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MisCistas</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body>
<?php require "components/mensaje.php"; ?>
    <!-- MOSTRAR EL USUARIO QUE INICIÓ SESIÓN -->
<p>👤 <?php echo htmlspecialchars($_SESSION["nombre_usuario"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>

     <!-- BARRA DE NAVEGACIÓN DE MIS CITAS -->
<header class="navbar">
    <div class="logo">Nutrilife</div>

    <nav>
        <a href="index.php">Inicio</a>
        <a href="agendarCita.php">Agendar cita</a>
        <a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a>
    </nav>
</header>

    <section class="contenedorCita">
    <p class="tituloCita">
        Panel de Citas Clínicas
    </p>
    <p class="subtituloCita">
        Consulta tus próximas citas o agenda una nueva consulta de seguimiento
    </p>
    <div class="contenidoCita">
    <!-- PANEL DE LA IZQUIERDA -->
        <main class="form_Cita">

    <?php if ($citas->num_rows > 0): ?>

        <h3>Tus próximas citas activas</h3>

        <?php while ($cita = $citas->fetch_assoc()): ?>
        <article class="cita-paciente">

        <?php
        // PREPARAR LA FECHA Y HORA DE LA CITA
        $inicioCita = new DateTime($cita["inicio"]);
        ?>

        <div class="nutrioloCita">
            <div>
                <span>Nutriólogo(a)</span>
                <br>
                <b><?php echo htmlspecialchars($cita["nutriologo"]); ?></b>
            </div>
        </div>

        <div class="datosCita">
            <div class="infoCita">
                <span>FECHA PROGRAMADA</span>
                <br>
                <b><?php echo $inicioCita->format("d/m/Y"); ?></b>
            </div>

            <div class="infoCita">
                <span>HORA DE CONSULTA</span>
                <br>
                <b><?php echo $inicioCita->format("H:i"); ?></b>
            </div>

            <div class="infoCita">
                <span>MODALIDAD</span>
                <br>
                <strong><?php echo htmlspecialchars($cita["modalidad"]); ?></strong>
            </div>
        </div>

        <!-- MOSTRAR EL CONSULTORIO Y LA DIRECCIÓN DE LA CITA -->
<?php if (!empty($cita["nombre_consultorio"])): ?>

    <?php
    $direccionCita = array_filter([
        $cita["calle"],
        $cita["numero_ext"],
        $cita["numero_int"],
        $cita["colonia"],
        $cita["municipio"],
        $cita["localidad"],
        $cita["estado"],
        $cita["codigo_postal"]
    ], function ($dato) {
        return $dato !== null && $dato !== "";
    });
    ?>

    <p>
        <strong>Consultorio:</strong>
        <?php echo htmlspecialchars($cita["nombre_consultorio"], ENT_QUOTES, "UTF-8"); ?>
    </p>

    <p>
        <strong>Dirección:</strong>
        <?php echo htmlspecialchars(implode(", ", $direccionCita), ENT_QUOTES, "UTF-8"); ?>
    </p>

<?php endif; ?>

        <div class="btnMisCitas">
    <form action="cancelarCita.php" method="post"
          data-confirmacion="¿Deseas cancelar esta cita?&#10;&#10;Puedes cancelar sin cargo hasta 24 horas antes. Si faltan menos de 24 horas, deberás pagar la consulta y, si ya la pagaste, no será reembolsable.">

        <input type="hidden" name="cita_id"
               value="<?php echo (int) $cita["id"]; ?>">

        <input type="hidden" name="token"
               value="<?php echo htmlspecialchars($_SESSION["token_cancelacion"]); ?>">

        <button type="submit" class="btnCancelarCita">
            Cancelar cita
        </button>
    </form>
</div>

        </article>
        <?php endwhile; ?>

    <?php else: ?>

        <h3>Sin cita agendada</h3>
        <p>No tienes próximas citas activas.</p>

    <?php endif; ?>

</main>

        
        <!-- SEGUNDO PANEL: INDICACIONES -->
        <aside class="panelIndicaciones">

            <h3>Indicaciones para tu Consulta</h3>

            <ul>
                <li>Si tu consulta es en línea, conéctate 5 minutos antes de tu horario.</li>
                <li>Ten a la mano tus estudios clínicos o pesajes recientes.</li>
                <li>Anota tus dudas principales sobre tu alimentación diaria.</li>
            </ul>

            <div class="recordatorios">
                <strong>Información de tu cita</strong>
                <p>Revisa la fecha y la hora de tu próxima consulta.</p>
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
