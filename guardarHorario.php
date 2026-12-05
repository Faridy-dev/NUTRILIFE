<?php
require_once __DIR__ . "/components/funcionesMensaje.php";

// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// SOLO EL NUTRIÓLOGO PUEDE GUARDAR HORARIOS
if ($_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE LOS DATOS LLEGUEN POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Abre la página de Mis horarios.");
}

// COMPROBAR QUE EL FORMULARIO PERTENEZCA A LA SESIÓN
$token = $_POST["token"] ?? "";
if (!is_string($token) || !isset($_SESSION["token_horario"]) || !hash_equals($_SESSION["token_horario"], $token)) {
    http_response_code(403);
    exit("La solicitud no es válida.");
}

// RECIBIR LOS DÍAS Y LOS DOS BLOQUES
$dias = $_POST["dias"] ?? [];
$inicio1 = $_POST["inicio_1"] ?? "";
$fin1 = $_POST["fin_1"] ?? "";
$inicio2 = $_POST["inicio_2"] ?? "";
$fin2 = $_POST["fin_2"] ?? "";

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "verificarCuentaActiva.php";

// BUSCAR EL PERFIL DEL NUTRIÓLOGO QUE INICIÓ SESIÓN
$sql = "SELECT id FROM tb_nutriologo WHERE id_tb_usuario = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $_SESSION["usuario_id"]);
$stmt->execute();

$resultado = $stmt->get_result();
$nutriologo = $resultado->fetch_assoc();

// COMPROBAR QUE EXISTA EL PERFIL
if (!$nutriologo) {
    exit("No se encontró el perfil del nutriólogo.");
}

$idNutriologo = $nutriologo["id"];

// COMPROBAR QUE SE HAYA ELEGIDO AL MENOS UN DÍA
if (!is_array($dias) || !$dias || count($dias) > 7 ||
    count(array_filter($dias, "is_string")) !== count($dias) ||
    array_diff($dias, ["lunes", "martes", "miercoles", "jueves", "viernes", "sabado", "domingo"])) {
    notificarYVolver("Selecciona al menos un día laboral.", "horariosNutriologo.php");
}

// COMPROBAR QUE EL PRIMER BLOQUE ESTÉ COMPLETO Y EN ORDEN
if (!is_string($inicio1) || !is_string($fin1) ||
    !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $inicio1) ||
    !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $fin1) || $fin1 <= $inicio1) {
    notificarYVolver("Revisa las horas del bloque 1.", "horariosNutriologo.php");
}

// COMPROBAR EL SEGUNDO BLOQUE SI SE LLENÓ ALGUNO DE SUS CAMPOS
if (!is_string($inicio2) || !is_string($fin2)) {
    notificarYVolver("Revisa las horas del bloque 2.", "horariosNutriologo.php");
}
if ($inicio2 !== "" || $fin2 !== "") {
    if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $inicio2) ||
        !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $fin2) || $fin2 <= $inicio2) {
        notificarYVolver("Revisa las horas del bloque 2.", "horariosNutriologo.php");
    }

    // EVITAR QUE LOS DOS BLOQUES SE ENCIMEN
    if ($inicio1 < $fin2 && $inicio2 < $fin1) {
        notificarYVolver("Los bloques de horario no deben encimarse.", "horariosNutriologo.php");
    }
}

// INDICAR QUÉ DÍAS FUERON SELECCIONADOS
$lunes = in_array("lunes", $dias) ? 1 : 0;
$martes = in_array("martes", $dias) ? 1 : 0;
$miercoles = in_array("miercoles", $dias) ? 1 : 0;
$jueves = in_array("jueves", $dias) ? 1 : 0;
$viernes = in_array("viernes", $dias) ? 1 : 0;
$sabado = in_array("sabado", $dias) ? 1 : 0;
$domingo = in_array("domingo", $dias) ? 1 : 0;

// RESERVAR EL PERFIL ANTES DE COMPROBAR Y GUARDAR LOS HORARIOS
$db->begin_transaction();
$stmtCandado = $db->prepare("SELECT id FROM tb_nutriologo WHERE id = ? FOR UPDATE");
$stmtCandado->bind_param("i", $idNutriologo);
$stmtCandado->execute();
if (!$stmtCandado->get_result()->fetch_assoc()) {
    $db->rollback();
    notificarYVolver("No se encontró el perfil del nutriólogo.", "horariosNutriologo.php");
}

// BUSCAR LOS HORARIOS ACTIVOS DEL NUTRIÓLOGO
$sqlExistentes = "SELECT hora_inicial, hora_final,
    lunes, martes, miercoles, jueves, viernes, sabado, domingo
    FROM tb_nutriologo_horario
    WHERE id_tb_nutriologo = ? AND activo = 1";

$stmtExistentes = $db->prepare($sqlExistentes);
$stmtExistentes->bind_param("i", $idNutriologo);
$stmtExistentes->execute();

$horariosExistentes = $stmtExistentes->get_result();

// REUNIR LOS BLOQUES QUE EL NUTRIÓLOGO ESCRIBIÓ
$bloques = [
    [$inicio1, $fin1]
];

if ($inicio2 !== "" && $fin2 !== "") {
    $bloques[] = [$inicio2, $fin2];
}

// AÑADIR LOS BLOQUES ADICIONALES QUE SE CAPTURARON
$iniciosExtra = $_POST["inicios_extra"] ?? [];
$finesExtra = $_POST["fines_extra"] ?? [];
if (!is_array($iniciosExtra) || !is_array($finesExtra) || count($iniciosExtra) !== count($finesExtra) || count($iniciosExtra) > 10) {
    $db->rollback();
    notificarYVolver("Revisa los bloques adicionales.", "horariosNutriologo.php");
}
foreach ($iniciosExtra as $indice => $inicioExtra) {
    $finExtra = $finesExtra[$indice] ?? "";
    if (!is_string($inicioExtra) || !is_string($finExtra) ||
        !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $inicioExtra) ||
        !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $finExtra) || $finExtra <= $inicioExtra) {
        $db->rollback();
        notificarYVolver("Revisa las horas de los bloques adicionales.", "horariosNutriologo.php");
    }
    $bloques[] = [$inicioExtra, $finExtra];
}
foreach ($bloques as $indice => $bloque) {
    foreach (array_slice($bloques, $indice + 1) as $otroBloque) {
        if ($bloque[0] < $otroBloque[1] && $otroBloque[0] < $bloque[1]) {
            $db->rollback();
            notificarYVolver("Los bloques de horario no deben encimarse.", "horariosNutriologo.php");
        }
    }
}

// REVISAR LOS HORARIOS QUE YA ESTÁN GUARDADOS
while ($horario = $horariosExistentes->fetch_assoc()) {
    foreach ($dias as $dia) {
        // COMPROBAR SI EL HORARIO EXISTENTE INCLUYE ESE DÍA
        if (isset($horario[$dia]) && $horario[$dia] == 1) {
            foreach ($bloques as $bloque) {
                $inicioExistente = substr($horario["hora_inicial"], 0, 5);
                $finExistente = substr($horario["hora_final"], 0, 5);

                if ($bloque[0] < $finExistente && $inicioExistente < $bloque[1]) {
                    $db->rollback();
                    notificarYVolver("El nuevo horario se encima con uno que ya tienes guardado.", "horariosNutriologo.php");
                }
            }
        }
    }
}

// PREPARAR LA CONSULTA PARA GUARDAR UN BLOQUE DE HORARIO
$sqlHorario = "INSERT INTO tb_nutriologo_horario
    (id_tb_nutriologo, hora_inicial, hora_final,
     lunes, martes, miercoles, jueves, viernes, sabado, domingo)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmtHorario = $db->prepare($sqlHorario);

// GUARDAR TODOS LOS BLOQUES JUNTOS
try {
    foreach ($bloques as $bloque) {
        $inicioBloque = $bloque[0];
        $finBloque = $bloque[1];

        $stmtHorario->bind_param(
            "issiiiiiii",
            $idNutriologo,
            $inicioBloque,
            $finBloque,
            $lunes,
            $martes,
            $miercoles,
            $jueves,
            $viernes,
            $sabado,
            $domingo
        );

        $stmtHorario->execute();
    }

    $db->commit();

// VOLVER A MIS HORARIOS CON EL MENSAJE DE ÉXITO
$_SESSION["mensaje_horario"] = "Horario guardado correctamente.";
header("Location: horariosNutriologo.php");
exit;

} catch (mysqli_sql_exception $error) {
    $db->rollback();
    notificarYVolver("No se pudo guardar el horario.", "horariosNutriologo.php");
}
