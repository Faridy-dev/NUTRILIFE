<?php
$mensajeVentana = $_SESSION["mensaje_usuario"] ?? $_SESSION["mensaje_horario"] ?? null;
$tituloVentana = $_SESSION["titulo_mensaje"] ?? "¡Listo!";
if ($mensajeVentana !== null): ?>

    <!-- VENTANA PARA MOSTRAR UN MENSAJE -->
    <dialog id="ventanaMensaje" class="ventana-mensaje">
        <div class="icono-mensaje"><?php echo $tituloVentana === "Aviso" ? "!" : "✓"; ?></div>

        <h2><?php echo htmlspecialchars($tituloVentana, ENT_QUOTES, "UTF-8"); ?></h2>

        <p>
            <?php echo htmlspecialchars($mensajeVentana, ENT_QUOTES, "UTF-8"); ?>
        </p>

        <button type="button" id="cerrarVentanaMensaje">Aceptar</button>
    </dialog>

    <script>
    // ABRIR Y CERRAR LA VENTANA DEL MENSAJE
    const ventanaMensaje = document.getElementById("ventanaMensaje");
    const cerrarVentanaMensaje = document.getElementById("cerrarVentanaMensaje");

    ventanaMensaje.showModal();

    cerrarVentanaMensaje.addEventListener("click", function () {
        ventanaMensaje.close();
    });
</script>

    <?php unset($_SESSION["mensaje_usuario"], $_SESSION["mensaje_horario"], $_SESSION["titulo_mensaje"]); ?>

<?php endif; ?>
