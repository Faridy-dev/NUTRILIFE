<?php
require_once __DIR__ . "/components/funcionesMensaje.php";

// COMPROBAR QUE EL NUTRIÓLOGO HAYA INICIADO SESIÓN
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE LOS DATOS LLEGUEN POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Abre la página de Mis horarios.");
}

// LA CONFIRMACIÓN TIENE SU PROPIO TOKEN; EL FORMULARIO INICIAL USA EL DEL HORARIO
if (empty($bloqueoConfirmado)) {
    $tokenHorario = $_POST["token_horario"] ?? "";
    if (!is_string($tokenHorario) || !isset($_SESSION["token_horario"]) || !hash_equals($_SESSION["token_horario"], $tokenHorario)) {
        http_response_code(403);
        exit("La solicitud no es válida.");
    }
}

// RECIBIR LOS DATOS DEL BLOQUEO
$fecha = $_POST["fecha_bloqueo"] ?? "";
$tipo = $_POST["tipo_bloqueo"] ?? "";
$inicio = $_POST["bloqueo_inicio"] ?? "";
$fin = $_POST["bloqueo_fin"] ?? "";

// USAR LA HORA DE MÉXICO PARA COMPARAR LAS FECHAS
date_default_timezone_set("America/Mexico_City");

// COMPROBAR QUE LA FECHA EXISTA Y TENGA EL FORMATO CORRECTO
$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);

if (!$fechaValida || $fechaValida->format("Y-m-d") !== $fecha) {
    notificarYVolver("Selecciona una fecha válida.", "horariosNutriologo.php");
}

// IMPEDIR QUE SE BLOQUEEN FECHAS PASADAS
if ($fecha < date("Y-m-d")) {
    notificarYVolver("No puedes bloquear una fecha pasada.", "horariosNutriologo.php");
}

// COMPROBAR QUE EL TIPO DE BLOQUEO SEA VÁLIDO
if ($tipo !== "dia_completo" && $tipo !== "horario") {
    notificarYVolver("Selecciona un tipo de bloqueo válido.", "horariosNutriologo.php");
}

// VALIDAR LAS HORAS SI SE ELIGIÓ UN HORARIO ESPECÍFICO
if ($tipo === "horario") {
    if ($inicio === "" || $fin === "") {
        notificarYVolver("Escribe la hora de inicio y la hora de fin.", "horariosNutriologo.php");
    }

    if ($fin <= $inicio) {
        notificarYVolver("La hora de fin debe ser posterior a la hora de inicio.", "horariosNutriologo.php");
    }
}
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

if (!$nutriologo) {
    exit("No se encontró el perfil del nutriólogo.");
}

$idNutriologo = $nutriologo["id"];

// RESERVAR EL PERFIL PARA QUE UNA CITA NUEVA NO SE GUARDE DURANTE LA COMPROBACIÓN
$db->begin_transaction();
$stmtCandado = $db->prepare("SELECT id FROM tb_nutriologo WHERE id = ? FOR UPDATE");
$stmtCandado->bind_param("i", $idNutriologo);
$stmtCandado->execute();
if (!$stmtCandado->get_result()->fetch_assoc()) {
    $db->rollback();
    notificarYVolver("No se encontró el perfil del nutriólogo.", "horariosNutriologo.php");
}

// PREPARAR LOS DATOS SEGÚN EL TIPO DE BLOQUEO
if ($tipo === "dia_completo") {
    $todoElDia = 1;
    $horaInicio = null;
    $horaFin = null;
} else {
    $todoElDia = 0;
    $horaInicio = $inicio;
    $horaFin = $fin;
}

// PREPARAR EL INTERVALO QUE SE QUIERE BLOQUEAR
if ($todoElDia === 1) {
    $inicioBloqueo = $fecha . " 00:00:00";

    $diaSiguiente = new DateTime($fecha);
    $diaSiguiente->modify("+1 day");
    $finBloqueo = $diaSiguiente->format("Y-m-d") . " 00:00:00";
} else {
    $inicioBloqueo = $fecha . " " . $horaInicio . ":00";
    $finBloqueo = $fecha . " " . $horaFin . ":00";
}

// BUSCAR CITAS ACTIVAS QUE SE CRUCEN CON EL BLOQUEO
$sqlCitas = "SELECT c.id, c.inicio, c.fin, p.nombre_completo
    FROM tb_cita AS c
    INNER JOIN tb_paciente AS paciente ON c.id_tb_paciente = paciente.id
    INNER JOIN tb_usuario AS usuario ON paciente.id_tb_usuario = usuario.id
    INNER JOIN tb_persona AS p ON usuario.id_tb_persona = p.id
    WHERE c.id_tb_nutriologo = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.inicio < ?
      AND c.fin > ?
    ORDER BY c.inicio, c.id";

$stmtCitas = $db->prepare($sqlCitas);
$stmtCitas->bind_param("iss", $idNutriologo, $finBloqueo, $inicioBloqueo);
$stmtCitas->execute();

$citasCoincidentes = $stmtCitas->get_result()->fetch_all(MYSQLI_ASSOC);
$huellaCitas = hash("sha256", json_encode($citasCoincidentes));

if (!empty($bloqueoConfirmado) && (!isset($pendiente["huella_citas"]) || !hash_equals($pendiente["huella_citas"], $huellaCitas))) {
    $db->rollback();
    unset($_SESSION["bloqueo_pendiente"]);
    notificarYVolver("Las citas cambiaron. Revisa el bloqueo y vuelve a intentarlo.", "horariosNutriologo.php");
}


// MOSTRAR EN MIS HORARIOS LAS CITAS QUE COINCIDEN CON EL BLOQUEO
if (count($citasCoincidentes) > 0 && empty($bloqueoConfirmado)) {
    $token = bin2hex(random_bytes(32));
    $_SESSION["bloqueo_pendiente"] = [
        "fecha" => $fecha,
        "tipo" => $tipo,
        "inicio" => $inicio,
        "fin" => $fin,
        "token" => $token,
        "huella_citas" => $huellaCitas
    ];
    $_SESSION["aviso_horario"] = [
        "tipo" => "bloqueo",
        "token" => $token,
        "citas" => $citasCoincidentes
    ];
    $db->rollback();
    header("Location: horariosNutriologo.php");
    exit;
}
// GUARDAR EL BLOQUEO DEL NUTRIÓLOGO
$sqlBloqueo = "INSERT INTO tb_nutriologo_horario_evento
    (id_tb_nutriologo, fecha, todo_el_dia, hora_inicia, hora_final,
     para_todos, cita_en_linea, cita_presencial)
    VALUES (?, ?, ?, ?, ?, 1, 1, 1)";

$stmtBloqueo = $db->prepare($sqlBloqueo);
$stmtBloqueo->bind_param(
    "isiss",
    $idNutriologo,
    $fecha,
    $todoElDia,
    $horaInicio,
    $horaFin
);

$stmtBloqueo->execute();
$db->commit();

// ELIMINAR LA CONFIRMACIÓN TEMPORAL
unset($_SESSION["bloqueo_pendiente"]);

$_SESSION["mensaje_horario"] = "Bloqueo guardado correctamente.";
header("Location: horariosNutriologo.php");
exit;
