<?php
// GUARDAR UN AVISO PARA MOSTRARLO AL VOLVER A LA PÁGINA
function notificarYVolver(string $mensaje, string $pagina): void {
    $_SESSION["mensaje_usuario"] = $mensaje;
    $_SESSION["titulo_mensaje"] = "Aviso";
    header("Location: " . $pagina);
    exit;
}
