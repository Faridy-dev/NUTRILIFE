<?php
// ADMINISTRAR LOS CONSULTORIOS QUE PUEDEN ELEGIRSE AL AGENDAR
require_once __DIR__ . "/components/funcionesMensaje.php";
session_start();
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}
if ($_SESSION["rol"] !== "Administrador") {
    http_response_code(403);
    exit("No tienes permiso para administrar consultorios.");
}
require "conexion.php";
require "verificarCuentaActiva.php";
$stmtAdmin = $db->prepare("SELECT u.id FROM tb_usuario u INNER JOIN cat_rol r ON r.id = u.id_cat_rol WHERE u.id = ? AND u.activo = 1 AND r.descripcion = 'Administrador' AND r.activo = 1");
$stmtAdmin->bind_param("i", $_SESSION["usuario_id"]);
$stmtAdmin->execute();
if (!$stmtAdmin->get_result()->fetch_assoc()) {
    http_response_code(403);
    exit("No tienes permiso para administrar consultorios.");
}
if (empty($_SESSION["token_consultorios"])) {
    $_SESSION["token_consultorios"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token"] ?? "";
    if (!is_string($token) || !hash_equals($_SESSION["token_consultorios"], $token)) {
        http_response_code(403);
        exit("La solicitud no es válida.");
    }
    $accion = $_POST["accion"] ?? "";
    if ($accion === "crear" || $accion === "editar") {
        $idEdicion = $accion === "editar" ? filter_input(INPUT_POST, "consultorio_id", FILTER_VALIDATE_INT) : null;
        if ($accion === "editar" && (!$idEdicion || $idEdicion < 1)) notificarYVolver("Selecciona un consultorio válido.", "consultorios.php");
        $volver = $accion === "editar" ? "consultorios.php?editar=" . $idEdicion : "consultorios.php";
        $datos = [];
        foreach (["nombre", "calle", "numero_ext", "numero_int", "colonia", "municipio", "localidad", "estado", "codigo_postal"] as $campo) {
            $dato = $_POST[$campo] ?? "";
            if (!is_string($dato)) notificarYVolver("Revisa los datos del consultorio.", $volver);
            $datos[$campo] = trim($dato);
        }
        $_SESSION["datos_consultorio"] = $datos;
        if ($datos["nombre"] === "" || $datos["calle"] === "" || $datos["numero_ext"] === "") {
            notificarYVolver("Escribe el nombre, la calle y el número exterior.", $volver);
        }
        foreach (["nombre" => 120, "calle" => 120, "numero_ext" => 20, "numero_int" => 20, "colonia" => 120, "municipio" => 120, "localidad" => 120, "estado" => 120, "codigo_postal" => 12] as $campo => $maximo) {
            if (mb_strlen($datos[$campo]) > $maximo) notificarYVolver("Revisa la longitud de los datos.", $volver);
        }
        $db->begin_transaction();
        try {
            $stmt = $db->prepare("INSERT INTO cat_direccion (calle, numero_ext, numero_int, colonia, municipio, localidad, estado, codigo_postal) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $datos["calle"], $datos["numero_ext"], $datos["numero_int"], $datos["colonia"], $datos["municipio"], $datos["localidad"], $datos["estado"], $datos["codigo_postal"]);
            $stmt->execute();
            $idDireccion = $db->insert_id;
            if ($accion === "editar") {
                $stmt = $db->prepare("UPDATE cat_consultorio SET nombre_consultorio = ?, id_cat_direccion = ? WHERE id = ?");
                $stmt->bind_param("sii", $datos["nombre"], $idDireccion, $idEdicion);
            } else {
                $stmt = $db->prepare("INSERT INTO cat_consultorio (nombre_consultorio, id_cat_direccion) VALUES (?, ?)");
                $stmt->bind_param("si", $datos["nombre"], $idDireccion);
            }
            $stmt->execute();
            if ($accion === "editar" && $stmt->affected_rows !== 1) throw new RuntimeException("Consultorio no encontrado");
            $db->commit();
            unset($_SESSION["datos_consultorio"]);
            $_SESSION["mensaje_usuario"] = $accion === "editar" ? "Consultorio actualizado correctamente." : "Consultorio registrado correctamente.";
        } catch (Throwable $error) {
            $db->rollback();
            $mensaje = $error instanceof mysqli_sql_exception && $error->getCode() === 1062 ? "Ya existe un consultorio con ese nombre." : "No se pudo registrar el consultorio.";
            notificarYVolver($mensaje, $volver);
        }
        header("Location: consultorios.php");
        exit;
    }
    if ($accion === "cambiar_estado") {
        $id = filter_input(INPUT_POST, "consultorio_id", FILTER_VALIDATE_INT);
        $activo = filter_input(INPUT_POST, "activo", FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 1]]);
        if (!$id || $id < 1 || $activo === false || $activo === null) notificarYVolver("Selecciona un consultorio válido.", "consultorios.php");
        $stmt = $db->prepare("UPDATE cat_consultorio SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $activo, $id);
        $stmt->execute();
        $_SESSION["mensaje_usuario"] = $activo ? "Consultorio habilitado." : "Consultorio deshabilitado para citas nuevas. Las citas existentes se conservan.";
        header("Location: consultorios.php");
        exit;
    }
    notificarYVolver("La acción no es válida.", "consultorios.php");
}

$datos = $_SESSION["datos_consultorio"] ?? [];
unset($_SESSION["datos_consultorio"]);
$idEdicion = filter_input(INPUT_GET, "editar", FILTER_VALIDATE_INT);
if ($idEdicion) {
    $stmt = $db->prepare("SELECT c.nombre_consultorio AS nombre, d.calle, d.numero_ext, d.numero_int, d.colonia, d.municipio, d.localidad, d.estado, d.codigo_postal FROM cat_consultorio c LEFT JOIN cat_direccion d ON d.id = c.id_cat_direccion WHERE c.id = ?");
    $stmt->bind_param("i", $idEdicion);
    $stmt->execute();
    $consultorioEditar = $stmt->get_result()->fetch_assoc();
    if (!$consultorioEditar) notificarYVolver("No se encontró el consultorio.", "consultorios.php");
    if (!$datos) $datos = $consultorioEditar;
}
$consultorios = $db->query("SELECT c.id, c.nombre_consultorio, c.activo, d.calle, d.numero_ext, d.numero_int, d.colonia, d.municipio, d.localidad, d.estado, d.codigo_postal FROM cat_consultorio c LEFT JOIN cat_direccion d ON d.id = c.id_cat_direccion ORDER BY c.nombre_consultorio");
function textoConsultorio($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar consultorios - Nutrilife</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body>
<?php require "components/mensaje.php"; ?>
<p>👤 <?php echo textoConsultorio($_SESSION["nombre_usuario"] ?? ""); ?></p>
<header class="navbar"><div class="logo">Nutrilife</div><nav>
    <a href="index.php">Inicio</a><a href="administrarNutriologos.php">Nutriólogos</a>
    <a href="consultorios.php">Consultorios</a><a href="cerrarSesion.php" class="btn-cerrar-sesion">Cerrar sesión</a>
</nav></header>
<main class="contenedorCita">
    <h1>Administrar consultorios</h1>
    <p>Registra los lugares de atención presencial. Las citas existentes se conservan al deshabilitar un consultorio.</p>
    <section class="form_Cita">
        <h2><?php echo $idEdicion ? "Editar consultorio" : "Registrar consultorio"; ?></h2>
        <p>* Campos obligatorios</p>
        <form class="formulario-nutriologo" method="post" <?php if ($idEdicion): ?>data-confirmacion="Al actualizar la dirección, también cambiará la dirección mostrada en las citas existentes. Recuerda avisar a los pacientes."<?php endif; ?>>
            <input type="hidden" name="token" value="<?php echo textoConsultorio($_SESSION["token_consultorios"]); ?>">
            <input type="hidden" name="accion" value="<?php echo $idEdicion ? 'editar' : 'crear'; ?>">
            <?php if ($idEdicion): ?><input type="hidden" name="consultorio_id" value="<?php echo (int) $idEdicion; ?>"><?php endif; ?>
            <?php foreach (["nombre" => ["Nombre del consultorio", 120, true], "calle" => ["Calle", 120, true], "numero_ext" => ["Número exterior", 20, true], "numero_int" => ["Número interior", 20, false], "colonia" => ["Colonia", 120, false], "municipio" => ["Municipio", 120, false], "localidad" => ["Localidad o ciudad", 120, false], "estado" => ["Estado", 120, false], "codigo_postal" => ["Código postal", 12, false]] as $campo => $info): ?>
                <label for="<?php echo $campo; ?>"><?php echo $info[0]; ?><?php echo $info[2] ? ' *' : ''; ?></label>
                <input id="<?php echo $campo; ?>" name="<?php echo $campo; ?>" maxlength="<?php echo $info[1]; ?>" value="<?php echo textoConsultorio($datos[$campo] ?? ''); ?>" <?php echo $info[2] ? 'required' : ''; ?>>
            <?php endforeach; ?>
            <button type="submit"><?php echo $idEdicion ? "Guardar cambios" : "Registrar consultorio"; ?></button>
            <?php if ($idEdicion): ?><a class="boton-accion boton-accion-secundario" href="consultorios.php">Cancelar edición</a><?php endif; ?>
        </form>
    </section>
    <section class="form_Cita">
        <h2>Consultorios registrados</h2>
        <?php if (!$consultorios->num_rows): ?><p>Aún no hay consultorios registrados.</p><?php endif; ?>
        <?php while ($consultorio = $consultorios->fetch_assoc()): ?>
            <article class="cita-paciente">
                <h3><?php echo textoConsultorio($consultorio["nombre_consultorio"]); ?></h3>
                <p>Estado: <?php echo $consultorio["activo"] ? "Activo" : "Inactivo"; ?></p>
                <p>Dirección: <?php echo textoConsultorio(implode(", ", array_filter([$consultorio["calle"], $consultorio["numero_ext"], $consultorio["numero_int"], $consultorio["colonia"], $consultorio["municipio"], $consultorio["localidad"], $consultorio["estado"], $consultorio["codigo_postal"]], function ($valor) { return $valor !== null && $valor !== ""; }))); ?></p>
                <div class="acciones-tarjeta">
                <a class="boton-accion boton-accion-secundario" href="consultorios.php?editar=<?php echo (int) $consultorio["id"]; ?>">Editar consultorio</a>
                <form method="post" data-confirmacion="¿Deseas cambiar la disponibilidad de este consultorio? Las citas existentes se conservan.">
                    <input type="hidden" name="token" value="<?php echo textoConsultorio($_SESSION["token_consultorios"]); ?>">
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="consultorio_id" value="<?php echo (int) $consultorio["id"]; ?>">
                    <input type="hidden" name="activo" value="<?php echo $consultorio["activo"] ? '0' : '1'; ?>">
                    <button type="submit" class="boton-accion <?php echo $consultorio["activo"] ? 'boton-accion-peligro' : 'boton-accion-principal'; ?>"><?php echo $consultorio["activo"] ? 'Deshabilitar' : 'Habilitar'; ?></button>
                </form>
                </div>
            </article>
        <?php endwhile; ?>
    </section>
</main>
</body>
</html>
