<?php

// INICIAR LA SESIÓN PARA PODER CERRARLA
session_start();

// ELIMINAR LOS DATOS GUARDADOS EN LA SESIÓN
session_unset();

// DESTRUIR LA SESIÓN
session_destroy();

// REGRESAR A LA PÁGINA DE INICIO DE SESIÓN
header("Location: iniciarSesion.html");
exit;