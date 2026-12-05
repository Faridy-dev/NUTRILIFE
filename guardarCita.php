<?php

// INICIAR LA SESIÓN
session_start();

// COMPROBAR QUE EL USUARIO HAYA INICIADO SESIÓN
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    http_response_code(401);
    exit("Debes iniciar sesión.");
}

// PERMITIR QUE PACIENTES Y NUTRIÓLOGOS AGENDEN CITAS
if ($_SESSION["rol"] !== "Paciente" && $_SESSION["rol"] !== "Nutriologo") {
    http_response_code(403);
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE LOS DATOS LLEGUEN POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Abre la página de Agendar cita.");
}
// COMPROBAR QUE LA CITA PROVIENE DE LA SESIÓN ACTUAL
$tokenCita = $_POST["token"] ?? "";
if (!is_string($tokenCita) || !isset($_SESSION["token_cita"]) || !hash_equals($_SESSION["token_cita"], $tokenCita)) {
    http_response_code(403);
    exit("La solicitud de cita no es válida. Recarga la página.");
}
// RECIBIR LOS DATOS DE LA CITA
$idNutriologo = $_POST["nutriologo"] ?? "";
$idPacienteSeleccionado = $_POST["paciente"] ?? "";

// RECIBIR EL CONSULTORIO SELECCIONADO
$idConsultorio = $_POST["consultorio"] ?? "";
$fecha = $_POST["fecha"] ?? "";
$hora = $_POST["hora"] ?? "";
$modalidad = $_POST["modalidad"] ?? "";
$observaciones = $_POST["observaciones"] ?? "";

// VALIDAR LAS OBSERVACIONES
if (!is_string($observaciones)) {
    exit("Las observaciones no son válidas.");
}

$observaciones = trim($observaciones);

if (mb_strlen($observaciones, "UTF-8") > 1000) {
    exit("Las observaciones no pueden superar 1000 caracteres.");
}

// COMPROBAR EL IDENTIFICADOR DEL NUTRIÓLOGO
$idNutriologo = filter_var($idNutriologo, FILTER_VALIDATE_INT);

if (!$idNutriologo || $idNutriologo < 1) {
    exit("Selecciona un nutriólogo válido.");
}

// COMPROBAR LA MODALIDAD
if ($modalidad !== "en_linea" && $modalidad !== "presencial") {
    exit("Selecciona una modalidad válida.");
}

// COMPROBAR EL CONSULTORIO SEGÚN LA MODALIDAD
if ($modalidad === "presencial") {
    $idConsultorio = filter_var($idConsultorio, FILTER_VALIDATE_INT);

    if (!$idConsultorio || $idConsultorio < 1) {
        exit("Selecciona un consultorio válido.");
    }
} else {
    // UNA CITA EN LÍNEA NO USA CONSULTORIO
    $idConsultorio = null;
}

// USAR LA HORA LOCAL PARA VALIDAR LA CITA
date_default_timezone_set("America/Mexico_City");

// COMPROBAR QUE FECHA Y HORA SEAN TEXTO
if (!is_string($fecha) || !is_string($hora)) {
    exit("Selecciona una fecha y una hora válidas.");
}

// CREAR LA FECHA Y HORA DE INICIO
$inicioCita = DateTime::createFromFormat("!Y-m-d H:i", $fecha . " " . $hora);

if (
    !$inicioCita ||
    $inicioCita->format("Y-m-d H:i") !== $fecha . " " . $hora
) {
    exit("Selecciona una fecha y una hora válidas.");
}

// IMPEDIR CITAS EN EL PASADO
$ahora = new DateTime();

if ($inicioCita <= $ahora) {
    exit("Selecciona una fecha y hora futuras.");
}
// DURACIÓN DE LA CITA EN MINUTOS
$duracionCita = 45;

// CALCULAR LA FECHA Y HORA EN QUE TERMINARÁ LA CITA
$finCita = clone $inicioCita;
$finCita->modify("+{$duracionCita} minutes"); 

// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// COMPROBAR QUE LA CUENTA SIGA ACTIVA
require "verificarCuentaActiva.php";

// COMPROBAR QUE EL CONSULTORIO PRESENCIAL ESTÉ DISPONIBLE
if ($modalidad === "presencial") {
    $sqlConsultorio = "SELECT c.id
        FROM cat_consultorio AS c
        INNER JOIN cat_direccion AS d ON c.id_cat_direccion = d.id
        WHERE c.id = ? AND c.activo = 1";

    $stmtConsultorio = $db->prepare($sqlConsultorio);
    $stmtConsultorio->bind_param("i", $idConsultorio);
    $stmtConsultorio->execute();

    if (!$stmtConsultorio->get_result()->fetch_assoc()) {
        exit("El consultorio seleccionado no está disponible.");
    }
}

// COMPROBAR QUE EL NUTRIÓLOGO AGENDE CON SU PROPIO PERFIL
if ($_SESSION["rol"] === "Nutriologo") {
    $sqlMiPerfil = "SELECT id
        FROM tb_nutriologo
        WHERE id_tb_usuario = ?";

    $stmtMiPerfil = $db->prepare($sqlMiPerfil);
    $stmtMiPerfil->bind_param("i", $_SESSION["usuario_id"]);
    $stmtMiPerfil->execute();

    $miPerfil = $stmtMiPerfil->get_result()->fetch_assoc();

    if (!$miPerfil || (int) $miPerfil["id"] !== $idNutriologo) {
        http_response_code(403);
        exit("Solo puedes agendar citas con tu propio perfil.");
    }
}

// IDENTIFICAR AL PACIENTE SEGÚN QUIÉN AGENDA
if ($_SESSION["rol"] === "Nutriologo") {
    // EL NUTRIÓLOGO ELIGE UN PACIENTE REGISTRADO
    $idBusqueda = filter_var($idPacienteSeleccionado, FILTER_VALIDATE_INT);

    if (!$idBusqueda || $idBusqueda < 1) {
        exit("Selecciona un paciente válido.");
    }

    $sqlPaciente = "SELECT p.id
        FROM tb_paciente AS p
        INNER JOIN tb_usuario AS u ON p.id_tb_usuario = u.id
        INNER JOIN cat_rol AS r ON u.id_cat_rol = r.id
        WHERE p.id = ? AND u.activo = 1 AND r.descripcion = 'Paciente' AND r.activo = 1";
} else {
    // EL PACIENTE AGENDA PARA SÍ MISMO
    $idBusqueda = (int) $_SESSION["usuario_id"];

    $sqlPaciente = "SELECT p.id
        FROM tb_paciente AS p
        INNER JOIN tb_usuario AS u ON p.id_tb_usuario = u.id
        INNER JOIN cat_rol AS r ON u.id_cat_rol = r.id
        WHERE u.id = ? AND u.activo = 1 AND r.descripcion = 'Paciente' AND r.activo = 1";
}

// COMPROBAR QUE EL PERFIL DEL PACIENTE EXISTA Y ESTÉ ACTIVO
$stmtPaciente = $db->prepare($sqlPaciente);
$stmtPaciente->bind_param("i", $idBusqueda);
$stmtPaciente->execute();

$paciente = $stmtPaciente->get_result()->fetch_assoc();

if (!$paciente) {
    exit("No se encontró un perfil de paciente activo.");
}

$idPaciente = $paciente["id"];

// INICIAR LA TRANSACCIÓN
$db->begin_transaction();

// BLOQUEAR TEMPORALMENTE EL REGISTRO DEL NUTRIÓLOGO
$sqlCandado = "SELECT id FROM tb_nutriologo WHERE id = ? FOR UPDATE";
$stmtCandado = $db->prepare($sqlCandado);
$stmtCandado->bind_param("i", $idNutriologo);
$stmtCandado->execute();

if (!$stmtCandado->get_result()->fetch_assoc()) {
    $db->rollback();
    exit("No se encontró el nutriólogo seleccionado.");
}

// RESERVAR EL PACIENTE Y EL CONSULTORIO PARA EVITAR CITAS SIMULTÁNEAS
$stmtCandadoPaciente = $db->prepare("SELECT id FROM tb_paciente WHERE id = ? FOR UPDATE");
$stmtCandadoPaciente->bind_param("i", $idPaciente);
$stmtCandadoPaciente->execute();
if (!$stmtCandadoPaciente->get_result()->fetch_assoc()) {
    $db->rollback();
    exit("El paciente no está disponible.");
}
if ($modalidad === "presencial") {
    // LA ASIGNACIÓN SE REVISA CON EL NUTRIÓLOGO BLOQUEADO PARA EVITAR CAMBIOS SIMULTÁNEOS
    $stmtAsignacion = $db->prepare("SELECT 1 FROM tb_nutriologo_consultorio WHERE id_tb_nutriologo = ? AND id_cat_consultorio = ?");
    $stmtAsignacion->bind_param("ii", $idNutriologo, $idConsultorio);
    $stmtAsignacion->execute();
    if (!$stmtAsignacion->get_result()->fetch_assoc()) {
        $db->rollback();
        exit("El consultorio no está asignado a este nutriólogo.");
    }
    $stmtCandadoConsultorio = $db->prepare("SELECT c.id FROM cat_consultorio c INNER JOIN cat_direccion d ON d.id = c.id_cat_direccion WHERE c.id = ? AND c.activo = 1 FOR UPDATE");
    $stmtCandadoConsultorio->bind_param("i", $idConsultorio);
    $stmtCandadoConsultorio->execute();
    if (!$stmtCandadoConsultorio->get_result()->fetch_assoc()) {
        $db->rollback();
        exit("El consultorio seleccionado no está disponible.");
    }
}

// COMPROBAR QUE EL NUTRIÓLOGO EXISTA Y ESTÉ ACTIVO
$sqlNutriologo = "SELECT n.id
    FROM tb_nutriologo AS n
    INNER JOIN tb_usuario AS u ON n.id_tb_usuario = u.id
    INNER JOIN cat_rol AS r ON u.id_cat_rol = r.id
    WHERE n.id = ?
      AND u.activo = 1
      AND n.acepta_citas = 1
      AND r.descripcion = 'Nutriologo'";

$stmtNutriologo = $db->prepare($sqlNutriologo);
$stmtNutriologo->bind_param("i", $idNutriologo);
$stmtNutriologo->execute();

$nutriologo = $stmtNutriologo->get_result()->fetch_assoc();

if (!$nutriologo) {
    exit("El nutriólogo seleccionado no está disponible.");
}

// BUSCAR LA MODALIDAD EN EL CATÁLOGO
if ($modalidad === "en_linea") {
    $nombreModalidad = "En linea";
} else {
    $nombreModalidad = "Presencial";
}

$sqlModalidad = "SELECT id
    FROM cat_cita_modalidad
    WHERE descripcion = ? AND activo = 1";

$stmtModalidad = $db->prepare($sqlModalidad);
$stmtModalidad->bind_param("s", $nombreModalidad);
$stmtModalidad->execute();

$modalidadEncontrada = $stmtModalidad->get_result()->fetch_assoc();

if (!$modalidadEncontrada) {
    exit("La modalidad seleccionada no está disponible.");
}

$idModalidad = $modalidadEncontrada["id"];

// IDENTIFICAR EL DÍA DE LA SEMANA DE LA CITA
$diasSemana = [
    1 => "lunes",
    2 => "martes",
    3 => "miercoles",
    4 => "jueves",
    5 => "viernes",
    6 => "sabado",
    7 => "domingo"
];

$numeroDia = (int) $inicioCita->format("N");
$dia = $diasSemana[$numeroDia];

// OBTENER LAS HORAS DE INICIO Y FIN
$horaInicio = $inicioCita->format("H:i:s");
$horaFin = $finCita->format("H:i:s");

// NO PERMITIR QUE LA CITA TERMINE AL DÍA SIGUIENTE
if ($finCita->format("Y-m-d") !== $inicioCita->format("Y-m-d")) {
    $db->rollback();
    exit("La cita debe comenzar y terminar el mismo día.");
}


// COMPROBAR QUE LA CITA ESTÉ DENTRO DEL HORARIO LABORAL
$duracionSegundos = $duracionCita * 60;

$sqlHorario = "SELECT id
    FROM tb_nutriologo_horario
    WHERE id_tb_nutriologo = ?
      AND activo = 1
      AND $dia = 1
      AND hora_inicial <= ?
      AND hora_final >= ?
      AND MOD(TIME_TO_SEC(TIMEDIFF(?, hora_inicial)), ?) = 0";

$stmtHorario = $db->prepare($sqlHorario);
$stmtHorario->bind_param(
    "isssi",
    $idNutriologo,
    $horaInicio,
    $horaFin,
    $horaInicio,
    $duracionSegundos
);
$stmtHorario->execute();

$horarioEncontrado = $stmtHorario->get_result()->fetch_assoc();

if (!$horarioEncontrado) {
    $db->rollback();
    exit("La hora seleccionada no está dentro de un horario disponible.");
}

// COMPROBAR SI HAY UN BLOQUEO PARA ESA FECHA Y HORA
$sqlBloqueo = "SELECT id
    FROM tb_nutriologo_horario_evento
    WHERE id_tb_nutriologo = ?
      AND fecha = ?
      AND (
          todo_el_dia = 1
          OR (hora_inicia < ? AND hora_final > ?)
      )";

$stmtBloqueo = $db->prepare($sqlBloqueo);
$stmtBloqueo->bind_param(
    "isss",
    $idNutriologo,
    $fecha,
    $horaFin,
    $horaInicio
);
$stmtBloqueo->execute();

$bloqueoEncontrado = $stmtBloqueo->get_result()->fetch_assoc();

if ($bloqueoEncontrado) {
    $db->rollback();
    exit("El nutriólogo tiene bloqueado ese horario.");
}

// PREPARAR LAS FECHAS Y HORAS PARA LA CONSULTA
$inicioTexto = $inicioCita->format("Y-m-d H:i:s");
$finTexto = $finCita->format("Y-m-d H:i:s");

// COMPROBAR SI YA EXISTE UNA CITA EN ESE INTERVALO
$sqlCitaOcupada = "SELECT id
    FROM tb_cita
    WHERE id_tb_nutriologo = ?
      AND activo = 1
      AND cancelacion IS NULL
      AND inicio < ?
      AND fin > ?";

$stmtCitaOcupada = $db->prepare($sqlCitaOcupada);
$stmtCitaOcupada->bind_param(
    "iss",
    $idNutriologo,
    $finTexto,
    $inicioTexto
);
$stmtCitaOcupada->execute();

$citaOcupada = $stmtCitaOcupada->get_result()->fetch_assoc();

if ($citaOcupada) {
    $db->rollback();
    exit("Ese horario ya está ocupado por otra cita.");
}

// EVITAR QUE EL PACIENTE O EL CONSULTORIO TENGAN DOS CITAS A LA VEZ
$sqlConflicto = "SELECT id FROM tb_cita WHERE activo = 1 AND cancelacion IS NULL
    AND inicio < ? AND fin > ? AND id_tb_paciente = ? LIMIT 1";
$stmtConflicto = $db->prepare($sqlConflicto);
$stmtConflicto->bind_param("ssi", $finTexto, $inicioTexto, $idPaciente);
$stmtConflicto->execute();
if ($stmtConflicto->get_result()->fetch_assoc()) {
    $db->rollback();
    exit("El paciente ya tiene otra cita en ese horario.");
}
if ($modalidad === "presencial") {
    $sqlConflicto = "SELECT id FROM tb_cita WHERE activo = 1 AND cancelacion IS NULL
        AND inicio < ? AND fin > ? AND id_cat_consultorio = ? LIMIT 1";
    $stmtConflicto = $db->prepare($sqlConflicto);
    $stmtConflicto->bind_param("ssi", $finTexto, $inicioTexto, $idConsultorio);
    $stmtConflicto->execute();
    if ($stmtConflicto->get_result()->fetch_assoc()) {
        $db->rollback();
        exit("El consultorio ya está ocupado en ese horario. Elige otro consultorio u otra hora.");
    }
}

// GUARDAR LA CITA EN LA BASE DE DATOS
$idUsuario = (int) $_SESSION["usuario_id"];

try {
    $sqlGuardar = "INSERT INTO tb_cita
    (id_tb_paciente, id_tb_nutriologo, id_tb_usuario_alta,
     inicio, fin, nota, id_cat_cita_modalidad, id_cat_consultorio)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmtGuardar = $db->prepare($sqlGuardar);
   $stmtGuardar->bind_param(
    "iiisssii",
    $idPaciente,
    $idNutriologo,
    $idUsuario,
    $inicioTexto,
    $finTexto,
    $observaciones,
    $idModalidad,
    $idConsultorio
);

    $stmtGuardar->execute();

    // CONFIRMAR LA TRANSACCIÓN
    $db->commit();

    echo "Cita guardada correctamente.";
} catch (mysqli_sql_exception $error) {

    // DESHACER LA TRANSACCIÓN SI ALGO FALLA
    $db->rollback();
    http_response_code(500);

    echo "No se pudo guardar la cita.";
}     
