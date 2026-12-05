<?php
//COMPROBAMOS QUE EL FORMULARIO SE ENVIA POR POST
require "conexion.php";
if($_SERVER["REQUEST_METHOD"]==="POST"){
 $correo = $_POST["Correo"] ?? "";
$contrasena = $_POST["contrasena"] ?? "";
//  echo "El formulario llego correctamente";
// BUSCAR LA CUENTA Y SU ROL POR CORREO
$sql = "SELECT tb_usuario.id, tb_usuario.usuario, tb_usuario.contrasena_hash,
               cat_rol.descripcion AS rol
        FROM tb_usuario
        INNER JOIN tb_persona
            ON tb_usuario.id_tb_persona = tb_persona.id
        INNER JOIN cat_rol
            ON tb_usuario.id_cat_rol = cat_rol.id
        WHERE tb_persona.correo = ?
          AND tb_usuario.activo = 1
          AND cat_rol.activo = 1";

$stmt = $db->prepare($sql);
$stmt->bind_param("s", $correo);
$stmt->execute();

$resultado = $stmt->get_result();
$usuario = $resultado->fetch_assoc();

// COMPROBAR EL USUARIO Y LA CONTRASEÑA
if ($usuario && password_verify($contrasena, $usuario["contrasena_hash"])) {
    session_start();
    session_regenerate_id(true);

    // GUARDAR EL IDENTIFICADOR EN LA SESIÓN
    $_SESSION["usuario_id"] = $usuario["id"];
    $_SESSION["rol"] = $usuario["rol"];

    // GUARDAR EL NOMBRE DE USUARIO EN LA SESIÓN
    $_SESSION["nombre_usuario"] = $usuario["usuario"];


    // ENVIAR AL USUARIO A LA PÁGINA PRINCIPAL
    header("Location: index.php");
    exit;
} else {
    header("Location: iniciarSesion.html?error=credenciales");
    exit;
}
}
?>
