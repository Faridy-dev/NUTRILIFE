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
$consultorioSolicitado = $_GET["consultorio"] ?? "";
if (!is_string($consultorioSolicitado)) {
    http_response_code(400);
    exit("Selecciona un consultorio válido.");
}
$idConsultorio = null;
if ($consultorioSolicitado !== "") {
    $idConsultorio = filter_var($consultorioSolicitado, FILTER_VALIDATE_INT);
    if (!$idConsultorio || $idConsultorio < 1) {
        http_response_code(400);
        exit("Selecciona un consultorio válido.");
    }
}

// DURACIÓN DE CADA CITA EN MINUTOS
$duracionCita = 45;

// OBTENER LA FECHA Y HORA ACTUALES DE MÉXICO
date_default_timezone_set("America/Mexico_City");
$ahora = new DateTime(); 

//COMPROBAR QUE LOS DATOS SEAN VALIDOS
$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);

if (!$idNutriologo || $idNutriologo < 1 ||
    !$fechaValida || $fechaValida->format("Y-m-d") !== $fecha) {
    http_response_code(400);
    exit("Selecciona un nutriólogo y una fecha válidos.");
}

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "verificarCuentaActiva.php";

if ($idConsultorio !== null) {
    $stmtConsultorio = $db->prepare("SELECT c.id FROM cat_consultorio c INNER JOIN cat_direccion d ON d.id = c.id_cat_direccion WHERE c.id = ? AND c.activo = 1");
    $stmtConsultorio->bind_param("i", $idConsultorio);
    $stmtConsultorio->execute();
    if (!$stmtConsultorio->get_result()->fetch_assoc()) {
        http_response_code(400);
        exit("El consultorio no está disponible.");
    }
}

// IDENTIFICAR EL DÍA DE LA SEMANA
$diasSemana = [
    1 => "lunes",
    2 => "martes",
    3 => "miercoles",
    4 => "jueves",
    5 => "viernes",
    6 => "sabado",
    7 => "domingo"
];

$numeroDia = (int) $fechaValida->format("N");
$dia = $diasSemana[$numeroDia];

// BUSCAR LOS BLOQUES LABORALES DE ESE DÍA
$sql = "SELECT h.hora_inicial, h.hora_final
    FROM tb_nutriologo_horario AS h
    INNER JOIN tb_nutriologo AS n ON h.id_tb_nutriologo = n.id
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    WHERE h.id_tb_nutriologo = ?
      AND h.activo = 1
      AND u.activo = 1
      AND n.acepta_citas = 1
      AND h.$dia = 1
    ORDER BY h.hora_inicial";

$stmt = $db->prepare($sql);
$stmt->bind_param("i", $idNutriologo);
$stmt->execute();

$horarios = $stmt->get_result();

//GENERAR CITAS DE 45 MINUTOS DENTRO DE CADA BLOQUE
$horasDisponibles =[];
while($horario=$horarios->fetch_assoc()){
    $inicio=new DateTime($fecha . " ". $horario["hora_inicial"]);
    $finBloque=new DateTime($fecha . " " . $horario["hora_final"]);

    while(true){
        //CALCULAR A QUE HORA TERMINARIA LA CITA
        $finCita =clone $inicio;
        $finCita -> modify("+{$duracionCita} minutes");

        //NO AGREGAR CITAS QUE TERMINEN FUERA DE HORARIO LABORAL
        if($finCita > $finBloque){
            break;
        }
        
       // AGREGAR SOLO HORAS QUE TODAVÍA NO HAN PASADO
if ($inicio > $ahora) {
    $horasDisponibles[] = $inicio->format("H:i");
}

        //LA SIGUIENTE CITA COMIENZA AL TERMINAR LA ANTERIOR
        $inicio =$finCita;
    }
}
//CONSULTAR LOS BLOQUEOS DEL NUTRIOLOGO PARA LA FECHA
$sqlBloqueos = "SELECT todo_el_dia, hora_inicia, hora_final
FROM tb_nutriologo_horario_evento
WHERE id_tb_nutriologo = ? AND fecha =?";

$stmtBloqueos = $db->prepare($sqlBloqueos);
$stmtBloqueos->bind_param("is", $idNutriologo, $fecha);
$stmtBloqueos->execute();

$bloqueos=$stmtBloqueos->get_result()->fetch_all(MYSQLI_ASSOC);

//QUITAR LAS CITAS QUE SE CRUCEN CON UN BLOQUEO
$horasSinBloqueo=[];
foreach ($horasDisponibles as $hora) {
    $inicioCita=$hora . ":00";

   $finCita = new DateTime($fecha . " " . $inicioCita);
    $finCita->modify("+{$duracionCita} minutes");
    $finCita = $finCita->format("H:i:s");
  $bloqueada = false;

    foreach ($bloqueos as $bloqueo){
        if ($bloqueo["todo_el_dia"] == 1) {
            $bloqueada = true;
            break;
        }

        if (
            $inicioCita < $bloqueo["hora_final"] &&
            $bloqueo["hora_inicia"] < $finCita
        ) {
            $bloqueada = true;
            break;
        }
    }

    if (!$bloqueada) {
        $horasSinBloqueo[] = $hora;
    }
}

$horasDisponibles = $horasSinBloqueo;

//PREPARAR EL INICIO Y EL FINAL DE LA FECHA CONSULTADA
$inicioDia = $fecha . " 00:00:00";

$diaSiguiente = new DateTime($fecha);
$diaSiguiente->modify("+1 day");
$finDia = $diaSiguiente->format("Y-m-d") . " 00:00:00";

//CONSULTAR LAS CITAS ACTIVAS DE NUTRIOLOGO
$sqlCitas = "SELECT inicio, fin
FROM tb_cita
WHERE id_tb_nutriologo =?
AND  activo=1
AND cancelacion IS NULL
AND inicio <?
AND fin > ?";

$stmtCitas = $db->prepare($sqlCitas);
$stmtCitas->bind_param("iss", $idNutriologo, $finDia, $inicioDia);
$stmtCitas->execute();
$citasOcupadas = $stmtCitas->get_result()->fetch_all(MYSQLI_ASSOC);

// SI SE ELIGIÓ CONSULTORIO, EXCLUIR TAMBIÉN SUS HORAS OCUPADAS
if ($idConsultorio !== null) {
    $stmtConsultorio = $db->prepare("SELECT inicio, fin FROM tb_cita WHERE id_cat_consultorio = ? AND activo = 1 AND cancelacion IS NULL AND inicio < ? AND fin > ?");
    $stmtConsultorio->bind_param("iss", $idConsultorio, $finDia, $inicioDia);
    $stmtConsultorio->execute();
    $citasOcupadas = array_merge($citasOcupadas, $stmtConsultorio->get_result()->fetch_all(MYSQLI_ASSOC));
}

//QUITAR LAS HORAS QUE SE CRUCEN CON UNA CITA AGENDADA
$horasLibres =[];
foreach ($horasDisponibles as $hora){
    $inicioOpcion =$fecha . " " . $hora . ":00";

    $finOpcion = new DateTime($inicioOpcion);
    $finOpcion-> modify("+{$duracionCita} minutes");
    $finOpcion = $finOpcion->format("Y-m-d H:i:s");

    $ocupada =false;
    foreach ($citasOcupadas as $cita){
        if(
            $inicioOpcion < $cita["fin"] &&
            $cita["inicio"]< $finOpcion
        ){
            $ocupada =true;
            break;
        }
    }
    if(!$ocupada){
        $horasLibres[]= $hora;
    }
}
$horasDisponibles = $horasLibres;

// ENVIAR LAS HORAS DISPONIBLES EN FORMATO JSON
header("Content-Type: application/json; charset=utf-8");

echo json_encode([
    "horas" => $horasDisponibles
]);
?>
