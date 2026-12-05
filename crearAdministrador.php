<?php
// CREAR EL PRIMER ADMINISTRADOR DESDE LA TERMINAL, SIN PUBLICAR UNA CONTRASEÑA
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Esta herramienta solo puede ejecutarse desde la terminal.\n");
}
require "conexion.php";

$contrasena = getenv("NUTRILIFE_ADMIN_PASSWORD");
if (!is_string($contrasena) || strlen($contrasena) < 8 || strlen($contrasena) > 72) {
    exit("Configura NUTRILIFE_ADMIN_PASSWORD con una contraseña de 8 a 72 caracteres.\n");
}
$nombre = trim(readline("Nombre: "));
$apellido = trim(readline("Primer apellido: "));
$correo = trim(readline("Correo: "));
$usuario = trim(readline("Nombre de usuario: "));
if ($nombre === "" || $apellido === "" || $usuario === "" || !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
    mb_strlen($nombre) > 100 || mb_strlen($apellido) > 100 || mb_strlen($usuario) > 50 || strlen($correo) > 254) {
    exit("Revisa los datos proporcionados. No se creó ninguna cuenta.\n");
}

$db->begin_transaction();
try {
    // RESERVAR EL ROL PARA QUE NO SE CREEN DOS CUENTAS INICIALES A LA VEZ
    $rol = $db->query("SELECT id FROM cat_rol WHERE descripcion = 'Administrador' AND activo = 1 FOR UPDATE")->fetch_assoc();
    if (!$rol) throw new RuntimeException("El rol Administrador no está disponible.");
    $existe = $db->query("SELECT u.id FROM tb_usuario u INNER JOIN cat_rol r ON r.id = u.id_cat_rol WHERE r.descripcion = 'Administrador' AND u.activo = 1 LIMIT 1")->fetch_assoc();
    if ($existe) throw new RuntimeException("Ya existe una cuenta administradora activa.");
    $stmt = $db->prepare("INSERT INTO tb_persona (nombre, primer_apellido, correo) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nombre, $apellido, $correo);
    $stmt->execute();
    $idPersona = $db->insert_id;
    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
    $idRol = (int) $rol["id"];
    $stmt = $db->prepare("INSERT INTO tb_usuario (id_tb_persona, usuario, contrasena_hash, id_cat_rol) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $idPersona, $usuario, $hash, $idRol);
    $stmt->execute();
    $db->commit();
    echo "Cuenta administradora creada. Ya puedes iniciar sesión.\n";
} catch (Throwable $error) {
    $db->rollback();
    if ($error instanceof RuntimeException && !$error instanceof mysqli_sql_exception) {
        echo $error->getMessage() . "\n";
    } elseif ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
        echo "El correo o el nombre de usuario ya están registrados.\n";
    } else {
        echo "No se pudo crear la cuenta administradora.\n";
    }
    exit(1);
}
