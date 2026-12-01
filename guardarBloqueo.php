<?php

// COMPROBAR QUE EL NUTRIÓLOGO HAYA INICIADO SESIÓN
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION["usuario_id"], $_SESSION["rol"])) {
    header("Location: iniciarSesion.html");
    exit;
}

if ($_SESSION["rol"] !== "Nutriologo") {
    exit("No tienes permiso para realizar esta acción.");
}

// COMPROBAR QUE LOS DATOS LLEGUEN POR POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    exit("Abre la página de Mis horarios.");
}

// RECIBIR LOS DATOS DEL BLOQUEO
$fecha = $_POST["fecha_bloqueo"] ?? "";
$tipo = $_POST["tipo_bloqueo"] ?? "";
$inicio = $_POST["bloqueo_inicio"] ?? "";
$fin = $_POST["bloqueo_fin"] ?? "";

// USAR LA HORA DE MÉXICO PARA COMPARAR LAS FECHAS
date_default_timezone_set("America/Mexico_City");

// COMPROBAR QUE LA FECHA EXISTA Y TENGA EL FORMATO CORRECTO
$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);

if (!$fechaValida || $fechaValida->format("Y-m-d") !== $fecha) {
    exit("Selecciona una fecha válida.");
}

// IMPEDIR QUE SE BLOQUEEN FECHAS PASADAS
if ($fecha < date("Y-m-d")) {
    exit("No puedes bloquear una fecha pasada.");
}

// COMPROBAR QUE EL TIPO DE BLOQUEO SEA VÁLIDO
if ($tipo !== "dia_completo" && $tipo !== "horario") {
    exit("Selecciona un tipo de bloqueo válido.");
}

// VALIDAR LAS HORAS SI SE ELIGIÓ UN HORARIO ESPECÍFICO
if ($tipo === "horario") {
    if ($inicio === "" || $fin === "") {
        exit("Escribe la hora de inicio y la hora de fin.");
    }

    if ($fin <= $inicio) {
        exit("La hora de fin debe ser posterior a la hora de inicio.");
    }
}
// CONECTAR CON LA BASE DE DATOS
require "conexion.php";

// BUSCAR EL PERFIL DEL NUTRIÓLOGO QUE INICIÓ SESIÓN
$sql = "SELECT id FROM tb_nutriologo WHERE id_tb_usuario = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $_SESSION["usuario_id"]);
$stmt->execute();

$resultado = $stmt->get_result();
$nutriologo = $resultado->fetch_assoc();

if (!$nutriologo) {
    exit("No se encontró el perfil del nutriólogo.");
}

$idNutriologo = $nutriologo["id"];

// PREPARAR LOS DATOS SEGÚN EL TIPO DE BLOQUEO
if ($tipo === "dia_completo") {
    $todoElDia = 1;
    $horaInicio = null;
    $horaFin = null;
} else {
    $todoElDia = 0;
    $horaInicio = $inicio;
    $horaFin = $fin;
}

// PREPARAR EL INTERVALO QUE SE QUIERE BLOQUEAR
if ($todoElDia === 1) {
    $inicioBloqueo = $fecha . " 00:00:00";

    $diaSiguiente = new DateTime($fecha);
    $diaSiguiente->modify("+1 day");
    $finBloqueo = $diaSiguiente->format("Y-m-d") . " 00:00:00";
} else {
    $inicioBloqueo = $fecha . " " . $horaInicio . ":00";
    $finBloqueo = $fecha . " " . $horaFin . ":00";
}

// BUSCAR CITAS ACTIVAS QUE SE CRUCEN CON EL BLOQUEO
$sqlCitas = "SELECT c.inicio, c.fin, p.nombre_completo
    FROM tb_cita AS c
    INNER JOIN tb_paciente AS paciente ON c.id_tb_paciente = paciente.id
    INNER JOIN tb_usuario AS usuario ON paciente.id_tb_usuario = usuario.id
    INNER JOIN tb_persona AS p ON usuario.id_tb_persona = p.id
    WHERE c.id_tb_nutriologo = ?
      AND c.activo = 1
      AND c.cancelacion IS NULL
      AND c.inicio < ?
      AND c.fin > ?
    ORDER BY c.inicio";

$stmtCitas = $db->prepare($sqlCitas);
$stmtCitas->bind_param("iss", $idNutriologo, $finBloqueo, $inicioBloqueo);
$stmtCitas->execute();

$citasCoincidentes = $stmtCitas->get_result()->fetch_all(MYSQLI_ASSOC);


// MOSTRAR LAS CITAS QUE COINCIDEN CON EL BLOQUEO
if (count($citasCoincidentes) > 0 && empty($bloqueoConfirmado)) {
    echo "<h2>Tienes citas programadas en este horario</h2>";

    foreach ($citasCoincidentes as $cita) {
        echo "<p>";
        echo htmlspecialchars($cita["nombre_completo"]);
        echo " — ";
        echo htmlspecialchars($cita["inicio"]);
        echo " a ";
        echo htmlspecialchars($cita["fin"]);
        echo "</p>";
    }

    echo "<p>Las citas no se cancelarán automáticamente.</p>";
    //GUARDAR TEMPORALMENTE LOS DATOS PARA LA CONFIRMACIÓN
$token = bin2hex(random_bytes(32));

$_SESSION["bloqueo_pendiente"] = [
    "fecha" => $fecha,
    "tipo" => $tipo,
    "inicio" => $inicio,
    "fin" => $fin,
    "token" => $token
];

// MOSTRAR LAS OPCIONES PARA CONTINUAR O REGRESAR
echo '<p>Si continúas, deberás avisar a los pacientes y reprogramar sus citas.</p>';

echo '<form action="confirmarBloqueo.php" method="post">';
echo '<input type="hidden" name="token" value="' . htmlspecialchars($token) . '">';
echo '<button type="submit">Sí, bloquear de todos modos</button>';
echo '</form>';

echo '<p><a href="horariosNutriologo.php">No, regresar a Mis horarios</a></p>';
    exit;
}
// GUARDAR EL BLOQUEO DEL NUTRIÓLOGO
$sqlBloqueo = "INSERT INTO tb_nutriologo_horario_evento
    (id_tb_nutriologo, fecha, todo_el_dia, hora_inicia, hora_final,
     para_todos, cita_en_linea, cita_presencial)
    VALUES (?, ?, ?, ?, ?, 1, 1, 1)";

$stmtBloqueo = $db->prepare($sqlBloqueo);
$stmtBloqueo->bind_param(
    "isiss",
    $idNutriologo,
    $fecha,
    $todoElDia,
    $horaInicio,
    $horaFin
);

$stmtBloqueo->execute();

// ELIMINAR LA CONFIRMACIÓN TEMPORAL
unset($_SESSION["bloqueo_pendiente"]);

echo "Bloqueo guardado correctamente.";
echo '<p><a href="horariosNutriologo.php">Volver a Mis horarios</a></p>';