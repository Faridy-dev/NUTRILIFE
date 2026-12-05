<?php
// VENTANA CON LAS CITAS AFECTADAS POR UN CAMBIO DE HORARIO
$avisoHorario = $_SESSION["aviso_horario"] ?? null;
unset($_SESSION["aviso_horario"]);
if ($avisoHorario):
?>
<dialog id="avisoHorario" class="ventana-mensaje ventana-citas">
    <div class="icono-mensaje">!</div>
    <h2>Hay citas programadas</h2>
    <p>Las siguientes citas coinciden con este horario:</p>
    <ul class="lista-citas-aviso">
        <?php foreach ($avisoHorario["citas"] as $cita): ?>
            <li>
                <?php if (!empty($cita["nombre_completo"])): ?>
                    <?php echo htmlspecialchars($cita["nombre_completo"], ENT_QUOTES, "UTF-8"); ?> —
                <?php endif; ?>
                <?php echo htmlspecialchars($cita["inicio"], ENT_QUOTES, "UTF-8"); ?> a
                <?php echo htmlspecialchars($cita["fin"], ENT_QUOTES, "UTF-8"); ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <p>Las citas no se cancelarán automáticamente. Si continúas, deberás avisar a los pacientes y reprogramar sus citas.</p>
    <div class="acciones-ventana-mensaje">
        <button type="button" class="boton-cancelar-mensaje" id="cerrarAvisoHorario">Volver</button>
        <form action="<?php echo $avisoHorario["tipo"] === "quitar" ? "quitarHorario.php" : "confirmarBloqueo.php"; ?>" method="post">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($avisoHorario["token"], ENT_QUOTES, "UTF-8"); ?>">
            <?php if ($avisoHorario["tipo"] === "quitar"): ?>
                <input type="hidden" name="horario_id" value="<?php echo (int) $avisoHorario["horario_id"]; ?>">
                <input type="hidden" name="confirmar" value="1">
            <?php endif; ?>
            <button type="submit"><?php echo $avisoHorario["tipo"] === "quitar" ? "Sí, quitar horario" : "Sí, bloquear"; ?></button>
        </form>
    </div>
</dialog>
<script>
    const avisoHorario = document.getElementById("avisoHorario");
    avisoHorario.showModal();
    document.getElementById("cerrarAvisoHorario").addEventListener("click", function () {
        avisoHorario.close();
    });
</script>
<?php endif; ?>
