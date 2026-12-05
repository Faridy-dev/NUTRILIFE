<?php
// REGISTRAR UNA CUENTA DE PACIENTE CON SUS DATOS PERSONALES
require_once __DIR__ . "/components/funcionesMensaje.php";
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: crearCuenta.php");
    exit;
}

$token = $_POST["token"] ?? "";
if (!is_string($token) || !isset($_SESSION["token_registro"]) ||
    !hash_equals($_SESSION["token_registro"], $token)) {
    http_response_code(403);
    exit("La solicitud de registro no es válida. Vuelve a abrir el formulario.");
}

// CONSERVAR LOS DATOS QUE NO SON CONTRASEÑAS SI HAY UN ERROR
$campos = ["nombre", "primer_apellido", "segundo_apellido", "correo", "usuario", "telefono"];
$datos = [];
foreach ($campos as $campo) {
    if (!isset($_POST[$campo]) || !is_string($_POST[$campo])) {
        notificarYVolver("Revisa los datos del formulario.", "crearCuenta.php");
    }
    $datos[$campo] = trim($_POST[$campo]);
}
$_SESSION["datos_registro"] = $datos;
$contrasena = $_POST["contrasena"] ?? null;
$confirmacion = $_POST["confirmarContrasena"] ?? null;

if ($datos["nombre"] === "" || $datos["primer_apellido"] === "" ||
    $datos["correo"] === "" || $datos["usuario"] === "" ||
    !is_string($contrasena) || !is_string($confirmacion)) {
    notificarYVolver("Completa los campos obligatorios.", "crearCuenta.php");
}
if (!filter_var($datos["correo"], FILTER_VALIDATE_EMAIL) || strlen($datos["correo"]) > 254) {
    notificarYVolver("Escribe un correo electrónico válido.", "crearCuenta.php");
}
if (mb_strlen($datos["nombre"]) > 100 || mb_strlen($datos["primer_apellido"]) > 100 ||
    mb_strlen($datos["segundo_apellido"]) > 100 || mb_strlen($datos["usuario"]) > 50) {
    notificarYVolver("Revisa la longitud de los datos.", "crearCuenta.php");
}
if ($datos["telefono"] !== "" && !preg_match('/^[0-9]{10}$/D', $datos["telefono"])) {
    notificarYVolver("El teléfono debe tener 10 dígitos.", "crearCuenta.php");
}
if (strlen($contrasena) < 8 || strlen($contrasena) > 72 || $contrasena !== $confirmacion) {
    notificarYVolver("Las contraseñas deben coincidir y tener entre 8 y 72 caracteres.", "crearCuenta.php");
}

require "conexion.php";
$rol = $db->query("SELECT id FROM cat_rol WHERE descripcion = 'Paciente' AND activo = 1")->fetch_assoc();
if (!$rol) {
    notificarYVolver("El registro de pacientes no está disponible.", "crearCuenta.php");
}

$db->begin_transaction();
try {
    // INSERTAR PERSONA, USUARIO Y PACIENTE EN LA MISMA TRANSACCIÓN
    $etapa = "persona";
    $stmt = $db->prepare("INSERT INTO tb_persona (nombre, primer_apellido, segundo_apellido, correo, telefono) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $datos["nombre"], $datos["primer_apellido"], $datos["segundo_apellido"], $datos["correo"], $datos["telefono"]);
    $stmt->execute();
    $idPersona = $db->insert_id;

    $etapa = "usuario";
    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
    $idRol = (int) $rol["id"];
    $stmt = $db->prepare("INSERT INTO tb_usuario (id_tb_persona, usuario, contrasena_hash, id_cat_rol) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $idPersona, $datos["usuario"], $hash, $idRol);
    $stmt->execute();
    $idUsuario = $db->insert_id;

    $stmt = $db->prepare("INSERT INTO tb_paciente (id_tb_usuario) VALUES (?)");
    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();
    $db->commit();
    unset($_SESSION["datos_registro"], $_SESSION["token_registro"]);
    header("Location: iniciarSesion.html?registro=exitoso");
    exit;
} catch (Throwable $error) {
    $db->rollback();
    if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
        $mensaje = $etapa === "persona" ? "El correo electrónico ya está registrado." : "El nombre de usuario ya está registrado.";
        notificarYVolver($mensaje, "crearCuenta.php");
    }
    notificarYVolver("No se pudo completar el registro. Inténtalo de nuevo.", "crearCuenta.php");
}
