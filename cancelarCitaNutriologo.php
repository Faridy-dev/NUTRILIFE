<?php
require_once __DIR__ . "/components/funcionesMensaje.php";
session_start();

// PERMITIR LA ACCIÓN SOLO A UNA CUENTA DE NUTRIÓLOGO
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Nutriologo") {
    http_response_code(403);
    exit("No tienes permiso para cancelar esta cita.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Abre la página de Mis citas.");
}

// COMPROBAR EL TOKEN DEL FORMULARIO
$token = $_POST["token"] ?? "";
if (!is_string($token) || !isset($_SESSION["token_cancelacion_nutriologo"]) ||
    !hash_equals($_SESSION["token_cancelacion_nutriologo"], $token)) {
    http_response_code(403);
    exit("La solicitud de cancelación no es válida.");
}

$idCita = filter_input(INPUT_POST, "cita_id", FILTER_VALIDATE_INT);
if (!$idCita || $idCita < 1) {
    notificarYVolver("No se recibió una cita válida.", "citasNutriologo.php");
}

require "conexion.php";
require "verificarCuentaActiva.php";

// CANCELAR ÚNICAMENTE UNA CITA FUTURA QUE PERTENEZCA A LA CUENTA ACTIVA
date_default_timezone_set("America/Mexico_City");
$fechaCancelacion = date("Y-m-d H:i:s");
$idUsuario = (int) $_SESSION["usuario_id"];
$sqlCancelar = "UPDATE tb_cita AS c
    INNER JOIN tb_nutriologo AS n ON c.id_tb_nutriologo = n.id
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    INNER JOIN cat_rol AS r ON u.id_cat_rol = r.id
    SET c.cancelacion = ?
    WHERE c.id = ?
      AND n.id_tb_usuario = ?
      AND u.activo = 1
      AND r.descripcion = 'Nutriologo'
      AND r.activo = 1
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.inicio > ?";

$stmtCancelar = $db->prepare($sqlCancelar);
$stmtCancelar->bind_param("siis", $fechaCancelacion, $idCita, $idUsuario, $fechaCancelacion);
$stmtCancelar->execute();

if ($stmtCancelar->affected_rows !== 1) {
    notificarYVolver("La cita no está disponible para cancelar o no pertenece a tu cuenta.", "citasNutriologo.php");
}

// VOLVER A LA LISTA Y RECORDAR QUE DEBE AVISAR AL PACIENTE
unset($_SESSION["token_cancelacion_nutriologo"]);
$_SESSION["mensaje_usuario"] = "Cita cancelada correctamente. Recuerda avisar al paciente; el sistema no envía avisos automáticos.";
header("Location: citasNutriologo.php");
exit;
