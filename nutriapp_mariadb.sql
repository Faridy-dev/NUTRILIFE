-- =============================================================================
-- NutriApp: esquema inicial para MariaDB
-- =============================================================================
-- Este script crea solamente la estructura de la base de datos. No crea
-- usuarios de MariaDB ni inserta contrasenas. La aplicacion debera guardar
-- hashes de contrasena (por ejemplo, bcrypt), nunca la contrasena real.
--
-- Para reiniciar la base durante desarrollo, descomenta la siguiente linea:
-- DROP DATABASE IF EXISTS nutriapp;

CREATE DATABASE IF NOT EXISTS nutriapp
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE nutriapp;

-- -----------------------------------------------------------------------------
-- Catalogos. Son listas reutilizables que evitan guardar textos distintos para
-- el mismo concepto (por ejemplo: "gramos", "g" y "Gramos").
-- -----------------------------------------------------------------------------

CREATE TABLE cat_rol (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del rol.',
  descripcion VARCHAR(50) NOT NULL COMMENT 'Nombre del rol. Ejemplos: Administrador, Nutriologo o Paciente.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el rol puede asignarse a nuevos usuarios.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se dio de alta el rol.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_rol_descripcion (descripcion)
) ENGINE=InnoDB COMMENT='Roles de acceso disponibles en la aplicacion.';

CREATE TABLE cat_sexo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del sexo.',
  descripcion VARCHAR(50) NOT NULL COMMENT 'Valor mostrado en el perfil de la persona.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el valor sigue disponible para nuevos registros.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro este valor.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_sexo_descripcion (descripcion)
) ENGINE=InnoDB COMMENT='Catalogo de sexo para datos personales y antropometricos.';

CREATE TABLE cat_unidad (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la unidad.',
  descripcion VARCHAR(50) NOT NULL COMMENT 'Nombre de la unidad. Ejemplos: gramos, mililitros, pieza.',
  abreviatura VARCHAR(12) NOT NULL COMMENT 'Forma corta que se muestra junto a una cantidad. Ejemplos: g, ml, pza.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si la unidad puede utilizarse en nuevos planes.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego la unidad.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_unidad_descripcion (descripcion),
  UNIQUE KEY uq_cat_unidad_abreviatura (abreviatura)
) ENGINE=InnoDB COMMENT='Unidades de medida para alimentos y listas de compra.';

CREATE TABLE cat_alimento_horario (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del horario de comida.',
  descripcion VARCHAR(50) NOT NULL COMMENT 'Tiempo de comida. Ejemplos: Desayuno, Colacion, Comida o Cena.',
  orden TINYINT UNSIGNED NOT NULL COMMENT 'Posicion en que se muestra este tiempo de comida en el menu diario.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el horario puede utilizarse en planes nuevos.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego el horario.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_horario_alimento_descripcion (descripcion),
  UNIQUE KEY uq_cat_horario_alimento_orden (orden)
) ENGINE=InnoDB COMMENT='Tiempos u horarios de comida de un plan alimenticio.';

CREATE TABLE cat_cita_modalidad (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la modalidad.',
  descripcion VARCHAR(50) NOT NULL COMMENT 'Forma de atender la cita. Ejemplos: Presencial o En linea.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si la modalidad sigue disponible.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego la modalidad.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_cita_modalidad_descripcion (descripcion)
) ENGINE=InnoDB COMMENT='Modalidades con las que se puede realizar una cita.';

CREATE TABLE cat_actividad_tipo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del tipo de actividad fisica.',
  descripcion VARCHAR(100) NOT NULL COMMENT 'Nombre de la actividad fisica. Ejemplos: Caminar, Correr o Bicicleta.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el tipo puede seleccionarse en nuevos registros.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego el tipo de actividad.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_actividad_tipo_descripcion (descripcion)
) ENGINE=InnoDB COMMENT='Catalogo de actividades fisicas que puede registrar un paciente.';

CREATE TABLE cat_direccion (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de una direccion.',
  calle VARCHAR(120) NOT NULL COMMENT 'Nombre de la calle de la direccion.',
  numero_ext VARCHAR(20) NOT NULL COMMENT 'Numero exterior o identificador principal del domicilio.',
  numero_int VARCHAR(20) NULL COMMENT 'Numero interior, departamento o local cuando aplique.',
  piso VARCHAR(20) NULL COMMENT 'Piso o nivel del inmueble cuando aplique.',
  colonia VARCHAR(120) NULL COMMENT 'Colonia o barrio de la direccion.',
  municipio VARCHAR(120) NULL COMMENT 'Municipio o alcaldia de la direccion.',
  localidad VARCHAR(120) NULL COMMENT 'Localidad o ciudad de la direccion.',
  estado VARCHAR(120) NULL COMMENT 'Estado, provincia o entidad federativa.',
  pais VARCHAR(120) NOT NULL DEFAULT 'Mexico' COMMENT 'Pais donde se encuentra la direccion.',
  codigo_postal VARCHAR(12) NULL COMMENT 'Codigo postal conservado como texto para no perder ceros iniciales.',
  latitud DECIMAL(10,7) NULL COMMENT 'Coordenada de latitud opcional para ubicar el consultorio.',
  longitud DECIMAL(10,7) NULL COMMENT 'Coordenada de longitud opcional para ubicar el consultorio.',
  referencia VARCHAR(500) NULL COMMENT 'Indicaciones adicionales para encontrar la direccion.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro la direccion.',
  PRIMARY KEY (id)
) ENGINE=InnoDB COMMENT='Direcciones de personas y consultorios.';

CREATE TABLE cat_consultorio (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del consultorio.',
  nombre_consultorio VARCHAR(120) NOT NULL COMMENT 'Nombre visible del consultorio o sucursal.',
  id_cat_direccion INT UNSIGNED NULL COMMENT 'Direccion fisica del consultorio; puede ser nula para consultas solo en linea.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el consultorio puede seleccionarse en nuevas citas.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro el consultorio.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_consultorio_nombre (nombre_consultorio),
  CONSTRAINT fk_consultorio_direccion
    FOREIGN KEY (id_cat_direccion) REFERENCES cat_direccion (id)
) ENGINE=InnoDB COMMENT='Consultorios o sucursales donde se realizan citas presenciales.';

-- -----------------------------------------------------------------------------
-- Personas y acceso.
-- -----------------------------------------------------------------------------

CREATE TABLE tb_persona (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la persona.',
  nombre VARCHAR(100) NOT NULL COMMENT 'Nombre o nombres de la persona.',
  primer_apellido VARCHAR(100) NOT NULL COMMENT 'Primer apellido de la persona.',
  segundo_apellido VARCHAR(100) NULL COMMENT 'Segundo apellido de la persona cuando exista.',
  nombre_completo VARCHAR(302) GENERATED ALWAYS AS (
    UPPER(CONCAT_WS(' ',
      NULLIF(TRIM(primer_apellido), ''),
      NULLIF(TRIM(segundo_apellido), ''),
      NULLIF(TRIM(nombre), '')
    ))
  ) STORED COMMENT 'Nombre completo calculado en mayusculas: primer apellido, segundo apellido y nombre; omite partes vacias.',
  fecha_nacimiento DATE NULL COMMENT 'Fecha de nacimiento; sirve para calcular edad sin guardar una edad que cambia.',
  id_cat_sexo INT UNSIGNED NULL COMMENT 'Sexo seleccionado para la persona.',
  id_cat_direccion INT UNSIGNED NULL COMMENT 'Direccion de contacto de la persona.',
  telefono VARCHAR(25) NULL COMMENT 'Numero telefonico de contacto.',
  correo VARCHAR(254) NULL COMMENT 'Correo electronico de contacto.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se creo el perfil personal.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_persona_correo (correo),
  CONSTRAINT fk_persona_sexo
    FOREIGN KEY (id_cat_sexo) REFERENCES cat_sexo (id),
  CONSTRAINT fk_persona_direccion
    FOREIGN KEY (id_cat_direccion) REFERENCES cat_direccion (id)
) ENGINE=InnoDB COMMENT='Datos personales compartidos por pacientes, nutriologos y administradores.';

CREATE TABLE tb_usuario (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la cuenta de acceso.',
  id_tb_persona INT UNSIGNED NOT NULL COMMENT 'Perfil personal que pertenece a esta cuenta.',
  usuario VARCHAR(50) NOT NULL COMMENT 'Nombre unico que la persona escribe al iniciar sesion.',
  contrasena_hash VARCHAR(255) NOT NULL COMMENT 'Hash seguro de la contrasena; nunca debe guardar la contrasena original.',
  id_cat_rol INT UNSIGNED NOT NULL COMMENT 'Rol que define si la cuenta es Administrador, Nutriologo o Paciente.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si la cuenta puede iniciar sesion.',
  ultima_actividad DATETIME NULL COMMENT 'Ultima fecha y hora conocida de uso de la cuenta.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se creo la cuenta.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuario_nombre (usuario),
  UNIQUE KEY uq_usuario_persona (id_tb_persona),
  CONSTRAINT fk_usuario_persona
    FOREIGN KEY (id_tb_persona) REFERENCES tb_persona (id),
  CONSTRAINT fk_usuario_rol
    FOREIGN KEY (id_cat_rol) REFERENCES cat_rol (id)
) ENGINE=InnoDB COMMENT='Cuentas que pueden iniciar sesion en la aplicacion.';

CREATE TABLE tb_nutriologo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del nutriologo.',
  id_tb_usuario INT UNSIGNED NOT NULL COMMENT 'Cuenta de usuario asociada al nutriologo.',
  cedula VARCHAR(50) NOT NULL COMMENT 'Cedula profesional de nutriologo.',
  acepta_citas BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el nutriologo acepta citas nuevas.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_nutriologo_usuario (id_tb_usuario),
  UNIQUE KEY uq_nutriologo_cedula (cedula),
  CONSTRAINT fk_nutriologo_usuario
    FOREIGN KEY (id_tb_usuario) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Nutriologo que puede dar consulta y generar planes alimenticios.';

CREATE TABLE tb_nutriologo_consultorio (
  id_tb_nutriologo INT UNSIGNED NOT NULL,
  id_cat_consultorio INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_tb_nutriologo, id_cat_consultorio),
  FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id),
  FOREIGN KEY (id_cat_consultorio) REFERENCES cat_consultorio (id)
) ENGINE=InnoDB COMMENT='Consultorios asignados a cada nutriologo.';

CREATE TABLE tb_paciente (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del paciente.',
  id_tb_usuario INT UNSIGNED NOT NULL COMMENT 'Cuenta de usuario asociada al paciente.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_paciente_usuario (id_tb_usuario),
  CONSTRAINT fk_paciente_usuario
    FOREIGN KEY (id_tb_usuario) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Paciente que recibe seguimiento, planes alimenticios y citas.';

CREATE TABLE tb_nutriologo_horario (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del horario de atencion del nutriologo.',
  id_tb_nutriologo INT UNSIGNED NOT NULL COMMENT 'Nutriologo propietario del horario.',
  hora_inicial TIME NOT NULL COMMENT 'Hora de inicio del horario laboral.',
  hora_final TIME NOT NULL COMMENT 'Hora final del horario laboral.',
  lunes BOOLEAN NOT NULL DEFAULT FALSE,
  martes BOOLEAN NOT NULL DEFAULT FALSE,
  miercoles BOOLEAN NOT NULL DEFAULT FALSE,
  jueves BOOLEAN NOT NULL DEFAULT FALSE,
  viernes BOOLEAN NOT NULL DEFAULT FALSE,
  sabado BOOLEAN NOT NULL DEFAULT FALSE,
  domingo BOOLEAN NOT NULL DEFAULT FALSE,
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el horario puede utilizarse para agendar citas.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego el horario.',
  PRIMARY KEY (id),
  KEY idx_horario_nutriologo (id_tb_nutriologo),
  CONSTRAINT chk_horario_rango CHECK (hora_final > hora_inicial),
  CONSTRAINT chk_horario_dia CHECK (lunes OR martes OR miercoles OR jueves OR viernes OR sabado OR domingo),
  CONSTRAINT fk_horario_nutriologo
    FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id)
) ENGINE=InnoDB COMMENT='Horarios de atencion configurados por cada nutriologo.';

CREATE TABLE tb_nutriologo_horario_evento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del evento de horario.',
  id_tb_nutriologo INT UNSIGNED NULL COMMENT 'Nutriologo al que pertenece el evento de horario.',
  para_todos BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Indica si el evento aplica a todos los pacientes.',
  todo_el_dia BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Indica si el evento ocupa todo el dia.',
  cita_en_linea BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Indica si el evento corresponde a citas en linea.',
  cita_presencial BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Indica si el evento corresponde a citas presenciales.',
  fecha DATE NOT NULL COMMENT 'Fecha a la que aplica el evento.',
  hora_inicia TIME NULL COMMENT 'Hora de inicio; puede ser nula cuando el evento es de todo el dia.',
  hora_final TIME NULL COMMENT 'Hora de finalizacion; puede ser nula cuando el evento es de todo el dia.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro el evento.',
  PRIMARY KEY (id),
  KEY idx_nutriologo_horario_evento_fecha (id_tb_nutriologo, fecha),
  CONSTRAINT chk_nutriologo_evento_horas CHECK (
    (todo_el_dia = TRUE AND hora_inicia IS NULL AND hora_final IS NULL) OR
    (todo_el_dia = FALSE AND hora_inicia IS NOT NULL AND hora_final IS NOT NULL AND hora_final > hora_inicia)
  ),
  CONSTRAINT fk_nutriologo_horario_evento_nutriologo
    FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id)
) ENGINE=InnoDB COMMENT='Eventos y excepciones del horario de atencion del nutriologo.';

-- -----------------------------------------------------------------------------
-- Citas, consultas, alimentos y planes alimenticios.
-- -----------------------------------------------------------------------------

CREATE TABLE tb_cita (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la cita.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente para quien se agenda la cita.',
  id_tb_nutriologo INT UNSIGNED NOT NULL COMMENT 'Nutriologo responsable de atender la cita.',
  id_tb_usuario_alta INT UNSIGNED NOT NULL COMMENT 'Usuario que creo el registro de la cita.',
  inicio DATETIME NOT NULL COMMENT 'Fecha y hora programadas para iniciar la cita.',
  fin DATETIME NOT NULL COMMENT 'Fecha y hora programadas para terminar la cita.',
  nota VARCHAR(1000) NULL COMMENT 'Motivo, preparacion o notas internas de la cita.',
  notificacion BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el paciente desea recibir un recordatorio.',
  acudio BOOLEAN NULL COMMENT 'Registra si el paciente asistio; queda nulo mientras la cita no haya ocurrido.',
  cancelacion DATETIME NULL COMMENT 'Fecha y hora en que se cancelo la cita, si aplica.',
  motivo_cancelacion VARCHAR(500) NULL COMMENT 'Explicacion breve de la cancelacion cuando exista.',
  id_cat_cita_modalidad INT UNSIGNED NOT NULL COMMENT 'Modalidad de la cita, por ejemplo presencial o en linea.',
  id_cat_consultorio INT UNSIGNED NULL COMMENT 'Consultorio usado en una cita presencial.',
  link_cita VARCHAR(500) NULL COMMENT 'Enlace de videollamada para una cita en linea.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Permite ocultar una cita sin eliminar su historial.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agendo la cita.',
  PRIMARY KEY (id),
  KEY idx_cita_paciente_inicio (id_tb_paciente, inicio),
  KEY idx_cita_nutriologo_inicio (id_tb_nutriologo, inicio),
  CONSTRAINT chk_cita_fechas CHECK (fin > inicio),
  CONSTRAINT fk_cita_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_cita_nutriologo
    FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id),
  CONSTRAINT fk_cita_usuario_alta
    FOREIGN KEY (id_tb_usuario_alta) REFERENCES tb_usuario (id),
  CONSTRAINT fk_cita_modalidad
    FOREIGN KEY (id_cat_cita_modalidad) REFERENCES cat_cita_modalidad (id),
  CONSTRAINT fk_cita_consultorio
    FOREIGN KEY (id_cat_consultorio) REFERENCES cat_consultorio (id)
) ENGINE=InnoDB COMMENT='Citas entre un paciente y un nutriologo.';

CREATE TABLE tb_alimento (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del alimento.',
  descripcion VARCHAR(150) NOT NULL COMMENT 'Nombre con el que se muestra el alimento en el catalogo.',
  porcion_referencia DECIMAL(10,2) NOT NULL COMMENT 'Cantidad base usada para los datos nutrimentales, normalmente 100.',
  id_cat_unidad INT UNSIGNED NOT NULL COMMENT 'Unidad de la porcion de referencia.',
  calorias DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Kilocalorias contenidas en la porcion de referencia.',
  proteina_g DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Gramos de proteina contenidos en la porcion de referencia.',
  carbohidratos_g DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Gramos de carbohidratos contenidos en la porcion de referencia.',
  grasas_g DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Gramos de grasa contenidos en la porcion de referencia.',
  fibra_g DECIMAL(10,2) NULL COMMENT 'Gramos de fibra contenidos en la porcion de referencia.',
  id_tb_usuario_alta INT UNSIGNED NOT NULL COMMENT 'Nutriologo o administrador que agrego el alimento al catalogo.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el alimento puede agregarse a planes nuevos.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego el alimento.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_alimento_descripcion (descripcion),
  CONSTRAINT chk_alimento_porcion CHECK (porcion_referencia > 0),
  CONSTRAINT chk_alimento_nutrientes CHECK (calorias >= 0 AND proteina_g >= 0 AND carbohidratos_g >= 0 AND grasas_g >= 0),
  CONSTRAINT fk_alimento_unidad
    FOREIGN KEY (id_cat_unidad) REFERENCES cat_unidad (id),
  CONSTRAINT fk_alimento_usuario_alta
    FOREIGN KEY (id_tb_usuario_alta) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Catalogo de alimentos que los nutriologos pueden usar en planes.';

CREATE TABLE tb_alimento_enfermedad (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la enfermedad.',
  nombre VARCHAR(150) NOT NULL COMMENT 'Nombre de la enfermedad asociada con restricciones alimentarias.',
  descripcion VARCHAR(1000) NULL COMMENT 'Descripcion o informacion adicional de la enfermedad.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si la enfermedad puede asociarse a nuevas restricciones.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro la enfermedad.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_alimento_enfermedad_nombre (nombre)
) ENGINE=InnoDB COMMENT='Catalogo de enfermedades que pueden requerir restricciones alimentarias.';

CREATE TABLE tb_alimento_restringido_enfermedad (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la restriccion alimentaria por enfermedad.',
  id_tb_alimento_enfermedad INT UNSIGNED NOT NULL COMMENT 'Enfermedad para la que se establece la restriccion.',
  id_tb_alimento INT UNSIGNED NOT NULL COMMENT 'Alimento que se restringe para esta enfermedad.',
  motivo VARCHAR(500) NULL COMMENT 'Motivo o indicacion relacionada con la restriccion.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro la restriccion.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_restriccion_enfermedad_alimento (id_tb_alimento_enfermedad, id_tb_alimento),
  CONSTRAINT fk_restriccion_enfermedad_enfermedad
    FOREIGN KEY (id_tb_alimento_enfermedad) REFERENCES tb_alimento_enfermedad (id),
  CONSTRAINT fk_restriccion_enfermedad_alimento
    FOREIGN KEY (id_tb_alimento) REFERENCES tb_alimento (id)
) ENGINE=InnoDB COMMENT='Alimentos que deben restringirse en pacientes con una enfermedad.';

CREATE TABLE tb_alimento_restringido_paciente (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la restriccion.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente que no debe consumir el alimento.',
  id_tb_alimento INT UNSIGNED NOT NULL COMMENT 'Alimento que se debe evitar para ese paciente.',
  motivo VARCHAR(500) NULL COMMENT 'Motivo de la restriccion, como alergia, intolerancia o preferencia.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si la restriccion sigue vigente.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro la restriccion.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_restriccion_paciente_alimento (id_tb_paciente, id_tb_alimento),
  CONSTRAINT fk_restriccion_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_restriccion_alimento
    FOREIGN KEY (id_tb_alimento) REFERENCES tb_alimento (id)
) ENGINE=InnoDB COMMENT='Alimentos que un paciente no debe recibir en su plan.';

CREATE TABLE tb_plan_alimenticio (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del plan alimenticio.',
  descripcion VARCHAR(250) NOT NULL COMMENT 'Nombre o resumen del plan, por ejemplo "Plan inicial octubre".',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente al que pertenece el plan.',
  id_tb_nutriologo INT UNSIGNED NOT NULL COMMENT 'Nutriologo que diseno el plan.',
  id_tb_usuario_alta INT UNSIGNED NOT NULL COMMENT 'Usuario que creo el registro del plan.',
  inicio DATE NOT NULL COMMENT 'Primer dia a partir del cual el plan esta vigente.',
  fin DATE NULL COMMENT 'Ultimo dia de vigencia; queda nulo si todavia no se define.',
  objetivo_calorias DECIMAL(10,2) NULL COMMENT 'Meta diaria de kilocalorias definida para el plan.',
  observaciones VARCHAR(2000) NULL COMMENT 'Indicaciones generales que acompanian al plan.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si este plan sigue vigente para el paciente.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se creo el plan.',
  PRIMARY KEY (id),
  KEY idx_plan_paciente_vigencia (id_tb_paciente, inicio, fin),
  CONSTRAINT chk_plan_fechas CHECK (fin IS NULL OR fin >= inicio),
  CONSTRAINT fk_plan_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_plan_nutriologo
    FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id),
  CONSTRAINT fk_plan_usuario_alta
    FOREIGN KEY (id_tb_usuario_alta) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Encabezado de un plan alimenticio asignado a un paciente.';

-- Una consulta documenta la atencion efectivamente realizada para una cita y paciente.
CREATE TABLE tb_consulta (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la consulta.',
  id_tb_cita INT UNSIGNED NOT NULL COMMENT 'Cita a partir de la cual se realizo la consulta.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente atendido durante la consulta.',
  fecha_consulta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y hora efectiva en que se realizo la consulta.',
  diagnostico VARCHAR(2000) NULL COMMENT 'Valoracion o diagnostico nutricional realizado durante la consulta.',
  recomendaciones VARCHAR(2000) NULL COMMENT 'Indicaciones y recomendaciones entregadas al paciente.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro la consulta.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_consulta_cita (id_tb_cita),
  KEY idx_consulta_paciente_fecha (id_tb_paciente, fecha_consulta),
  CONSTRAINT fk_consulta_cita
    FOREIGN KEY (id_tb_cita) REFERENCES tb_cita (id),
  CONSTRAINT fk_consulta_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id)
) ENGINE=InnoDB COMMENT='Registro clinico de una consulta realizada para una cita.';

CREATE TABLE tb_plan_alimenticio_detalle (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de una indicacion de comida.',
  id_tb_plan_alimenticio INT UNSIGNED NOT NULL COMMENT 'Plan al que pertenece esta indicacion.',
  id_tb_alimento INT UNSIGNED NOT NULL COMMENT 'Alimento que el paciente debe consumir.',
  id_cat_unidad INT UNSIGNED NOT NULL COMMENT 'Unidad en que se indica la cantidad del alimento.',
  id_cat_horario INT UNSIGNED NOT NULL COMMENT 'Tiempo de comida en el que se consume el alimento.',
  dia TINYINT UNSIGNED NOT NULL COMMENT 'Numero de dia dentro del plan. El valor 1 representa el primer dia del plan.',
  cantidad DECIMAL(10,2) NOT NULL COMMENT 'Cantidad recomendada del alimento en la unidad seleccionada.',
  permite_equivalencias BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si este alimento del plan puede sustituirse por equivalentes.',
  preparacion VARCHAR(1000) NULL COMMENT 'Preparacion o indicacion especifica para consumir el alimento.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se agrego el detalle al plan.',
  PRIMARY KEY (id),
  KEY idx_detalle_plan_dia_horario (id_tb_plan_alimenticio, dia, id_cat_horario),
  CONSTRAINT chk_detalle_dia CHECK (dia >= 1),
  CONSTRAINT chk_detalle_cantidad CHECK (cantidad > 0),
  CONSTRAINT fk_detalle_plan
    FOREIGN KEY (id_tb_plan_alimenticio) REFERENCES tb_plan_alimenticio (id),
  CONSTRAINT fk_detalle_alimento
    FOREIGN KEY (id_tb_alimento) REFERENCES tb_alimento (id),
  CONSTRAINT fk_detalle_unidad
    FOREIGN KEY (id_cat_unidad) REFERENCES cat_unidad (id),
  CONSTRAINT fk_detalle_horario
    FOREIGN KEY (id_cat_horario) REFERENCES cat_alimento_horario (id)
) ENGINE=InnoDB COMMENT='Alimentos, cantidades y horarios que componen cada plan alimenticio.';

CREATE TABLE tb_plan_alimenticio_detalle_equivalencia (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la equivalencia.',
  id_tb_plan_alimenticio_detalle INT UNSIGNED NOT NULL COMMENT 'Renglon del plan al que puede sustituir este alimento.',
  id_tb_alimento INT UNSIGNED NOT NULL COMMENT 'Alimento alternativo que el paciente puede elegir.',
  cantidad DECIMAL(10,2) NOT NULL COMMENT 'Cantidad del alimento alternativo que equivale a la porcion original.',
  id_cat_unidad INT UNSIGNED NOT NULL COMMENT 'Unidad usada para la cantidad del alimento alternativo.',
  nota VARCHAR(500) NULL COMMENT 'Aclaracion sobre cuando o como realizar la sustitucion.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro la equivalencia.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_equivalencia_detalle_alimento (id_tb_plan_alimenticio_detalle, id_tb_alimento),
  CONSTRAINT chk_equivalencia_cantidad CHECK (cantidad > 0),
  CONSTRAINT fk_equivalencia_detalle
    FOREIGN KEY (id_tb_plan_alimenticio_detalle) REFERENCES tb_plan_alimenticio_detalle (id),
  CONSTRAINT fk_equivalencia_alimento
    FOREIGN KEY (id_tb_alimento) REFERENCES tb_alimento (id),
  CONSTRAINT fk_equivalencia_unidad
    FOREIGN KEY (id_cat_unidad) REFERENCES cat_unidad (id)
) ENGINE=InnoDB COMMENT='Opciones de alimento equivalentes a un renglon del plan.';

-- No se crea tb_plan_alimenticio_plantilla por peticion del proyecto.

-- -----------------------------------------------------------------------------
-- Seguimiento del paciente.
-- -----------------------------------------------------------------------------

CREATE TABLE tb_medicion_antropometrica (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la medicion.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente al que pertenecen las mediciones.',
  id_tb_consulta INT UNSIGNED NULL COMMENT 'Consulta durante la cual se tomaron las mediciones; es nulo para registros fuera de consulta.',
  id_tb_usuario_registra INT UNSIGNED NOT NULL COMMENT 'Usuario que capturo las mediciones.',
  fecha_medicion DATETIME NOT NULL COMMENT 'Fecha y hora en que se tomaron las medidas.',
  peso_kg DECIMAL(6,2) NULL COMMENT 'Peso corporal en kilogramos.',
  estatura_cm DECIMAL(6,2) NULL COMMENT 'Estatura en centimetros.',
  cintura_cm DECIMAL(6,2) NULL COMMENT 'Circunferencia de cintura en centimetros.',
  cadera_cm DECIMAL(6,2) NULL COMMENT 'Circunferencia de cadera en centimetros.',
  porcentaje_grasa DECIMAL(5,2) NULL COMMENT 'Porcentaje de grasa corporal si se cuenta con la medicion.',
  notas VARCHAR(1000) NULL COMMENT 'Observaciones sobre las condiciones de la medicion.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se guardo el registro.',
  PRIMARY KEY (id),
  KEY idx_medicion_paciente_fecha (id_tb_paciente, fecha_medicion),
  UNIQUE KEY uq_medicion_consulta (id_tb_consulta),
  CONSTRAINT chk_medicion_valores CHECK (
    (peso_kg IS NULL OR peso_kg > 0) AND
    (estatura_cm IS NULL OR estatura_cm > 0) AND
    (porcentaje_grasa IS NULL OR porcentaje_grasa BETWEEN 0 AND 100)
  ),
  CONSTRAINT fk_medicion_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_medicion_consulta
    FOREIGN KEY (id_tb_consulta) REFERENCES tb_consulta (id),
  CONSTRAINT fk_medicion_registra
    FOREIGN KEY (id_tb_usuario_registra) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Historial de medidas antropometricas de cada paciente.';

-- Metas antropometricas definidas para dar seguimiento al avance de un paciente.
-- fecha_objetivo nula indica una meta sin fecha limite, para seguimiento a futuro.
CREATE TABLE tb_medicion_antropometrica_objetivo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del objetivo antropometrico.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente al que pertenece el objetivo.',
  id_tb_nutriologo INT UNSIGNED NOT NULL COMMENT 'Nutriologo responsable de definir y dar seguimiento al objetivo.',
  id_tb_medicion_antropometrica_referencia INT UNSIGNED NULL COMMENT 'Medicion tomada como linea base al establecer el objetivo.',
  descripcion VARCHAR(500) NULL COMMENT 'Descripcion legible del objetivo, por ejemplo Reducir peso corporal.',
  peso_kg_objetivo DECIMAL(6,2) NULL COMMENT 'Peso corporal objetivo en kilogramos.',
  cintura_cm_objetivo DECIMAL(6,2) NULL COMMENT 'Circunferencia de cintura objetivo en centimetros.',
  cadera_cm_objetivo DECIMAL(6,2) NULL COMMENT 'Circunferencia de cadera objetivo en centimetros.',
  porcentaje_grasa_objetivo DECIMAL(5,2) NULL COMMENT 'Porcentaje de grasa corporal objetivo.',
  fecha_objetivo DATE NULL COMMENT 'Fecha acordada para alcanzar el objetivo; es nula cuando no existe fecha limite.',
  cumplido BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Indica si el objetivo fue alcanzado.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si el objetivo sigue en seguimiento.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se registro el objetivo.',
  PRIMARY KEY (id),
  KEY idx_objetivo_antropometrico_paciente_activo (id_tb_paciente, activo, fecha_objetivo),
  KEY idx_objetivo_antropometrico_nutriologo (id_tb_nutriologo),
  CONSTRAINT chk_objetivo_antropometrico_valores CHECK (
    (peso_kg_objetivo IS NOT NULL AND peso_kg_objetivo > 0) OR
    (cintura_cm_objetivo IS NOT NULL AND cintura_cm_objetivo > 0) OR
    (cadera_cm_objetivo IS NOT NULL AND cadera_cm_objetivo > 0) OR
    (porcentaje_grasa_objetivo IS NOT NULL AND porcentaje_grasa_objetivo BETWEEN 0 AND 100)
  ),
  CONSTRAINT fk_objetivo_antropometrico_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_objetivo_antropometrico_nutriologo
    FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id),
  CONSTRAINT fk_objetivo_antropometrico_medicion_referencia
    FOREIGN KEY (id_tb_medicion_antropometrica_referencia) REFERENCES tb_medicion_antropometrica (id)
) ENGINE=InnoDB COMMENT='Objetivos de medidas corporales y composicion corporal por paciente.';

CREATE TABLE tb_desgaste_calorico (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del registro de actividad.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente que realizo la actividad.',
  fecha_actividad DATETIME NOT NULL COMMENT 'Fecha y hora en que se realizo la actividad fisica.',
  id_cat_actividad_tipo INT UNSIGNED NOT NULL COMMENT 'Tipo de actividad fisica realizado por el paciente.',
  duracion_minutos SMALLINT UNSIGNED NULL COMMENT 'Duracion de la actividad en minutos.',
  calorias_gastadas DECIMAL(10,2) NOT NULL COMMENT 'Estimacion de kilocalorias gastadas durante la actividad.',
  nota VARCHAR(1000) NULL COMMENT 'Detalles opcionales como intensidad, distancia o comentarios del paciente.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se guardo el registro.',
  PRIMARY KEY (id),
  KEY idx_desgaste_paciente_fecha (id_tb_paciente, fecha_actividad),
  CONSTRAINT chk_desgaste_duracion CHECK (duracion_minutos IS NULL OR duracion_minutos > 0),
  CONSTRAINT chk_desgaste_calorias CHECK (calorias_gastadas >= 0),
  CONSTRAINT fk_desgaste_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_desgaste_actividad_tipo
    FOREIGN KEY (id_cat_actividad_tipo) REFERENCES cat_actividad_tipo (id)
) ENGINE=InnoDB COMMENT='Actividades fisicas y calorias estimadas que gasto un paciente.';

-- La tabla se llama tb_bitacora para respetar el nombre escrito en la guia.
CREATE TABLE tb_bitacora (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del evento de bitacora.',
  id_tb_usuario INT UNSIGNED NULL COMMENT 'Usuario que ejecuto la accion; puede ser nulo para eventos automaticos.',
  accion VARCHAR(100) NOT NULL COMMENT 'Operacion realizada, por ejemplo CREAR, EDITAR, CANCELAR o INICIAR_SESION.',
  tabla_afectada VARCHAR(100) NULL COMMENT 'Nombre de la tabla o modulo donde ocurrio la accion.',
  id_registro_afectado INT UNSIGNED NULL COMMENT 'Identificador del registro afectado dentro de la tabla indicada.',
  descripcion VARCHAR(2000) NULL COMMENT 'Detalle legible del cambio o evento registrado.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y hora en que se guardo el evento.',
  PRIMARY KEY (id),
  KEY idx_bitacora_usuario_fecha (id_tb_usuario, alta),
  KEY idx_bitacora_tabla_registro (tabla_afectada, id_registro_afectado),
  CONSTRAINT fk_bitacora_usuario
    FOREIGN KEY (id_tb_usuario) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Historial de acciones importantes realizadas en la aplicacion.';

-- -----------------------------------------------------------------------------
-- Lista de compra y contenido informativo.
-- Cada renglon representa un alimento por comprar. De esta forma se puede
-- marcar individualmente como comprado sin necesitar una tabla detalle extra.
-- -----------------------------------------------------------------------------

CREATE TABLE tb_lista_compra (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno del renglon de compra.',
  id_tb_plan_alimenticio INT UNSIGNED NOT NULL COMMENT 'Plan del que se genero la necesidad de compra.',
  id_tb_paciente INT UNSIGNED NOT NULL COMMENT 'Paciente propietario de la lista de compra.',
  id_tb_alimento INT UNSIGNED NOT NULL COMMENT 'Alimento que debe comprarse.',
  id_cat_unidad INT UNSIGNED NOT NULL COMMENT 'Unidad con la que se muestra la cantidad a comprar.',
  cantidad DECIMAL(10,2) NOT NULL COMMENT 'Cantidad total necesaria para los dias seleccionados.',
  fecha_inicio DATE NOT NULL COMMENT 'Primer dia del plan considerado para calcular esta compra.',
  fecha_fin DATE NOT NULL COMMENT 'Ultimo dia del plan considerado para calcular esta compra.',
  comprado BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Indica si el paciente ya marco este alimento como comprado.',
  fecha_compra DATETIME NULL COMMENT 'Momento en que se marco como comprado.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se genero el renglon de compra.',
  PRIMARY KEY (id),
  KEY idx_lista_paciente_comprado (id_tb_paciente, comprado),
  KEY idx_lista_plan_periodo (id_tb_plan_alimenticio, fecha_inicio, fecha_fin),
  CONSTRAINT chk_lista_cantidad CHECK (cantidad > 0),
  CONSTRAINT chk_lista_fechas CHECK (fecha_fin >= fecha_inicio),
  CONSTRAINT fk_lista_plan
    FOREIGN KEY (id_tb_plan_alimenticio) REFERENCES tb_plan_alimenticio (id),
  CONSTRAINT fk_lista_paciente
    FOREIGN KEY (id_tb_paciente) REFERENCES tb_paciente (id),
  CONSTRAINT fk_lista_alimento
    FOREIGN KEY (id_tb_alimento) REFERENCES tb_alimento (id),
  CONSTRAINT fk_lista_unidad
    FOREIGN KEY (id_cat_unidad) REFERENCES cat_unidad (id)
) ENGINE=InnoDB COMMENT='Alimentos que un paciente necesita comprar para un periodo de su plan.';

CREATE TABLE tb_pregunta_frecuente (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identificador interno de la pregunta frecuente.',
  pregunta VARCHAR(500) NOT NULL COMMENT 'Pregunta que se mostrara al usuario.',
  respuesta TEXT NOT NULL COMMENT 'Respuesta que se mostrara al abrir la pregunta.',
  orden SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Orden en que aparece la pregunta en la seccion de ayuda.',
  id_tb_usuario_alta INT UNSIGNED NOT NULL COMMENT 'Usuario que publico o creo la pregunta frecuente.',
  activo BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Indica si la pregunta se muestra actualmente.',
  alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Momento en que se creo la pregunta frecuente.',
  PRIMARY KEY (id),
  UNIQUE KEY uq_pregunta_frecuente_pregunta (pregunta),
  KEY idx_pregunta_frecuente_orden (activo, orden),
  CONSTRAINT fk_pregunta_usuario_alta
    FOREIGN KEY (id_tb_usuario_alta) REFERENCES tb_usuario (id)
) ENGINE=InnoDB COMMENT='Preguntas y respuestas de ayuda visibles en la aplicacion.';

-- Datos iniciales minimos. Se insertan sin depender de un usuario para evitar
-- un ciclo al crear por primera vez la cuenta administradora.
INSERT INTO cat_rol (descripcion) VALUES
  ('Administrador'),
  ('Nutriologo'),
  ('Paciente');

INSERT INTO cat_sexo (descripcion) VALUES
  ('Femenino'),
  ('Masculino'),
  ('Prefiero no decirlo');

INSERT INTO cat_unidad (descripcion, abreviatura) VALUES
  ('Gramos', 'g'),
  ('Mililitros', 'ml'),
  ('Litros', 'l'),
  ('Pieza', 'pza');

INSERT INTO cat_alimento_horario (descripcion, orden) VALUES
  ('Desayuno', 1),
  ('Colacion matutina', 2),
  ('Comida', 3),
  ('Colacion vespertina', 4),
  ('Cena', 5);

INSERT INTO cat_cita_modalidad (descripcion) VALUES
  ('Presencial'),
  ('En linea');

INSERT INTO cat_actividad_tipo (descripcion) VALUES
  ('Caminar'),
  ('Correr'),
  ('Bicicleta'),
  ('Natacion'),
  ('Entrenamiento de fuerza'),
  ('Otra');
