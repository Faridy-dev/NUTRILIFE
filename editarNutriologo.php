<?php
// MODIFICAR LOS DATOS DE UNA CUENTA DE NUTRIÓLOGO
require_once __DIR__ . "/components/funcionesMensaje.php";
session_start();
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}
if ($_SESSION["rol"] !== "Administrador") {
    http_response_code(403);
    exit("No tienes permiso para editar nutriólogos.");
}
require "conexion.php";
require "verificarCuentaActiva.php";
$stmt = $db->prepare("SELECT u.id FROM tb_usuario u INNER JOIN cat_rol r ON r.id = u.id_cat_rol WHERE u.id = ? AND u.activo = 1 AND r.descripcion = 'Administrador' AND r.activo = 1");
$stmt->bind_param("i", $_SESSION["usuario_id"]);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    http_response_code(403);
    exit("No tienes permiso para editar nutriólogos.");
}
if (empty($_SESSION["token_admin"])) $_SESSION["token_admin"] = bin2hex(random_bytes(32));
$esPost = $_SERVER["REQUEST_METHOD"] === "POST";
$id = filter_var($esPost ? ($_POST["id"] ?? null) : ($_GET["id"] ?? null), FILTER_VALIDATE_INT);
if (!$id || $id < 1) notificarYVolver("Selecciona un nutriólogo válido.", "administrarNutriologos.php");

$sql = "SELECT n.id, n.id_tb_usuario, n.cedula, u.id_tb_persona, u.usuario,
    p.nombre, p.primer_apellido, p.segundo_apellido, p.correo, p.telefono, p.id_cat_direccion,
    d.calle, d.numero_ext, d.numero_int, d.colonia, d.municipio, d.localidad, d.estado, d.codigo_postal
    FROM tb_nutriologo n INNER JOIN tb_usuario u ON u.id = n.id_tb_usuario
    INNER JOIN cat_rol r ON r.id = u.id_cat_rol
    INNER JOIN tb_persona p ON p.id = u.id_tb_persona
    LEFT JOIN cat_direccion d ON d.id = p.id_cat_direccion
    WHERE n.id = ? AND r.descripcion = 'Nutriologo'";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$nutriologo = $stmt->get_result()->fetch_assoc();
if (!$nutriologo) notificarYVolver("No se encontró ese nutriólogo.", "administrarNutriologos.php");

$campos = ["nombre" => 100, "primer_apellido" => 100, "segundo_apellido" => 100, "correo" => 254, "telefono" => 25, "usuario" => 50, "cedula" => 50, "calle" => 120, "numero_ext" => 20, "numero_int" => 20, "colonia" => 120, "municipio" => 120, "localidad" => 120, "estado" => 120, "codigo_postal" => 12];
if ($esPost) {
    $token = $_POST["token"] ?? "";
    if (!is_string($token) || !hash_equals($_SESSION["token_admin"], $token)) {
        http_response_code(403);
        exit("La solicitud no es válida.");
    }
    $datos = [];
    foreach ($campos as $campo => $maximo) {
        $valor = $_POST[$campo] ?? "";
        if (!is_string($valor) || mb_strlen($valor) > $maximo) notificarYVolver("Revisa los datos del nutriólogo.", "editarNutriologo.php?id=" . $id);
        $datos[$campo] = trim($valor);
    }
    $_SESSION["edicion_nutriologo"] = ["id" => $id, "datos" => $datos];
    if ($datos["nombre"] === "" || $datos["primer_apellido"] === "" || $datos["usuario"] === "" || $datos["cedula"] === "" || !filter_var($datos["correo"], FILTER_VALIDATE_EMAIL)) {
        notificarYVolver("Completa los campos obligatorios con datos válidos.", "editarNutriologo.php?id=" . $id);
    }
    $direccion = array_intersect_key($datos, array_flip(["calle", "numero_ext", "numero_int", "colonia", "municipio", "localidad", "estado", "codigo_postal"]));
    $tieneDireccion = count(array_filter($direccion, function ($dato) { return $dato !== ""; })) > 0;
    if ($tieneDireccion && ($datos["calle"] === "" || $datos["numero_ext"] === "")) {
        notificarYVolver("Para guardar la dirección, escribe calle y número exterior.", "editarNutriologo.php?id=" . $id);
    }
    $nuevaContrasena = $_POST["contrasena"] ?? "";
    if (!is_string($nuevaContrasena) || ($nuevaContrasena !== "" && (strlen($nuevaContrasena) < 8 || strlen($nuevaContrasena) > 72))) {
        notificarYVolver("La nueva contraseña debe tener entre 8 y 72 caracteres.", "editarNutriologo.php?id=" . $id);
    }
    $db->begin_transaction();
    try {
        // RESERVAR LA CUENTA ANTES DE GUARDAR LOS CAMBIOS
        $stmt = $db->prepare("SELECT id FROM tb_nutriologo WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) throw new RuntimeException("No se encontró al nutriólogo.");
        // CONSERVAR LA DIRECCIÓN EXISTENTE SI NO FUE MODIFICADA
        $direccionCambiada = false;
        foreach ($direccion as $campo => $valor) {
            if ($valor !== trim((string) ($nutriologo[$campo] ?? ""))) $direccionCambiada = true;
        }
        $idDireccion = $direccionCambiada ? null : $nutriologo["id_cat_direccion"];
        if ($tieneDireccion && $direccionCambiada) {
            // UNA NUEVA DIRECCIÓN EVITA MODIFICAR OTRAS PERSONAS QUE COMPARTAN LA ANTERIOR
            $stmt = $db->prepare("INSERT INTO cat_direccion (calle, numero_ext, numero_int, colonia, municipio, localidad, estado, codigo_postal) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $datos["calle"], $datos["numero_ext"], $datos["numero_int"], $datos["colonia"], $datos["municipio"], $datos["localidad"], $datos["estado"], $datos["codigo_postal"]);
            $stmt->execute();
            $idDireccion = $db->insert_id;
        }
        $etapa = "persona";
        $stmt = $db->prepare("UPDATE tb_persona SET nombre = ?, primer_apellido = ?, segundo_apellido = ?, correo = ?, telefono = ?, id_cat_direccion = ? WHERE id = ?");
        $stmt->bind_param("sssssii", $datos["nombre"], $datos["primer_apellido"], $datos["segundo_apellido"], $datos["correo"], $datos["telefono"], $idDireccion, $nutriologo["id_tb_persona"]);
        $stmt->execute();
        $etapa = "usuario";
        if ($nuevaContrasena !== "") {
            $hash = password_hash($nuevaContrasena, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE tb_usuario SET usuario = ?, contrasena_hash = ? WHERE id = ?");
            $stmt->bind_param("ssi", $datos["usuario"], $hash, $nutriologo["id_tb_usuario"]);
        } else {
            $stmt = $db->prepare("UPDATE tb_usuario SET usuario = ? WHERE id = ?");
            $stmt->bind_param("si", $datos["usuario"], $nutriologo["id_tb_usuario"]);
        }
        $stmt->execute();
        $etapa = "cedula";
        $stmt = $db->prepare("UPDATE tb_nutriologo SET cedula = ? WHERE id = ?");
        $stmt->bind_param("si", $datos["cedula"], $id);
        $stmt->execute();
        $db->commit();
        unset($_SESSION["edicion_nutriologo"]);
        $_SESSION["mensaje_usuario"] = "Datos del nutriólogo actualizados correctamente.";
        header("Location: administrarNutriologos.php");
        exit;
    } catch (Throwable $error) {
        $db->rollback();
        $mensaje = "No se pudieron actualizar los datos.";
        if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
            $mensaje = ($etapa ?? "") === "persona" ? "El correo electrónico ya está registrado." : (($etapa ?? "") === "usuario" ? "El nombre de usuario ya está registrado." : "La cédula ya está registrada.");
        }
        notificarYVolver($mensaje, "editarNutriologo.php?id=" . $id);
    }
}
$datos = $nutriologo;
if (isset($_SESSION["edicion_nutriologo"]) && $_SESSION["edicion_nutriologo"]["id"] === $id) $datos = $_SESSION["edicion_nutriologo"]["datos"];
unset($_SESSION["edicion_nutriologo"]);
function escaparNutriologo($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Editar nutriólogo - Nutrilife</title><link rel="stylesheet" href="css/styles.css"><script src="js/mensajes.js" defer></script></head><body>
<?php require "components/mensaje.php"; ?>
<p>👤 <?php echo escaparNutriologo($_SESSION["nombre_usuario"] ?? ""); ?></p>
<header class="navbar"><div class="logo">Nutrilife</div><nav><a href="index.php">Inicio</a><a href="administrarNutriologos.php">Nutriólogos</a><a href="consultorios.php">Consultorios</a><a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a></nav></header>
<main class="contenedorCita pagina-registro-nutriologo"><h1>Editar nutriólogo</h1><p>* Campos obligatorios</p>
<form class="form_Cita formulario-nutriologo" method="post"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><input type="hidden" name="token" value="<?php echo escaparNutriologo($_SESSION["token_admin"]); ?>">
<div class="columnas-registro"><div class="columna-registro"><h3>Datos del nutriólogo</h3>
<?php foreach (["nombre" => "Nombre", "primer_apellido" => "Primer apellido", "segundo_apellido" => "Segundo apellido", "correo" => "Correo electrónico", "telefono" => "Teléfono", "usuario" => "Nombre de usuario", "cedula" => "Cédula profesional"] as $campo => $etiqueta): $obligatorio = in_array($campo, ["nombre", "primer_apellido", "correo", "usuario", "cedula"], true); ?>
<label for="<?php echo $campo; ?>"><?php echo $etiqueta . ($obligatorio ? " *" : ""); ?></label><input id="<?php echo $campo; ?>" name="<?php echo $campo; ?>" type="<?php echo $campo === 'correo' ? 'email' : 'text'; ?>" maxlength="<?php echo $campos[$campo]; ?>" value="<?php echo escaparNutriologo($datos[$campo] ?? ''); ?>" <?php echo $obligatorio ? 'required' : ''; ?>>
<?php endforeach; ?><label for="contrasena">Nueva contraseña (opcional)</label><input type="password" id="contrasena" name="contrasena" minlength="8" maxlength="72"><small>Déjala vacía para conservar la contraseña actual.</small></div>
<div class="columna-registro"><h3>Dirección personal</h3><?php foreach (["calle" => "Calle", "numero_ext" => "Número exterior", "numero_int" => "Número interior", "colonia" => "Colonia", "municipio" => "Municipio", "localidad" => "Localidad o ciudad", "estado" => "Estado", "codigo_postal" => "Código postal"] as $campo => $etiqueta): ?><label for="<?php echo $campo; ?>"><?php echo $etiqueta; ?></label><input id="<?php echo $campo; ?>" name="<?php echo $campo; ?>" maxlength="<?php echo $campos[$campo]; ?>" value="<?php echo escaparNutriologo($datos[$campo] ?? ''); ?>"><?php endforeach; ?></div></div>
<button type="submit">Guardar cambios</button><a class="boton-accion boton-accion-secundario" href="administrarNutriologos.php">Volver a Nutriólogos</a></form></main></body></html>
