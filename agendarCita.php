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

//CONECTAR CON BASE DE DATOS
require "conexion.php";


// COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "verificarCuentaActiva.php";

// PROTEGER EL ENVÍO DE LA CITA
if (empty($_SESSION["token_cita"])) {
    $_SESSION["token_cita"] = bin2hex(random_bytes(32));
}

//CONSULTAR NUTRIOLOGOS CON CUENTA ACTIVA
$sqlNutriologos = "SELECT n.id, p.nombre_completo
    FROM tb_nutriologo AS n
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    INNER JOIN tb_persona AS p ON u.id_tb_persona = p.id
    WHERE u.activo = 1 AND n.acepta_citas = 1
    ORDER BY p.nombre_completo";

$nutriologos = $db->query($sqlNutriologos);

// CONSULTAR LOS CONSULTORIOS ACTIVOS CON DIRECCIÓN
$sqlConsultorios = "SELECT c.id, c.nombre_consultorio, nc.id_tb_nutriologo,
                           d.calle, d.numero_ext, d.numero_int, d.colonia,
                           d.municipio, d.localidad, d.estado,
                           d.codigo_postal
    FROM cat_consultorio AS c
    INNER JOIN tb_nutriologo_consultorio AS nc ON nc.id_cat_consultorio = c.id
    INNER JOIN cat_direccion AS d ON c.id_cat_direccion = d.id
    WHERE c.activo = 1
    ORDER BY c.nombre_consultorio";

$consultorios = $db->query($sqlConsultorios);

// BUSCAR EL PERFIL DEL NUTRIÓLOGO QUE INICIÓ SESIÓN
if ($_SESSION["rol"] === "Nutriologo") {
    $sqlMiPerfil = "SELECT n.id, p.nombre_completo
    FROM tb_nutriologo AS n
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    INNER JOIN tb_persona AS p ON u.id_tb_persona = p.id
    WHERE n.id_tb_usuario = ?";

    $stmtMiPerfil = $db->prepare($sqlMiPerfil);
    $stmtMiPerfil->bind_param("i", $_SESSION["usuario_id"]);
    $stmtMiPerfil->execute();

    $miPerfil = $stmtMiPerfil->get_result()->fetch_assoc();

    if (!$miPerfil) {
        exit("No se encontró tu perfil de nutriólogo.");
    }
}

// CONSULTAR LOS PACIENTES ACTIVOS SI ENTRÓ UN NUTRIÓLOGO
if ($_SESSION["rol"] === "Nutriologo") {
    $sqlPacientes = "SELECT paciente.id, persona.nombre_completo
        FROM tb_paciente AS paciente
        INNER JOIN tb_usuario AS usuario
            ON paciente.id_tb_usuario = usuario.id
        INNER JOIN tb_persona AS persona
            ON usuario.id_tb_persona = persona.id
        INNER JOIN cat_rol AS rol ON usuario.id_cat_rol = rol.id
        WHERE usuario.activo = 1
          AND rol.descripcion = 'Paciente' AND rol.activo = 1
        ORDER BY persona.nombre_completo";

    $pacientes = $db->query($sqlPacientes);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar cita</title>
    <link rel="stylesheet" href="css/styles.css">
   
    <script src="js/mensajes.js" defer></script>
</head>
<body>

<!-- MOSTRAR EL USUARIO QUE INICIÓ SESIÓN -->
<p>👤 <?php echo htmlspecialchars($_SESSION["nombre_usuario"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>

    <!-- BARRA DE NAVEGACIÓN PARA AGENDAR CITA -->
<header class="navbar">
    <div class="logo">Nutrilife</div>

    <nav>
        <a href="index.php">Inicio</a>

        <?php if ($_SESSION["rol"] === "Nutriologo"): ?>
            <a href="citasNutriologo.php">Mis citas</a>
        <?php else: ?>
            <a href="misCitas.php">Mis citas</a>
        <?php endif; ?>

        <a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a>
    </nav>
</header>

<section class="contenedorCita">
    <p class="tituloCita">
        Agendar cita con tu nutrióloga
    </p>
    <p class="subtituloCita">
    Selecciona la fecha y hora de la consulta
    </p>
    <div class="contenidoCita">
        <!-- FORMULARIO DE LA IZQUIERDA -->
        <main class="form_Cita">
        <input type="hidden" id="tokenCita" value="<?php echo htmlspecialchars($_SESSION["token_cita"], ENT_QUOTES, "UTF-8"); ?>">

        <!-- SELECCIONAR AL PACIENTE SI ENTRÓ UN NUTRIÓLOGO -->
<?php if ($_SESSION["rol"] === "Nutriologo"): ?>

    <label for="paciente">Selecciona al paciente:</label>

    <select id="paciente" name="paciente">
        <option value="">Selecciona una opción</option>

        <?php while ($paciente = $pacientes->fetch_assoc()): ?>
            <option value="<?php echo (int) $paciente["id"]; ?>">
                <?php echo htmlspecialchars($paciente["nombre_completo"]); ?>
            </option>
        <?php endwhile; ?>
    </select>

    <br><br>

<?php endif; ?>

       <!-- USAR EL PERFIL PROPIO O ELEGIR UN NUTRIÓLOGO -->
<?php if ($_SESSION["rol"] === "Nutriologo"): ?>

    <input type="hidden" id="nutriologo" name="nutriologo"
           value="<?php echo (int) $miPerfil["id"]; ?>">

<?php else: ?>

    <label for="nutriologo">Selecciona a tu nutriólogo:</label>

    <select id="nutriologo" name="nutriologo">
        <option value="">Selecciona una opción</option>

        <?php while ($nutriologo = $nutriologos->fetch_assoc()): ?>
            <option value="<?php echo (int) $nutriologo["id"]; ?>">
                <?php echo htmlspecialchars($nutriologo["nombre_completo"]); ?>
            </option>
        <?php endwhile; ?>
    </select>

<?php endif; ?>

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
                <button type="button" class="modalidad seleccionado" data-modalidad="en_linea">
                    <span class="iconoModalidad">💻</span>
                    <span>
                        <strong>En Línea (Videollamada)</strong>
                        <small>La nutrióloga te compartirá el enlace de acceso</small>
                    </span>
                </button>

                <button type="button" class="modalidad" data-modalidad="presencial">
                    <span class="iconoModalidad">🏥</span>
                    <span>
                        <strong>Presencial (Consultorio)</strong>
                        <small>Atención directa en clínica NutriLife</small>
                    </span>
                </button>

            </div>

            <!-- ELEGIR CONSULTORIO PARA UNA CITA PRESENCIAL -->
<div id="contenedorConsultorio" hidden>
    <label for="consultorio">Selecciona un consultorio:</label>

    <select id="consultorio" name="consultorio">
        <option value="">Selecciona una opción</option>

        <?php while ($consultorio = $consultorios->fetch_assoc()): ?>
            <option value="<?php echo (int) $consultorio["id"]; ?>" data-nutriologo="<?php echo (int) $consultorio["id_tb_nutriologo"]; ?>" hidden disabled
        data-direccion="<?php
            $direccion = array_filter([
                $consultorio["calle"],
                $consultorio["numero_ext"],
                $consultorio["numero_int"],
                $consultorio["colonia"],
                $consultorio["municipio"],
                $consultorio["localidad"],
                $consultorio["estado"],
                $consultorio["codigo_postal"]
            ], function ($dato) {
                return $dato !== null && $dato !== "";
            });

            echo htmlspecialchars(implode(", ", $direccion), ENT_QUOTES, "UTF-8");
        ?>">
                <?php echo htmlspecialchars($consultorio["nombre_consultorio"], ENT_QUOTES, "UTF-8"); ?>
            </option>
        <?php endwhile; ?>
    </select>
    <p id="avisoConsultorios" hidden></p>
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
    <div>
        <strong id="resumenNutriologo">
            <?php
            if ($_SESSION["rol"] === "Nutriologo") {
                echo htmlspecialchars($miPerfil["nombre_completo"], ENT_QUOTES, "UTF-8");
            } else {
                echo "Selecciona un nutriólogo";
            }
            ?>
        </strong>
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

                <!-- MOSTRAR EL CONSULTORIO EN EL RESUMEN -->
            <div id="resumenConsultorio" hidden>
               <p>🏥 <span>Consultorio:</span>
                <strong id="nombreConsultorio">Sin seleccionar</strong>
              </p>

              <p>📍 <span>Dirección:</span>
             <span id="direccionConsultorio"></span>
             </p>
        </div>
            </div>

            <div class="politicaCancelacion">
                <strong>📌 Política de Cancelación:</strong>
                <p>
                    Puedes cancelar sin cargo hasta 24 horas antes de la consulta.
                    Para cambiar la fecha, contacta a tu nutrióloga o nutriólogo.
                </p>
            </div>
        </aside>
    </div>
</section>
<script src="js/script.js"></script>
</body>
</html>
