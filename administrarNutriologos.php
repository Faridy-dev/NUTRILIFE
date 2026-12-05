<?php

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

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// COMPROBAR QUE LA CUENTA ADMINISTRADORA SIGA ACTIVA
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

// CREAR UN TOKEN PARA PROTEGER LOS CAMBIOS DEL ADMINISTRADOR
if (empty($_SESSION["token_admin"])) {
    $_SESSION["token_admin"] = bin2hex(random_bytes(32));
}

// GUARDAR LOS CONSULTORIOS ASIGNADOS SIN MODIFICAR LAS CITAS EXISTENTES
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token"] ?? "";
    $idNutriologo = filter_var($_POST["nutriologo_id"] ?? null, FILTER_VALIDATE_INT);
    $seleccionados = $_POST["consultorios"] ?? [];
    if (!is_string($token) || !hash_equals($_SESSION["token_admin"], $token) || !$idNutriologo || $idNutriologo < 1 || !is_array($seleccionados)) {
        http_response_code(400);
        exit("No se pudieron validar los datos.");
    }
    $ids = [];
    foreach ($seleccionados as $valor) {
        $id = filter_var($valor, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(400); exit("Consultorio no válido."); }
        $ids[$id] = $id;
    }
    $db->begin_transaction();
    try {
        $stmt = $db->prepare("SELECT id FROM tb_nutriologo WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $idNutriologo);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) throw new RuntimeException("Nutriólogo no encontrado");
        $stmt = $db->prepare("DELETE FROM tb_nutriologo_consultorio WHERE id_tb_nutriologo = ?");
        $stmt->bind_param("i", $idNutriologo);
        $stmt->execute();
        $stmt = $db->prepare("INSERT INTO tb_nutriologo_consultorio (id_tb_nutriologo, id_cat_consultorio) VALUES (?, ?)");
        foreach ($ids as $id) { $stmt->bind_param("ii", $idNutriologo, $id); $stmt->execute(); }
        $db->commit();
        $_SESSION["mensaje_usuario"] = "Consultorios asignados correctamente. Las citas existentes se conservan.";
    } catch (Throwable $error) {
        $db->rollback();
        $_SESSION["mensaje_usuario"] = "No se pudieron guardar las asignaciones. Revisa los consultorios seleccionados.";
    }
    header("Location: administrarNutriologos.php");
    exit;
}

// CONSULTAR LOS CONSULTORIOS Y LAS ASIGNACIONES PARA CADA FICHA
$consultoriosAdmin = $db->query("SELECT id, nombre_consultorio, activo FROM cat_consultorio ORDER BY nombre_consultorio")->fetch_all(MYSQLI_ASSOC);
$asignaciones = [];
$resultadoAsignaciones = $db->query("SELECT id_tb_nutriologo, id_cat_consultorio FROM tb_nutriologo_consultorio");
while ($asignacion = $resultadoAsignaciones->fetch_assoc()) {
    $asignaciones[$asignacion["id_tb_nutriologo"]][] = (int) $asignacion["id_cat_consultorio"];
}

// CONSULTAR LOS NUTRIÓLOGOS REGISTRADOS
$sqlNutriologos = "SELECT n.id, n.cedula, n.acepta_citas, u.activo,
                          p.nombre_completo, p.correo
    FROM tb_nutriologo AS n
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    INNER JOIN tb_persona AS p ON u.id_tb_persona = p.id
    ORDER BY p.nombre_completo";

$nutriologos = $db->query($sqlNutriologos);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar nutriólogos - Nutrilife</title>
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

    <main class="contenedorCita">
        <h1 class="tituloCita">Administrar nutriólogos</h1>
        <p class="subtituloCita">
            Consulta los nutriólogos registrados en Nutrilife.
        </p>

        <section class="form_Cita">

        <!-- ENLACE PARA DAR DE ALTA UN NUTRIÓLOGO -->
<a href="crearNutriologo.php" class="boton-registrar-nutriologo">+ Registrar nutriólogo</a>

            <h3>Nutriólogos registrados</h3>

            <?php if ($nutriologos->num_rows > 0): ?>

                <?php while ($nutriologo = $nutriologos->fetch_assoc()): ?>
                    <div class="datosCita">

                        <div class="infoCita">
                            <span>NOMBRE</span>
                            <br>
                            <b><?php echo htmlspecialchars($nutriologo["nombre_completo"]); ?></b>
                        </div>

                        <div class="infoCita">
                            <span>CÉDULA</span>
                            <br>
                            <b><?php echo htmlspecialchars($nutriologo["cedula"]); ?></b>
                        </div>

                        <div class="infoCita">
                            <span>ESTADO</span>
                            <br>
                            <b>
                                <?php echo $nutriologo["activo"] ? "Activo" : "Inactivo"; ?>
                            </b>
                        </div>
                        <div class="infoCita">
                             <span>NUEVAS CITAS</span>
                             <br>
                             <b>
                 <?php
                if (!$nutriologo["activo"]) {
                echo "Cuenta inactiva";
                } elseif ($nutriologo["acepta_citas"]) {
                echo "Acepta citas";
                } else {
                echo "No acepta citas";
                }
                ?>
                         </b>
                         </div>
                       </div>

                    <form method="post" class="asignar-consultorios">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["token_admin"], ENT_QUOTES, "UTF-8"); ?>">
                        <input type="hidden" name="nutriologo_id" value="<?php echo (int) $nutriologo["id"]; ?>">
                        <fieldset>
                            <legend>Consultorios asignados</legend>
                            <?php if (!$consultoriosAdmin): ?><p>Primero registra un consultorio.</p><?php endif; ?>
                            <?php foreach ($consultoriosAdmin as $consultorio): ?>
                                <label><input type="checkbox" name="consultorios[]" value="<?php echo (int) $consultorio["id"]; ?>" <?php echo in_array((int) $consultorio["id"], $asignaciones[$nutriologo["id"]] ?? [], true) ? 'checked' : ''; ?>> <?php echo htmlspecialchars($consultorio["nombre_consultorio"], ENT_QUOTES, "UTF-8"); ?><?php echo $consultorio["activo"] ? '' : ' (inactivo)'; ?></label>
                            <?php endforeach; ?>
                        </fieldset>
                        <?php if ($consultoriosAdmin): ?><button class="boton-accion boton-accion-secundario" type="submit">Guardar consultorios</button><?php endif; ?>
                    </form>
                    <div class="acciones-tarjeta">
                    <a class="boton-accion boton-accion-secundario" href="editarNutriologo.php?id=<?php echo (int) $nutriologo["id"]; ?>">Editar datos</a>
                    <!-- FORMULARIO PARA CAMBIAR EL ESTADO DEL NUTRIÓLOGO -->
<form action="estadoNutriologo.php" method="post"
      data-confirmacion="¿Deseas cambiar el estado de este nutriólogo?">

    <input type="hidden" name="nutriologo_id"
           value="<?php echo (int) $nutriologo["id"]; ?>">
    <input type="hidden" name="accion"
           value="<?php echo $nutriologo["activo"] ? "baja" : "reactivar"; ?>">

    <input type="hidden" name="token"
           value="<?php echo htmlspecialchars($_SESSION["token_admin"]); ?>">

    <button type="submit" class="boton-accion <?php echo $nutriologo["activo"] ? 'boton-accion-peligro' : 'boton-accion-principal'; ?>">
        <?php echo $nutriologo["activo"] ? "Dar de baja" : "Reactivar"; ?>
    </button>
</form>

<!-- FORMULARIO PARA PAUSAR O PERMITIR NUEVAS CITAS -->
<?php if ($nutriologo["activo"]): ?>

    <form action="estadoNutriologo.php" method="post"
          data-confirmacion="¿Deseas cambiar la disponibilidad? Las citas existentes no se modificarán.">

        <input type="hidden" name="nutriologo_id"
               value="<?php echo (int) $nutriologo["id"]; ?>">

        <input type="hidden" name="accion"
               value="<?php echo $nutriologo["acepta_citas"] ? "pausar_citas" : "permitir_citas"; ?>">

        <input type="hidden" name="token"
               value="<?php echo htmlspecialchars($_SESSION["token_admin"]); ?>">

        <button type="submit" class="boton-accion boton-accion-secundario">
            <?php echo $nutriologo["acepta_citas"] ? "Pausar nuevas citas" : "Permitir nuevas citas"; ?>
        </button>
    </form>

<?php endif; ?>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No hay nutriólogos registrados.</p>

            <?php endif; ?>
        </section>
    </main>

</body>
</html>
