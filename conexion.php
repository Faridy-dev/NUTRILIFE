<?php

// CARGAR LOS DATOS DE LA CONEXIÓN LOCAL
$configuracion = require __DIR__ . "/config.local.php";

try {
    // CONECTAR CON LA BASE DE DATOS
    $db = mysqli_connect(
        $configuracion["servidor"],
        $configuracion["usuario"],
        $configuracion["contrasena"],
        $configuracion["base_datos"],
        (int) $configuracion["puerto"]
    );

    // USAR UTF-8 PARA QUE SE GUARDEN BIEN LOS ACENTOS Y LA Ñ
    mysqli_set_charset($db, "utf8mb4");

    //echo "Conexión exitosa a la base de datos";
} catch (mysqli_sql_exception $error) {
    // MOSTRAR UN MENSAJE SIN EXPONER LOS DATOS DE CONEXIÓN
    exit("No se pudo conectar a la base de datos. Revisa la configuración.");
}