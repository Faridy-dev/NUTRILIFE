<?php
// COMPROBAR QUE EL NUTRIÓLOGO HAYA INICIADO SESIÓN
session_start();
if (!isset($_SESSION['usuario_id'], $_SESSION['rol'])) {
    header('Location: iniciarSesion.html');
    exit;
}
if ($_SESSION['rol'] !== 'Nutriologo') {
    exit('No tienes permiso para acceder a esta página.');
}

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// CONSULTAR LOS HORARIOS DEL NUTRIÓLOGO QUE INICIÓ SESIÓN
$sql = "SELECT h.hora_inicial, h.hora_final,
               h.lunes, h.martes, h.miercoles, h.jueves,
               h.viernes, h.sabado, h.domingo
        FROM tb_nutriologo_horario AS h
        INNER JOIN tb_nutriologo AS n
            ON h.id_tb_nutriologo = n.id
        WHERE n.id_tb_usuario = ? AND h.activo = 1
        ORDER BY h.hora_inicial";

$stmt = $db->prepare($sql);
$stmt->bind_param("i", $_SESSION["usuario_id"]);
$stmt->execute();

$horarios = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis horarios - Nutrilife</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/horarios-nutriologo.css">
</head>
<body>
    <!-- BARRA DE NAVEGACIÓN DEL NUTRIÓLOGO -->
    <header class="navbar">
        <div class="logo">Nutrilife</div>
        <nav>
            <a href="index.php">Inicio</a>
            <a href="horariosNutriologo.php" aria-current="page">Mis horarios</a>
            <a href="agendarCita.php">Agendar cita</a>
            <a href="cerrarSesion.php">Cerrar sesión</a>
        </nav>
    </header>

    <main class="contenedorCita horarios-panel">
        <h1 class="tituloCita">Mis horarios de atención</h1>
        <p class="subtituloCita">Organiza tus días laborales y bloquea fechas cuando no estés disponible.</p>

        <div class="horarios-distribucion">
            <!-- HORARIO HABITUAL CON OPCIÓN DE HORARIOS PARTIDOS -->
            <section class="tarjeta-horarios">
                <h2>Horario semanal</h2>
                <p class="texto-ayuda">Selecciona los días y define uno o más bloques de atención.</p>
                <form action="guardarHorario.php" method="post">
                <fieldset class="dias-laborales">
                    <legend>Días laborales</legend>
                    <label><input type="checkbox" name="dias[]" value="lunes"> Lunes</label>
                    <label><input type="checkbox" name="dias[]" value="martes"> Martes</label>
                    <label><input type="checkbox" name="dias[]" value="miercoles"> Miércoles</label>
                    <label><input type="checkbox" name="dias[]" value="jueves"> Jueves</label>
                    <label><input type="checkbox" name="dias[]" value="viernes"> Viernes</label>
                    <label><input type="checkbox" name="dias[]" value="sabado"> Sábado</label>
                    <label><input type="checkbox" name="dias[]" value="domingo"> Domingo</label>
                </fieldset>

                <div class="titulo-bloques"><h3>Bloques de horario</h3><span>Para horarios partidos</span></div>
                <div class="fila-bloque">
                    <strong>Bloque 1</strong>
                    <label>Desde<input type="time" name="inicio_1"></label>
                    <label>Hasta<input type="time" name="fin_1"></label>
                </div>
                <div class="fila-bloque">
                    <strong>Bloque 2</strong>
                    <label>Desde<input type="time" name="inicio_2"></label>
                    <label>Hasta<input type="time" name="fin_2"></label>
                </div>
                <p class="texto-ayuda">Ejemplo: de 08:00 a 12:00 y de 15:00 a 18:00.</p>
                <div class="acciones-horario">
                    <button class="boton-secundario-horario" type="button" disabled>+ Agregar otro bloque</button>
                    <button class="boton-principal-horario" type="submit">Guardar horario</button>
                </div>
                </form>
            </section>

            <!-- RESUMEN DEL HORARIO GUARDADO -->
            <aside class="tarjeta-horarios resumen-horarios">
                <h2>Resumen semanal</h2>
                <p class="texto-ayuda">Aquí aparecerán tus días y horarios guardados.</p>
                <?php if ($horarios->num_rows > 0): ?>

    <?php while ($horario = $horarios->fetch_assoc()): ?>
        <div class="resumen-vacio">
            <strong>
                <?php
                // MOSTRAR LOS DÍAS SELECCIONADOS
                $nombresDias = [
                    "lunes" => "Lunes",
                    "martes" => "Martes",
                    "miercoles" => "Miércoles",
                    "jueves" => "Jueves",
                    "viernes" => "Viernes",
                    "sabado" => "Sábado",
                    "domingo" => "Domingo"
                ];

                $diasGuardados = [];

                foreach ($nombresDias as $campo => $nombre) {
                    if ($horario[$campo] == 1) {
                        $diasGuardados[] = $nombre;
                    }
                }

                echo htmlspecialchars(implode(", ", $diasGuardados));
                ?>
            </strong>

            <br>

            <?php
            // MOSTRAR LAS HORAS SIN LOS SEGUNDOS
            echo htmlspecialchars(substr($horario["hora_inicial"], 0, 5));
            echo " a ";
            echo htmlspecialchars(substr($horario["hora_final"], 0, 5));
            ?>
        </div>
    <?php endwhile; ?>

<?php else: ?>

    <div class="resumen-vacio">Aún no hay horarios para mostrar.</div>

<?php endif; ?>
            </aside>

            <!-- BLOQUEO DE UN DÍA COMPLETO O DE UN HORARIO ESPECÍFICO -->
            <section class="tarjeta-horarios">
                <h2>Bloquear fecha u horario</h2>
                <p class="texto-ayuda">Registra los días o las horas en los que no podrás atender.</p>
                <div class="campos-bloqueo">
                    <form action="guardarBloqueo.php" method="POST">
                    <label>Fecha<input type="date" name="fecha_bloqueo"></label>
                    <label>Tipo de bloqueo<select name="tipo_bloqueo"><option value="dia_completo">Todo el día</option><option value="horario">Horario específico</option></select></label>
                    <label>Desde<input type="time" name="bloqueo_inicio"></label>
                    <label>Hasta<input type="time" name="bloqueo_fin"></label>
                </div>
                <p class="texto-ayuda">Para bloquear un horario específico, indica la hora de inicio y de fin.</p>
                <div class="acciones-horario"><button class="boton-principal-horario" type="submit">Agregar bloqueo</button></div>
            </form>
            </section>

            <!-- LISTA DE FECHAS Y HORARIOS BLOQUEADOS -->
            <aside class="tarjeta-horarios">
                <h2>Próximos bloqueos</h2>
                <p class="texto-ayuda">Aquí aparecerán tus fechas y horarios bloqueados.</p>
                <div class="resumen-vacio">Aún no hay bloqueos para mostrar.</div>
            </aside>
        </div>
        <p class="nota-diseno">Vista de diseño: el guardado y las listas se conectarán con la base de datos después.</p>
    </main>
</body>
</html>
