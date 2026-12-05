<?php
// PREPARAR EL FORMULARIO DE REGISTRO DEL PACIENTE
session_start();
if (empty($_SESSION["token_registro"])) {
    $_SESSION["token_registro"] = bin2hex(random_bytes(32));
}
$datosRegistro = $_SESSION["datos_registro"] ?? [];
unset($_SESSION["datos_registro"]);
function valorRegistro($campo, $datos) {
    return htmlspecialchars($datos[$campo] ?? "", ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta - Nutrilife</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="js/mensajes.js" defer></script>
</head>
<body class="auth-page">
    <?php require "components/mensaje.php"; ?>
    <div id="navbar-placeholder"
         data-sesion="<?php echo isset($_SESSION['usuario_id']) ? '1' : '0'; ?>"
         data-usuario="<?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
         data-paciente="<?php echo ($_SESSION['rol'] ?? '') === 'Paciente' ? '1' : '0'; ?>"
         data-nutriologo="<?php echo ($_SESSION['rol'] ?? '') === 'Nutriologo' ? '1' : '0'; ?>"
         data-administrador="<?php echo ($_SESSION['rol'] ?? '') === 'Administrador' ? '1' : '0'; ?>"></div>

    <main class="auth-layout auth-layout-registro">
        <section class="auth-intro" aria-labelledby="registro-bienvenida">
            <span class="auth-etiqueta">BIENVENIDO A NUTRILIFE</span>
            <h1 id="registro-bienvenida">Cuidar de ti comienza con un paso</h1>
            <p>Crea tu cuenta para elegir una consulta y llevar tus próximas citas contigo.</p>
            <div class="auth-intro-detalle"><span aria-hidden="true">✓</span> Elige a tu nutrióloga o nutriólogo</div>
            <div class="auth-intro-detalle"><span aria-hidden="true">✓</span> Consulta tus citas cuando lo necesites</div>
        </section>

        <section class="auth-card" aria-labelledby="registro-titulo">
            <div class="auth-card-encabezado">
                <span class="auth-kicker">TU ESPACIO DE BIENESTAR</span>
                <h2 id="registro-titulo">Crear cuenta</h2>
                <p>Completa tus datos para comenzar. <span class="auth-requerido">* Campos obligatorios</span></p>
            </div>
            <form id="formularioRegistro" class="auth-form" action="registrarPaciente.php" method="post">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION["token_registro"], ENT_QUOTES, "UTF-8"); ?>">
                <div class="auth-grid">
                    <div class="auth-campo"><label for="nombre">Nombre(s) *</label><input type="text" name="nombre" id="nombre" maxlength="100" autocomplete="given-name" required autofocus value="<?php echo valorRegistro('nombre', $datosRegistro); ?>" placeholder="Tu nombre"></div>
                    <div class="auth-campo"><label for="primer_apellido">Primer apellido *</label><input type="text" name="primer_apellido" id="primer_apellido" maxlength="100" autocomplete="family-name" required value="<?php echo valorRegistro('primer_apellido', $datosRegistro); ?>" placeholder="Tu primer apellido"></div>
                    <div class="auth-campo"><label for="segundo_apellido">Segundo apellido</label><input type="text" name="segundo_apellido" id="segundo_apellido" maxlength="100" value="<?php echo valorRegistro('segundo_apellido', $datosRegistro); ?>" placeholder="Opcional"></div>
                    <div class="auth-campo"><label for="Correo">Correo electrónico *</label><input type="email" name="correo" id="Correo" maxlength="254" autocomplete="email" required value="<?php echo valorRegistro('correo', $datosRegistro); ?>" placeholder="ejemplo@correo.com"></div>
                    <div class="auth-campo"><label for="NombreUsuario">Nombre de usuario *</label><input type="text" name="usuario" id="NombreUsuario" maxlength="50" autocomplete="username" required value="<?php echo valorRegistro('usuario', $datosRegistro); ?>" placeholder="Elige un usuario"></div>
                    <div class="auth-campo"><label for="telefono">Teléfono o WhatsApp *</label><input type="tel" id="telefono" name="telefono" inputmode="numeric" autocomplete="tel-national" minlength="10" maxlength="10" pattern="[0-9]{10}" required value="<?php echo valorRegistro('telefono', $datosRegistro); ?>" placeholder="10 dígitos" oninput="this.value=this.value.replace(/[^0-9]/g, '')"></div>
                    <div class="auth-campo"><label for="contrasena">Contraseña *</label><div class="campo-contrasena auth-contrasena"><input type="password" id="contrasena" name="contrasena" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Mínimo 8 caracteres" required><button type="button" id="btnOjo" aria-label="Mostrar contraseñas"><svg id="iconoOjo" class="icono" viewBox="0 0 24 24" aria-hidden="true"><path id="dibujoOjo" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle id="pupila" cx="12" cy="12" r="3"/></svg></button></div></div>
                    <div class="auth-campo"><label for="confirmarContrasena">Confirmar contraseña *</label><input type="password" id="confirmarContrasena" name="confirmarContrasena" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Repite tu contraseña" required></div>
                </div>
                <button type="submit" class="auth-boton">Crear mi cuenta</button>
                <p class="auth-pie">¿Ya tienes cuenta? <a href="iniciarSesion.html">Inicia sesión</a></p>
            </form>
        </section>
    </main>
    <script src="js/script.js"></script>
</body>
</html>
