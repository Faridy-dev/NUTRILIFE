<?php

// COMPROBAR QUE LA CUENTA DE LA SESIÓN SIGA ACTIVA
$sqlCuenta = "SELECT id
    FROM tb_usuario
    WHERE id = ? AND activo = 1";

$stmtCuenta = $db->prepare($sqlCuenta);
$stmtCuenta->bind_param("i", $_SESSION["usuario_id"]);
$stmtCuenta->execute();

$cuentaActiva = $stmtCuenta->get_result()->fetch_assoc();

if (!$cuentaActiva) {
    session_destroy();
    header("Location: iniciarSesion.html");
    exit;
}