<?php

// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

// SOLO EL NUTRIÓLOGO PUEDE GUARDAR HORARIOS
if ($_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE LOS DATOS LLEGUEN POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Abre la página de Mis horarios.");
}

// RECIBIR LOS DÍAS Y LOS DOS BLOQUES
$dias = $_POST["dias"] ?? [];
$inicio1 = $_POST["inicio_1"] ?? "";
$fin1 = $_POST["fin_1"] ?? "";
$inicio2 = $_POST["inicio_2"] ?? "";
$fin2 = $_POST["fin_2"] ?? "";

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// BUSCAR EL PERFIL DEL NUTRIÓLOGO QUE INICIÓ SESIÓN
$sql = "SELECT id FROM tb_nutriologo WHERE id_tb_usuario = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $_SESSION["usuario_id"]);
$stmt->execute();

$resultado = $stmt->get_result();
$nutriologo = $resultado->fetch_assoc();

// COMPROBAR QUE EXISTA EL PERFIL
if (!$nutriologo) {
    exit("No se encontró el perfil del nutriólogo.");
}

$idNutriologo = $nutriologo["id"];

// COMPROBAR QUE SE HAYA ELEGIDO AL MENOS UN DÍA
if (empty($dias)) {
    exit("Selecciona al menos un día laboral.");
}

// COMPROBAR QUE EL PRIMER BLOQUE ESTÉ COMPLETO Y EN ORDEN
if ($inicio1 === "" || $fin1 === "" || $fin1 <= $inicio1) {
    exit("Revisa las horas del bloque 1.");
}

// COMPROBAR EL SEGUNDO BLOQUE SI SE LLENÓ ALGUNO DE SUS CAMPOS
if ($inicio2 !== "" || $fin2 !== "") {
    if ($inicio2 === "" || $fin2 === "" || $fin2 <= $inicio2) {
        exit("Revisa las horas del bloque 2.");
    }

    // EVITAR QUE LOS DOS BLOQUES SE ENCIMEN
    if ($inicio1 < $fin2 && $inicio2 < $fin1) {
        exit("Los bloques de horario no deben encimarse.");
    }
}

// INDICAR QUÉ DÍAS FUERON SELECCIONADOS
$lunes = in_array("lunes", $dias) ? 1 : 0;
$martes = in_array("martes", $dias) ? 1 : 0;
$miercoles = in_array("miercoles", $dias) ? 1 : 0;
$jueves = in_array("jueves", $dias) ? 1 : 0;
$viernes = in_array("viernes", $dias) ? 1 : 0;
$sabado = in_array("sabado", $dias) ? 1 : 0;
$domingo = in_array("domingo", $dias) ? 1 : 0;

// BUSCAR LOS HORARIOS ACTIVOS DEL NUTRIÓLOGO
$sqlExistentes = "SELECT hora_inicial, hora_final,
    lunes, martes, miercoles, jueves, viernes, sabado, domingo
    FROM tb_nutriologo_horario
    WHERE id_tb_nutriologo = ? AND activo = 1";

$stmtExistentes = $db->prepare($sqlExistentes);
$stmtExistentes->bind_param("i", $idNutriologo);
$stmtExistentes->execute();

$horariosExistentes = $stmtExistentes->get_result();

// REUNIR LOS BLOQUES QUE EL NUTRIÓLOGO ESCRIBIÓ
$bloques = [
    [$inicio1, $fin1]
];

if ($inicio2 !== "" && $fin2 !== "") {
    $bloques[] = [$inicio2, $fin2];
}

// REVISAR LOS HORARIOS QUE YA ESTÁN GUARDADOS
while ($horario = $horariosExistentes->fetch_assoc()) {
    foreach ($dias as $dia) {
        // COMPROBAR SI EL HORARIO EXISTENTE INCLUYE ESE DÍA
        if (isset($horario[$dia]) && $horario[$dia] == 1) {
            foreach ($bloques as $bloque) {
                $inicioExistente = substr($horario["hora_inicial"], 0, 5);
                $finExistente = substr($horario["hora_final"], 0, 5);

                if ($bloque[0] < $finExistente && $inicioExistente < $bloque[1]) {
                    exit("El nuevo horario se encima con uno que ya tienes guardado.");
                }
            }
        }
    }
}

// PREPARAR LA CONSULTA PARA GUARDAR UN BLOQUE DE HORARIO
$sqlHorario = "INSERT INTO tb_nutriologo_horario
    (id_tb_nutriologo, hora_inicial, hora_final,
     lunes, martes, miercoles, jueves, viernes, sabado, domingo)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmtHorario = $db->prepare($sqlHorario);

// GUARDAR TODOS LOS BLOQUES JUNTOS
$db->begin_transaction();

try {
    foreach ($bloques as $bloque) {
        $inicioBloque = $bloque[0];
        $finBloque = $bloque[1];

        $stmtHorario->bind_param(
            "issiiiiiii",
            $idNutriologo,
            $inicioBloque,
            $finBloque,
            $lunes,
            $martes,
            $miercoles,
            $jueves,
            $viernes,
            $sabado,
            $domingo
        );

        $stmtHorario->execute();
    }

    $db->commit();
    echo "Horario guardado correctamente.";
} catch (mysqli_sql_exception $error) {
    $db->rollback();
    echo "No se pudo guardar el horario.";
}