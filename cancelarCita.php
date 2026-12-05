<?php
require_once __DIR__ . "/components/funcionesMensaje.php";

session_start();

// COMPROBAR LA SESIÓN Y EL ROL
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Paciente") {
    http_response_code(403);
    exit("No tienes permiso para cancelar esta cita.");
}

// COMPROBAR QUE LA SOLICITUD LLEGUE POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Abre la página de Mis citas.");
}

// COMPROBAR EL TOKEN DEL FORMULARIO
$token = $_POST["token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["token_cancelacion"]) ||
    !hash_equals($_SESSION["token_cancelacion"], $token)
) {
    http_response_code(403);
    exit("La solicitud de cancelación no es válida.");
}

// RECIBIR EL IDENTIFICADOR DE LA CITA
$idCita = filter_input(INPUT_POST, "cita_id", FILTER_VALIDATE_INT);

if (!$idCita || $idCita < 1) {
    notificarYVolver("No se recibió una cita válida.", "misCitas.php");
}

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";
require "verificarCuentaActiva.php";

// BUSCAR LA CITA SOLO SI PERTENECE AL PACIENTE
$sqlCita = "SELECT c.id, c.inicio
    FROM tb_cita AS c
    INNER JOIN tb_paciente AS p ON c.id_tb_paciente = p.id
    WHERE c.id = ?
      AND p.id_tb_usuario = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL";

$stmtCita = $db->prepare($sqlCita);
$stmtCita->bind_param("ii", $idCita, $_SESSION["usuario_id"]);
$stmtCita->execute();

$cita = $stmtCita->get_result()->fetch_assoc();

if (!$cita) {
    notificarYVolver("No se encontró una cita activa para esta cuenta.", "misCitas.php");
}

// COMPROBAR CUÁNTO FALTA PARA LA CITA
date_default_timezone_set("America/Mexico_City");

$ahora = new DateTime();
$inicioCita = new DateTime($cita["inicio"]);

$segundosRestantes = $inicioCita->getTimestamp() - $ahora->getTimestamp();

if ($segundosRestantes <= 0) {
    notificarYVolver("No se puede cancelar una cita que ya comenzó o pasó.", "misCitas.php");
}

// SABER SI FALTAN MENOS DE 24 HORAS
$cancelacionTardia = $segundosRestantes < 24 * 60 * 60;

$fechaCancelacion = $ahora->format("Y-m-d H:i:s");
$idUsuario = (int) $_SESSION["usuario_id"];

// REGISTRAR LA CANCELACIÓN SOLO PARA EL PACIENTE DUEÑO DE LA CITA
$sqlCancelar = "UPDATE tb_cita AS c
    INNER JOIN tb_paciente AS p ON c.id_tb_paciente = p.id
    SET c.cancelacion = ?
    WHERE c.id = ?
      AND p.id_tb_usuario = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.inicio > ?";

$stmtCancelar = $db->prepare($sqlCancelar);
$stmtCancelar->bind_param(
    "siis",
    $fechaCancelacion,
    $idCita,
    $idUsuario,
    $fechaCancelacion
);
$stmtCancelar->execute();

if ($stmtCancelar->affected_rows !== 1) {
    notificarYVolver("La cita ya no está disponible para cancelar.", "misCitas.php");
}

// EVITAR QUE SE VUELVA A USAR LA MISMA CONFIRMACIÓN
unset($_SESSION["token_cancelacion"]);

$_SESSION["mensaje_usuario"] = "Cita cancelada correctamente.";

if ($cancelacionTardia) {
    $_SESSION["mensaje_usuario"] .= " La cancelación se realizó con menos de 24 horas. La consulta debe pagarse y, si ya fue pagada, no es reembolsable.";
}

header("Location: misCitas.php");
exit;
