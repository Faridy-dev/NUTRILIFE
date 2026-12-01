<?php

// COMPROBAR QUE EL NUTRIÓLOGO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE EXISTA UN BLOQUEO PENDIENTE
if (
    $_SERVER["REQUEST_METHOD"] !== "POST"
    || !isset($_SESSION["bloqueo_pendiente"])
    || !isset($_POST["token"])
) {
    exit("No hay una confirmación de bloqueo válida.");
}

$pendiente = $_SESSION["bloqueo_pendiente"];

// COMPROBAR EL TOKEN DEL FORMULARIO
if (!hash_equals($pendiente["token"], $_POST["token"])) {
    exit("La confirmación no es válida.");
}

// RECUPERAR LOS DATOS QUE EL NUTRIÓLOGO CONFIRMÓ
$_POST["fecha_bloqueo"] = $pendiente["fecha"];
$_POST["tipo_bloqueo"] = $pendiente["tipo"];
$_POST["bloqueo_inicio"] = $pendiente["inicio"];
$_POST["bloqueo_fin"] = $pendiente["fin"];

// INDICAR QUE EL NUTRIÓLOGO ACEPTÓ CONTINUAR
$bloqueoConfirmado = true;

// CONTINUAR CON LAS VALIDACIONES DEL BLOQUEO
require "guardarBloqueo.php";