<?php
// MODIFICAR UN BLOQUE SEMANAL DEL NUTRIÓLOGO
require_once __DIR__ . "/components/funcionesMensaje.php";
session_start();
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}
if ($_SESSION["rol"] !== "Nutriologo") {
    http_response_code(403);
    exit("No tienes permiso para editar horarios.");
}
require "conexion.php";
require "verificarCuentaActiva.php";
if (empty($_SESSION["token_horario"])) $_SESSION["token_horario"] = bin2hex(random_bytes(32));
date_default_timezone_set("America/Mexico_City");
$nombresDias = ["lunes" => "Lunes", "martes" => "Martes", "miercoles" => "Miércoles", "jueves" => "Jueves", "viernes" => "Viernes", "sabado" => "Sábado", "domingo" => "Domingo"];
$idHorario = filter_var($_SERVER["REQUEST_METHOD"] === "POST" ? ($_POST["id"] ?? null) : ($_GET["id"] ?? null), FILTER_VALIDATE_INT);
if (!$idHorario || $idHorario < 1) notificarYVolver("Selecciona un horario válido.", "horariosNutriologo.php");

// PARA MODIFICAR, RESERVAR EL PERFIL QUE TAMBIÉN SE USA AL AGENDAR CITAS
$esPost = $_SERVER["REQUEST_METHOD"] === "POST";
if ($esPost) {
    $token = $_POST["token"] ?? "";
    if (!is_string($token) || !hash_equals($_SESSION["token_horario"], $token)) {
        http_response_code(403);
        exit("La solicitud no es válida.");
    }
    $db->begin_transaction();
    $stmt = $db->prepare("SELECT id FROM tb_nutriologo WHERE id_tb_usuario = ? FOR UPDATE");
    $stmt->bind_param("i", $_SESSION["usuario_id"]);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        $db->rollback();
        notificarYVolver("No se encontró tu perfil de nutriólogo.", "horariosNutriologo.php");
    }
}
$sql = "SELECT h.* FROM tb_nutriologo_horario h INNER JOIN tb_nutriologo n ON n.id = h.id_tb_nutriologo WHERE h.id = ? AND n.id_tb_usuario = ? AND h.activo = 1";
$stmt = $db->prepare($sql);
$stmt->bind_param("ii", $idHorario, $_SESSION["usuario_id"]);
$stmt->execute();
$horario = $stmt->get_result()->fetch_assoc();
if (!$horario) {
    if ($esPost) $db->rollback();
    notificarYVolver("No se encontró ese horario en tu cuenta.", "horariosNutriologo.php");
}
$dias = [];
foreach ($nombresDias as $campo => $nombre) if ($horario[$campo]) $dias[] = $campo;
$desde = substr($horario["hora_inicial"], 0, 5);
$hasta = substr($horario["hora_final"], 0, 5);
$errorFormulario = "";
$citasAfectadas = [];
$mostrarConfirmacion = false;

if ($esPost) {
    $dias = $_POST["dias"] ?? [];
    $desde = $_POST["desde"] ?? "";
    $hasta = $_POST["hasta"] ?? "";
    if (!is_array($dias) || !$dias || count($dias) > 7 ||
        count(array_filter($dias, "is_string")) !== count($dias) || array_diff($dias, array_keys($nombresDias)) ||
        !is_string($desde) || !is_string($hasta) ||
        !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $desde) ||
        !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $hasta) || $hasta <= $desde) {
        $db->rollback();
        notificarYVolver("Selecciona días y un rango de horas válido.", "editarHorario.php?id=" . $idHorario);
    }
    $dias = array_values(array_unique($dias));
    $stmt = $db->prepare("SELECT * FROM tb_nutriologo_horario WHERE id_tb_nutriologo = ? AND activo = 1 AND id <> ?");
    $stmt->bind_param("ii", $horario["id_tb_nutriologo"], $idHorario);
    $stmt->execute();
    $otros = $stmt->get_result();
    while ($otro = $otros->fetch_assoc()) {
        foreach ($dias as $dia) {
            if ($otro[$dia] && $desde < substr($otro["hora_final"], 0, 5) && substr($otro["hora_inicial"], 0, 5) < $hasta) {
                $db->rollback();
                notificarYVolver("El horario se encimaría con otro que ya tienes guardado.", "editarHorario.php?id=" . $idHorario);
            }
        }
    }
    // DETECTAR CITAS QUE EL CAMBIO DEJARÍA FUERA DEL HORARIO
    $fechaActual = date("Y-m-d H:i:s");
    $stmt = $db->prepare("SELECT c.id, c.inicio, c.fin, p.nombre_completo FROM tb_cita c INNER JOIN tb_paciente pa ON pa.id = c.id_tb_paciente INNER JOIN tb_usuario u ON u.id = pa.id_tb_usuario INNER JOIN tb_persona p ON p.id = u.id_tb_persona WHERE c.id_tb_nutriologo = ? AND c.activo = 1 AND c.cancelacion IS NULL AND c.fin > ? ORDER BY c.inicio, c.id");
    $stmt->bind_param("is", $horario["id_tb_nutriologo"], $fechaActual);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $clavesDias = [1 => "lunes", 2 => "martes", 3 => "miercoles", 4 => "jueves", 5 => "viernes", 6 => "sabado", 7 => "domingo"];
    while ($cita = $resultado->fetch_assoc()) {
        $inicioCita = new DateTime($cita["inicio"]);
        $finCita = new DateTime($cita["fin"]);
        $dia = $clavesDias[(int) $inicioCita->format("N")];
        $fecha = $inicioCita->format("Y-m-d");
        $inicioAnterior = new DateTime($fecha . " " . $horario["hora_inicial"]);
        $finAnterior = new DateTime($fecha . " " . $horario["hora_final"]);
        $inicioNuevo = new DateTime($fecha . " " . $desde);
        $finNuevo = new DateTime($fecha . " " . $hasta);
        if ($horario[$dia] && $inicioCita < $finAnterior && $finCita > $inicioAnterior &&
            (!in_array($dia, $dias, true) || $inicioCita < $inicioNuevo || $finCita > $finNuevo)) {
            $citasAfectadas[] = $cita;
        }
    }
    $huella = hash("sha256", json_encode([$idHorario, $desde, $hasta, $dias, $citasAfectadas]));
    $confirmar = ($_POST["confirmar"] ?? "") === "1";
    $pendiente = $_SESSION["edicion_horario"] ?? null;
    if ($confirmar && (!$pendiente || !hash_equals($pendiente, $huella))) {
        unset($_SESSION["edicion_horario"]);
        $db->rollback();
        notificarYVolver("Las citas o los datos cambiaron. Revisa el horario y vuelve a intentarlo.", "editarHorario.php?id=" . $idHorario);
    }
    if ($citasAfectadas && !$confirmar) {
        $_SESSION["edicion_horario"] = $huella;
        $db->rollback();
        $mostrarConfirmacion = true;
    } else {
        $valores = [];
        foreach ($nombresDias as $campo => $nombre) $valores[$campo] = in_array($campo, $dias, true) ? 1 : 0;
        try {
            $sql = "UPDATE tb_nutriologo_horario SET hora_inicial = ?, hora_final = ?, lunes = ?, martes = ?, miercoles = ?, jueves = ?, viernes = ?, sabado = ?, domingo = ? WHERE id = ? AND id_tb_nutriologo = ? AND activo = 1";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssiiiiiiiii", $desde, $hasta, $valores["lunes"], $valores["martes"], $valores["miercoles"], $valores["jueves"], $valores["viernes"], $valores["sabado"], $valores["domingo"], $idHorario, $horario["id_tb_nutriologo"]);
            $stmt->execute();
            $db->commit();
            unset($_SESSION["edicion_horario"]);
            $_SESSION["mensaje_horario"] = "Horario actualizado correctamente. Las citas existentes no se cancelaron.";
            header("Location: horariosNutriologo.php");
            exit;
        } catch (Throwable $error) {
            $db->rollback();
            notificarYVolver("No se pudo actualizar el horario.", "horariosNutriologo.php");
        }
    }
}
function escaparHorario($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Editar horario - Nutrilife</title><link rel="stylesheet" href="css/styles.css"><link rel="stylesheet" href="css/horarios-nutriologo.css"><script src="js/mensajes.js" defer></script></head>
<body><?php require "components/mensaje.php"; ?>
<p>👤 <?php echo escaparHorario($_SESSION["nombre_usuario"] ?? ""); ?></p>
<header class="navbar"><div class="logo">Nutrilife</div><nav><a href="index.php">Inicio</a><a href="horariosNutriologo.php">Mis horarios</a><a href="citasNutriologo.php">Mis citas</a><a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a></nav></header>
<main class="contenedorCita"><h1>Editar horario semanal</h1><p>Los cambios se aplican a todos los días seleccionados en este bloque.</p>
<section class="form_Cita"><form class="formulario-nutriologo" method="post">
<input type="hidden" name="token" value="<?php echo escaparHorario($_SESSION["token_horario"]); ?>"><input type="hidden" name="id" value="<?php echo (int) $idHorario; ?>">
<fieldset><legend>Días laborales</legend><?php foreach ($nombresDias as $campo => $nombre): ?> <label><input type="checkbox" name="dias[]" value="<?php echo $campo; ?>" <?php echo in_array($campo, $dias, true) ? "checked" : ""; ?>> <?php echo $nombre; ?></label><?php endforeach; ?></fieldset>
<label for="desde">Desde</label><input id="desde" name="desde" type="time" value="<?php echo escaparHorario($desde); ?>" required>
<label for="hasta">Hasta</label><input id="hasta" name="hasta" type="time" value="<?php echo escaparHorario($hasta); ?>" required>
<button type="submit">Guardar cambios</button></form><p><a class="boton-accion boton-accion-secundario" href="horariosNutriologo.php">Volver a Mis horarios</a></p></section></main>
<?php if ($mostrarConfirmacion): ?>
<dialog id="avisoEdicion" class="ventana-mensaje ventana-citas"><div class="icono-mensaje">!</div><h2>Hay citas programadas</h2><p>Estas citas quedarían fuera del horario. No se cancelarán automáticamente; deberás avisar a los pacientes y reprogramarlas.</p>
<ul class="lista-citas-aviso"><?php foreach ($citasAfectadas as $cita): ?><li><?php echo escaparHorario($cita["nombre_completo"] . " — " . $cita["inicio"] . " a " . $cita["fin"]); ?></li><?php endforeach; ?></ul>
<div class="acciones-ventana-mensaje"><button type="button" class="boton-cancelar-mensaje" onclick="document.getElementById('avisoEdicion').close()">Volver</button>
<form method="post"><input type="hidden" name="token" value="<?php echo escaparHorario($_SESSION["token_horario"]); ?>"><input type="hidden" name="id" value="<?php echo (int) $idHorario; ?>"><input type="hidden" name="desde" value="<?php echo escaparHorario($desde); ?>"><input type="hidden" name="hasta" value="<?php echo escaparHorario($hasta); ?>"><input type="hidden" name="confirmar" value="1"><?php foreach ($dias as $dia): ?><input type="hidden" name="dias[]" value="<?php echo escaparHorario($dia); ?>"><?php endforeach; ?><button type="submit">Sí, guardar cambios</button></form></div></dialog><script>document.getElementById("avisoEdicion").showModal();</script>
<?php endif; ?></body></html>
