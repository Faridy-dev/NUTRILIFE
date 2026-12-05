<?php
//COMPROBAR QUE EL USUARIO HAYA INICIADO SESION
session_start();
if(!isset($_SESSION["usuario_id"], $_SESSION["rol"])){
http_response_code(401);
exit("Debes iniciar sesion.");
}
if($_SESSION["rol"] !=="Paciente" && $_SESSION["rol"] !== "Nutriologo"){
    http_response_code(401);
    exit("No tienes permiso para consultar horarios");
}


//RECIBIR EL NUTRIOLOGO Y LA FECHA
$idNutriologo = filter_input(INPUT_GET, "nutriologo", FILTER_VALIDATE_INT);
$fecha = $_GET["fecha"] ?? "";

//COMPROBAR QUE LOS DATOS SEAN VALIDOS
$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);

if (!$idNutriologo || $idNutriologo < 1 ||
    !$fechaValida || $fechaValida->format("Y-m-d") !== $fecha) {
    http_response_code(400);
    exit("Selecciona un nutriólogo y una fecha válidos.");
}

//CONECTAR A LA BASE DE DATOS
require "conexion.php";
//IDENTFICAR EL DIA DE LA SEMANA
$diaSemana=[
    1=> "lunes",
    2=> "martes",
    3=> "miercoles",
    4=> "jueves",
    5=> "viernes",
    6=> "sabado",
    7=> "domingo",
];
$numeroDia =(int) $fechaValida-> format("N");
$dia = $diaSemana[$numeroDia];

//BUSCAR LOS BLOQUES LABORALES DE ESE DIA
$sql = "SELECT h.hora_inicial, h.hora_final
FROM tb_nutriologo_horario AS h
INNER JOIN tb_nutriologo AS n ON h.id_tb_nutriologo =n.id
INNER JOIN tb_usuario AS u ON n.id_tb_usuario =u.id
WHERE h.id_tb_nutriologo =?
AND h.activo=1
AND u.activo= 1
AND h.$dia = 1
ORDER BY h.hora_inicial";

$stmt = $db->prepare($sql);
$stmt-> bind_param("i", $idNutriologo);
$stmt->execute();

$horarios =$stmt->get_result();

//MOSTRAR LOS BLOQUES SOLO PARA ESTA PRUEBA
if ($horarios->num_rows === 0) {
    echo "El nutriólogo no tiene horario laboral para ese día.";
} else {
    while ($horario = $horarios->fetch_assoc()) {
        echo htmlspecialchars($horario["hora_inicial"]);
        echo " a ";
        echo htmlspecialchars($horario["hora_final"]);
        echo "<br>";
    }
}
?>