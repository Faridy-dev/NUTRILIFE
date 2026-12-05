<?php
require_once __DIR__ . "/components/funcionesMensaje.php";

// COMPROBAR QUE HAYA UNA SESIÓN DE NUTRIÓLOGO
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Nutriologo") {
    http_response_code(403);
    exit("No tienes permiso para quitar horarios.");
}

// COMPROBAR QUE LA SOLICITUD LLEGUE POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Abre la página de Mis horarios.");
}

// COMPROBAR EL TOKEN DE SEGURIDAD
$token = $_POST["token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["token_horario"]) ||
    !hash_equals($_SESSION["token_horario"], $token)
) {
    http_response_code(403);
    exit("La solicitud no es válida.");
}

// CONECTAR Y COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "conexion.php";
require "verificarCuentaActiva.php";

// RECIBIR Y VALIDAR EL HORARIO SELECCIONADO
$idHorario = filter_input(INPUT_POST, "horario_id", FILTER_VALIDATE_INT);

if (!$idHorario || $idHorario < 1) {
    exit("No se recibió un horario válido.");
}

// INICIAR LA TRANSACCIÓN PARA REVISAR EL HORARIO
$db->begin_transaction();

// BLOQUEAR TEMPORALMENTE EL PERFIL DEL NUTRIÓLOGO
$sqlCandado = "SELECT id
    FROM tb_nutriologo
    WHERE id_tb_usuario = ?
    FOR UPDATE";

$stmtCandado = $db->prepare($sqlCandado);
$stmtCandado->bind_param("i", $_SESSION["usuario_id"]);
$stmtCandado->execute();

if (!$stmtCandado->get_result()->fetch_assoc()) {
    $db->rollback();
    exit("No se encontró tu perfil de nutriólogo.");
}

// BUSCAR EL HORARIO SOLO SI PERTENECE AL NUTRIÓLOGO
$sqlHorario = "SELECT h.id, h.id_tb_nutriologo,
                      h.hora_inicial, h.hora_final,
                      h.lunes, h.martes, h.miercoles, h.jueves,
                      h.viernes, h.sabado, h.domingo
    FROM tb_nutriologo_horario AS h
    INNER JOIN tb_nutriologo AS n ON h.id_tb_nutriologo = n.id
    WHERE h.id = ?
      AND n.id_tb_usuario = ?
      AND h.activo = 1";

$stmtHorario = $db->prepare($sqlHorario);
$stmtHorario->bind_param("ii", $idHorario, $_SESSION["usuario_id"]);
$stmtHorario->execute();

$horario = $stmtHorario->get_result()->fetch_assoc();

if (!$horario) {
     $db->rollback();
    notificarYVolver("No se encontró ese horario en tu cuenta.", "horariosNutriologo.php");
}

// BUSCAR CITAS QUE COINCIDAN CON ESTE HORARIO SEMANAL
$sqlCitas = "SELECT c.id, c.inicio, c.fin
    FROM tb_cita AS c
    INNER JOIN tb_nutriologo_horario AS h
        ON c.id_tb_nutriologo = h.id_tb_nutriologo
    WHERE h.id = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.fin > NOW()
      AND TIME(c.inicio) < h.hora_final
      AND TIME(c.fin) > h.hora_inicial
      AND (
          (DAYOFWEEK(c.inicio) = 1 AND h.domingo = 1) OR
          (DAYOFWEEK(c.inicio) = 2 AND h.lunes = 1) OR
          (DAYOFWEEK(c.inicio) = 3 AND h.martes = 1) OR
          (DAYOFWEEK(c.inicio) = 4 AND h.miercoles = 1) OR
          (DAYOFWEEK(c.inicio) = 5 AND h.jueves = 1) OR
          (DAYOFWEEK(c.inicio) = 6 AND h.viernes = 1) OR
          (DAYOFWEEK(c.inicio) = 7 AND h.sabado = 1)
      )
    ORDER BY c.inicio, c.id";

$stmtCitas = $db->prepare($sqlCitas);
$stmtCitas->bind_param("i", $idHorario);
$stmtCitas->execute();

// OBTENER TODAS LAS CITAS QUE COINCIDEN CON EL HORARIO
$citasPendientes = $stmtCitas->get_result()->fetch_all(MYSQLI_ASSOC);

// CREAR UNA HUELLA DE LAS CITAS ENCONTRADAS
$huellaCitas = hash("sha256", json_encode($citasPendientes));

// COMPROBAR QUE LA CONFIRMACIÓN COINCIDA CON EL AVISO
if (($_POST["confirmar"] ?? "") === "1") {
    $confirmacion = $_SESSION["confirmacion_horario"] ?? null;

    if (
        !$confirmacion ||
        $confirmacion["horario_id"] !== $idHorario ||
        !hash_equals($confirmacion["huella_citas"], $huellaCitas)
    ) {
        unset($_SESSION["confirmacion_horario"]);
        $db->rollback();
        notificarYVolver("Las citas cambiaron. Vuelve a Mis horarios e intenta de nuevo.", "horariosNutriologo.php");
    }
}


// QUITAR EL HORARIO SI NO HAY CITAS O SI SE CONFIRMÓ EL AVISO
if (count($citasPendientes) === 0 || ($_POST["confirmar"] ?? "") === "1") {
    try {
        $sqlQuitar = "UPDATE tb_nutriologo_horario AS h
            INNER JOIN tb_nutriologo AS n ON h.id_tb_nutriologo = n.id
            SET h.activo = 0
            WHERE h.id = ?
              AND n.id_tb_usuario = ?
              AND h.activo = 1";

        $stmtQuitar = $db->prepare($sqlQuitar);
        $stmtQuitar->bind_param("ii", $idHorario, $_SESSION["usuario_id"]);
        $stmtQuitar->execute();

        if ($stmtQuitar->affected_rows !== 1) {
            $db->rollback();
            notificarYVolver("No se pudo quitar el horario.", "horariosNutriologo.php");
        }

        $db->commit();
        unset($_SESSION["confirmacion_horario"]);

        $_SESSION["mensaje_horario"] = "Horario quitado correctamente.";
        header("Location: horariosNutriologo.php");
        exit;
    } catch (mysqli_sql_exception $error) {
        $db->rollback();
        notificarYVolver("No se pudo quitar el horario.", "horariosNutriologo.php");
    }
}

// LIBERAR LA TRANSACCIÓN ANTES DE MOSTRAR EL AVISO
$db->rollback();

// RECORDAR LAS CITAS MOSTRADAS Y ABRIR EL AVISO EN MIS HORARIOS
$_SESSION["confirmacion_horario"] = [
    "horario_id" => $idHorario,
    "huella_citas" => $huellaCitas
];
$_SESSION["aviso_horario"] = [
    "tipo" => "quitar",
    "horario_id" => $idHorario,
    "token" => $_SESSION["token_horario"],
    "citas" => $citasPendientes
];
header("Location: horariosNutriologo.php");
exit;
