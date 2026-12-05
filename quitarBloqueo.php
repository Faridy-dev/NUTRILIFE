<?php
// QUITAR UNA EXCEPCIÓN DE HORARIO DE LA PROPIA CUENTA
require_once __DIR__ . "/components/funcionesMensaje.php";
session_start();
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}
if ($_SESSION["rol"] !== "Nutriologo") {
    http_response_code(403);
    exit("No tienes permiso para quitar bloqueos.");
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Abre la página de Mis horarios.");
}
$token = $_POST["token"] ?? "";
if (!is_string($token) || !isset($_SESSION["token_horario"]) || !hash_equals($_SESSION["token_horario"], $token)) {
    http_response_code(403);
    exit("La solicitud no es válida.");
}
$idBloqueo = filter_input(INPUT_POST, "bloqueo_id", FILTER_VALIDATE_INT);
if (!$idBloqueo || $idBloqueo < 1) notificarYVolver("Selecciona un bloqueo válido.", "horariosNutriologo.php");
require "conexion.php";
require "verificarCuentaActiva.php";

// SOLO SE PUEDE QUITAR UN BLOQUEO DEL NUTRIÓLOGO QUE INICIÓ SESIÓN
$sql = "DELETE e FROM tb_nutriologo_horario_evento AS e
    INNER JOIN tb_nutriologo AS n ON n.id = e.id_tb_nutriologo
    INNER JOIN tb_usuario AS u ON u.id = n.id_tb_usuario
    WHERE e.id = ? AND n.id_tb_usuario = ? AND u.activo = 1";
$stmt = $db->prepare($sql);
$stmt->bind_param("ii", $idBloqueo, $_SESSION["usuario_id"]);
$stmt->execute();
if ($stmt->affected_rows !== 1) notificarYVolver("No se encontró ese bloqueo en tu cuenta.", "horariosNutriologo.php");
$_SESSION["mensaje_horario"] = "Bloqueo quitado correctamente.";
header("Location: horariosNutriologo.php");
exit;
