<?php
require_once __DIR__ . "/components/funcionesMensaje.php";

// COMPROBAR LA SESIÓN DEL ADMINISTRADOR
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Administrador") {
    http_response_code(403);
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE LA SOLICITUD SEA POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Abre la página de administración.");
}

// COMPROBAR EL TOKEN DEL FORMULARIO
$token = $_POST["token"] ?? "";

if (
    !is_string($token) ||
    !isset($_SESSION["token_admin"]) ||
    !hash_equals($_SESSION["token_admin"], $token)
) {
    http_response_code(403);
    exit("La solicitud no es válida.");
}

// RECIBIR EL NUTRIÓLOGO Y LA ACCIÓN
$idNutriologo = filter_input(INPUT_POST, "nutriologo_id", FILTER_VALIDATE_INT);
$accion = $_POST["accion"] ?? "";

if (!$idNutriologo || $idNutriologo < 1) {
    exit("No se recibió un nutriólogo válido.");
}

// COMPROBAR QUE LA ACCIÓN SEA UNA DE LAS PERMITIDAS
$accionesPermitidas = [
    "baja",
    "reactivar",
    "pausar_citas",
    "permitir_citas"
];

if (!in_array($accion, $accionesPermitidas, true)) {
    exit("La acción seleccionada no es válida.");
}

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// COMPROBAR QUE LA CUENTA ADMINISTRADORA ESTÉ ACTIVA
$sqlAdmin = "SELECT u.id
    FROM tb_usuario AS u
    INNER JOIN cat_rol AS r ON u.id_cat_rol = r.id
    WHERE u.id = ?
      AND u.activo = 1
      AND r.descripcion = 'Administrador'
      AND r.activo = 1";

$stmtAdmin = $db->prepare($sqlAdmin);
$stmtAdmin->bind_param("i", $_SESSION["usuario_id"]);
$stmtAdmin->execute();

if (!$stmtAdmin->get_result()->fetch_assoc()) {
    http_response_code(403);
    exit("La cuenta administradora no está activa.");
}

// INICIAR LA TRANSACCIÓN
$db->begin_transaction();

// BUSCAR Y RESERVAR TEMPORALMENTE EL REGISTRO DEL NUTRIÓLOGO
$sqlNutriologo = "SELECT n.id, n.id_tb_usuario, n.acepta_citas, u.activo
    FROM tb_nutriologo AS n
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    INNER JOIN cat_rol AS r ON u.id_cat_rol = r.id
    WHERE n.id = ? AND r.descripcion = 'Nutriologo'
    FOR UPDATE";

$stmtNutriologo = $db->prepare($sqlNutriologo);
$stmtNutriologo->bind_param("i", $idNutriologo);
$stmtNutriologo->execute();

$nutriologo = $stmtNutriologo->get_result()->fetch_assoc();

if (!$nutriologo) {
    $db->rollback();
    exit("No se encontró al nutriólogo seleccionado.");
}

// PAUSAR O PERMITIR NUEVAS CITAS
if ($accion === "pausar_citas" || $accion === "permitir_citas") {

    // UNA CUENTA INACTIVA NO PUEDE CAMBIAR SU DISPONIBILIDAD
    if ((int) $nutriologo["activo"] !== 1) {
        $db->rollback();
        notificarYVolver("Primero debes reactivar la cuenta del nutriólogo.", "administrarNutriologos.php");
    }

 
    // 0: NO ACEPTA CITAS / 1: SÍ ACEPTA CITAS
    $nuevoEstado = ($accion === "permitir_citas") ? 1 : 0;

    try {
        $sqlActualizar = "UPDATE tb_nutriologo
            SET acepta_citas = ?
            WHERE id = ?";

        $stmtActualizar = $db->prepare($sqlActualizar);
        $stmtActualizar->bind_param("ii", $nuevoEstado, $idNutriologo);
        $stmtActualizar->execute();

        // CONFIRMAR EL CAMBIO
        $db->commit();

        $_SESSION["mensaje_usuario"] = $nuevoEstado ? "El nutriólogo acepta nuevas citas." : "Se pausaron las nuevas citas del nutriólogo.";
        header("Location: administrarNutriologos.php");
        exit;
    } catch (mysqli_sql_exception $error) {
        $db->rollback();
        notificarYVolver("No se pudo cambiar la disponibilidad del nutriólogo.", "administrarNutriologos.php");
    }  
}

// REVISAR LAS CITAS ANTES DE DAR DE BAJA
if ($accion === "baja") {

    // BUSCAR CITAS ACTIVAS QUE AÚN NO HAN TERMINADO
    $sqlCitas = "SELECT id
        FROM tb_cita
        WHERE id_tb_nutriologo = ?
          AND activo = 1
          AND cancelacion IS NULL
          AND fin > NOW()
        LIMIT 1";

    $stmtCitas = $db->prepare($sqlCitas);
    $stmtCitas->bind_param("i", $idNutriologo);
    $stmtCitas->execute();

    $citaPendiente = $stmtCitas->get_result()->fetch_assoc();

    if ($citaPendiente) {
        $db->rollback();
        notificarYVolver("No puedes dar de baja a este nutriólogo porque tiene citas pendientes.", "administrarNutriologos.php");
    }

    // DAR DE BAJA LA CUENTA DEL NUTRIÓLOGO
$sqlBaja = "UPDATE tb_usuario
    SET activo = 0
    WHERE id = ?";

$stmtBaja = $db->prepare($sqlBaja);
$stmtBaja->bind_param("i", $nutriologo["id_tb_usuario"]);
$stmtBaja->execute();

// GUARDAR EL CAMBIO
$db->commit();

$_SESSION["mensaje_usuario"] = "Nutriólogo dado de baja correctamente.";
header("Location: administrarNutriologos.php");
exit;
}

// REACTIVAR LA CUENTA DEL NUTRIÓLOGO
if ($accion === "reactivar") {

    $sqlReactivar = "UPDATE tb_usuario
        SET activo = 1
        WHERE id = ?";

    $stmtReactivar = $db->prepare($sqlReactivar);
    $stmtReactivar->bind_param("i", $nutriologo["id_tb_usuario"]);
    $stmtReactivar->execute();

    // GUARDAR EL CAMBIO
    $db->commit();

    $_SESSION["mensaje_usuario"] = "Cuenta del nutriólogo reactivada correctamente.";
    header("Location: administrarNutriologos.php");
    exit;
}
