<?php
require_once __DIR__ . "/components/funcionesMensaje.php";

// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// PERMITIR EL ACCESO SOLO AL ADMINISTRADOR
if ($_SESSION["rol"] !== "Administrador") {
    http_response_code(403);
    exit("No tienes permiso para acceder a esta página.");
}

// CONECTAR Y COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "conexion.php";
require "verificarCuentaActiva.php";

// COMPROBAR QUE EL ROL DE ADMINISTRADOR SIGA ACTIVO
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
    exit("No tienes permiso para registrar nutriólogos.");
}

// CREAR UN TOKEN PARA PROTEGER EL FORMULARIO
if (empty($_SESSION["token_admin"])) {
    $_SESSION["token_admin"] = bin2hex(random_bytes(32));
}

// COMPROBAR SI SE ENVIÓ EL FORMULARIO
if ($_SERVER["REQUEST_METHOD"] === "POST") {

// COMPROBAR EL TOKEN DEL FORMULARIO
$token = $_POST["token"] ?? "";

if (!is_string($token) || !hash_equals($_SESSION["token_admin"], $token)) {
    http_response_code(403);
    exit("La solicitud no es válida.");
}

// RECIBIR LOS DATOS DEL FORMULARIO
$nombre = trim($_POST["nombre"] ?? "");
$primerApellido = trim($_POST["primer_apellido"] ?? "");
$segundoApellido = trim($_POST["segundo_apellido"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$usuario = trim($_POST["usuario"] ?? "");
$cedula = trim($_POST["cedula"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";

// RECIBIR LA DIRECCIÓN
$calle = trim($_POST["calle"] ?? "");
$numeroExt = trim($_POST["numero_ext"] ?? "");
$numeroInt = trim($_POST["numero_int"] ?? "");
$colonia = trim($_POST["colonia"] ?? "");
$municipio = trim($_POST["municipio"] ?? "");
$localidad = trim($_POST["localidad"] ?? "");
$estado = trim($_POST["estado"] ?? "");
$codigoPostal = trim($_POST["codigo_postal"] ?? "");

// COMPROBAR LOS CAMPOS OBLIGATORIOS
if (
    $nombre === "" ||
    $primerApellido === "" ||
    $correo === "" ||
    $usuario === "" ||
    $cedula === "" ||
    $contrasena === ""
) {
    notificarYVolver("Completa todos los campos obligatorios.", "crearNutriologo.php");
}

// COMPROBAR EL FORMATO DEL CORREO
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    notificarYVolver("Escribe un correo electrónico válido.", "crearNutriologo.php");
}

// COMPROBAR LA LONGITUD DE LA CONTRASEÑA DE LA NUEVA CUENTA
if (!is_string($contrasena) || strlen($contrasena) < 8 || strlen($contrasena) > 72) {
    notificarYVolver("La contraseña debe tener entre 8 y 72 caracteres.", "crearNutriologo.php");
}

// SABER SI SE ESCRIBIÓ ALGÚN DATO DE DIRECCIÓN
$tieneDireccion = (
    $calle !== "" ||
    $numeroExt !== "" ||
    $numeroInt !== "" ||
    $colonia !== "" ||
    $municipio !== "" ||
    $localidad !== "" ||
    $estado !== "" ||
    $codigoPostal !== ""
);

// SI HAY DIRECCIÓN, PEDIR CALLE Y NÚMERO EXTERIOR
if ($tieneDireccion && ($calle === "" || $numeroExt === "")) {
    notificarYVolver("Para guardar la dirección, escribe la calle y el número exterior.", "crearNutriologo.php");
}

// BUSCAR EL ROL DE NUTRIÓLOGO
$sqlRol = "SELECT id
    FROM cat_rol
    WHERE descripcion = 'Nutriologo' AND activo = 1";

$resultadoRol = $db->query($sqlRol);
$rolNutriologo = $resultadoRol->fetch_assoc();

if (!$rolNutriologo) {
    notificarYVolver("No se encontró el rol de nutriólogo activo.", "crearNutriologo.php");
}

$idRol = $rolNutriologo["id"];

// PROTEGER LA CONTRASEÑA ANTES DE GUARDARLA
$contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);

    // INICIAR LA TRANSACCIÓN PARA GUARDAR TODO JUNTO
$db->begin_transaction();

try {
    // AQUÍ GUARDAREMOS LA DIRECCIÓN, PERSONA Y CUENTA
    // GUARDAR LA DIRECCIÓN SI SE CAPTURÓ
$idDireccion = null;

if ($tieneDireccion) {
    $sqlDireccion = "INSERT INTO cat_direccion
        (calle, numero_ext, numero_int, colonia, municipio,
         localidad, estado, codigo_postal)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmtDireccion = $db->prepare($sqlDireccion);
    $stmtDireccion->bind_param(
        "ssssssss",
        $calle,
        $numeroExt,
        $numeroInt,
        $colonia,
        $municipio,
        $localidad,
        $estado,
        $codigoPostal
    );
    $stmtDireccion->execute();

    // GUARDAR EL ID DE LA DIRECCIÓN RECIÉN CREADA
    $idDireccion = $db->insert_id;
}

// GUARDAR LOS DATOS PERSONALES DEL NUTRIÓLOGO
$etapaRegistro = "persona";
$sqlPersona = "INSERT INTO tb_persona
    (nombre, primer_apellido, segundo_apellido, correo, telefono, id_cat_direccion)
    VALUES (?, ?, ?, ?, ?, ?)";

$stmtPersona = $db->prepare($sqlPersona);
$stmtPersona->bind_param(
    "sssssi",
    $nombre,
    $primerApellido,
    $segundoApellido,
    $correo,
    $telefono,
    $idDireccion
);
$stmtPersona->execute();

// GUARDAR EL ID DE LA PERSONA RECIÉN CREADA
$idPersona = $db->insert_id;

// CREAR LA CUENTA CON EL ROL DE NUTRIÓLOGO
$etapaRegistro = "usuario";
$sqlUsuario = "INSERT INTO tb_usuario
    (id_tb_persona, usuario, contrasena_hash, id_cat_rol)
    VALUES (?, ?, ?, ?)";

$stmtUsuario = $db->prepare($sqlUsuario);
$stmtUsuario->bind_param(
    "issi",
    $idPersona,
    $usuario,
    $contrasenaHash,
    $idRol
);
$stmtUsuario->execute();

// GUARDAR EL ID DE LA CUENTA RECIÉN CREADA
$idUsuario = $db->insert_id;

// GUARDAR LA CÉDULA Y RELACIONARLA CON LA CUENTA
$etapaRegistro = "nutriologo";
$sqlNutriologo = "INSERT INTO tb_nutriologo
    (id_tb_usuario, cedula)
    VALUES (?, ?)";

$stmtNutriologo = $db->prepare($sqlNutriologo);
$stmtNutriologo->bind_param("is", $idUsuario, $cedula);
$stmtNutriologo->execute();

// CONFIRMAR QUE TODOS LOS DATOS SE GUARDARON
$db->commit();

$_SESSION["mensaje_usuario"] = "Nutriólogo registrado correctamente.";
header("Location: administrarNutriologos.php");
exit;

} catch (mysqli_sql_exception $error) {
    // DESHACER LOS CAMBIOS SI ALGO FALLA
    $db->rollback();

    if ($error->getCode() === 1062) {
    // IDENTIFICAR EN QUÉ PARTE APARECIÓ EL DATO REPETIDO
    if (($etapaRegistro ?? "") === "persona") {
        $mensaje = "El correo electrónico ya está registrado.";
    } elseif (($etapaRegistro ?? "") === "usuario") {
        $mensaje = "El nombre de usuario ya está registrado.";
    } elseif (($etapaRegistro ?? "") === "nutriologo") {
        $mensaje = "La cédula profesional ya está registrada.";
    } else {
        $mensaje = "Hay un dato duplicado en el registro.";
    }

    notificarYVolver($mensaje, "crearNutriologo.php");
}

    notificarYVolver("No se pudo registrar al nutriólogo.", "crearNutriologo.php");
} catch (Throwable $error) {
    $db->rollback();
    notificarYVolver("No se pudo registrar al nutriólogo.", "crearNutriologo.php");
}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar nutriólogo - Nutrilife</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body>
<?php require "components/mensaje.php"; ?>

    <!-- MOSTRAR EL USUARIO QUE INICIÓ SESIÓN -->
    <p>👤 <?php echo htmlspecialchars($_SESSION["nombre_usuario"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>

    <!-- BARRA DEL ADMINISTRADOR -->
    <header class="navbar">
        <div class="logo">Nutrilife</div>
        <nav>
            <a href="index.php">Inicio</a>
            <a href="administrarNutriologos.php">Nutriólogos</a>
            <a href="consultorios.php">Consultorios</a>
            <a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a>
        </nav>
    </header>

   <main class="contenedorCita pagina-registro-nutriologo">
        <h1>Registrar nutriólogo</h1>
        <p>* Campos obligatorios</p>

       <!-- FORMULARIO PARA REGISTRAR AL NUTRIÓLOGO -->
<form class="form_Cita formulario-nutriologo" method="post">

<!-- ENVIAR EL TOKEN DE SEGURIDAD -->
<input type="hidden" name="token"
       value="<?php echo htmlspecialchars($_SESSION["token_admin"], ENT_QUOTES, "UTF-8"); ?>">

   <!-- COLUMNAS DEL FORMULARIO -->
<div class="columnas-registro">

    <!-- DATOS DEL NUTRIÓLOGO -->
    <div class="columna-registro">
        <h3>Datos del nutriólogo</h3>

    <label for="nombre">Nombre: *</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required>

    <label for="primer_apellido">Primer apellido: *</label>
    <input type="text" id="primer_apellido" name="primer_apellido" maxlength="100" required>

    <label for="segundo_apellido">Segundo apellido:</label>
    <input type="text" id="segundo_apellido" name="segundo_apellido" maxlength="100">

    <label for="correo">Correo electrónico: *</label>
    <input type="email" id="correo" name="correo" maxlength="254" required>

    <label for="telefono">Teléfono:</label>
    <input type="tel" id="telefono" name="telefono" maxlength="25">

    <label for="usuario">Nombre de usuario: *</label>
    <input type="text" id="usuario" name="usuario" maxlength="50" required>

    <label for="cedula">Cédula profesional: *</label>
    <input type="text" id="cedula" name="cedula" maxlength="50" required>

    <label for="contrasena">Contraseña: *</label>
    <div class="campo-contrasena">
    <input type="password" id="contrasena" name="contrasena" minlength="8" maxlength="72" required>

    <!-- BOTÓN PARA MOSTRAR U OCULTAR LA CONTRASEÑA -->
    <button type="button" id="btnOjo" aria-label="Mostrar contraseña">
        <svg id="iconoOjo" class="icono" viewBox="0 0 24 24" aria-hidden="true">
            <path id="dibujoOjo"
                  d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
            <circle id="pupila" cx="12" cy="12" r="3"/>
        </svg>
    </button>
</div>
</div>

    <!-- DATOS DE LA DIRECCIÓN DEL NUTRIÓLOGO -->
      <div class="columna-registro">
        <h3>Dirección</h3>

    <label for="calle">Calle:</label>
    <input type="text" id="calle" name="calle" maxlength="120">

    <label for="numero_ext">Número exterior:</label>
    <input type="text" id="numero_ext" name="numero_ext" maxlength="20">

    <label for="numero_int">Número interior:</label>
    <input type="text" id="numero_int" name="numero_int" maxlength="20">

    <label for="colonia">Colonia:</label>
    <input type="text" id="colonia" name="colonia" maxlength="120">

    <label for="municipio">Municipio:</label>
    <input type="text" id="municipio" name="municipio" maxlength="120">

    <label for="localidad">Localidad o ciudad:</label>
    <input type="text" id="localidad" name="localidad" maxlength="120">

    <label for="estado">Estado:</label>
    <input type="text" id="estado" name="estado" maxlength="120">

    <label for="codigo_postal">Código postal:</label>
    <input type="text" id="codigo_postal" name="codigo_postal" maxlength="12">
</div>
</div>
    <button type="submit">Registrar nutriólogo</button>

</form>
    </main>

    <!-- JAVASCRIPT PARA EL OJITO DE LA CONTRASEÑA -->
    <script src="js/script.js"></script>
</body>
</html>
