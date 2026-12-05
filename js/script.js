const navbarPlaceholder = document.querySelector("#navbar-placeholder");

if (navbarPlaceholder) {
  fetch("components/navbar.html")
    .then((response) => {
      if (!response.ok) {
        throw new Error(`No se pudo cargar la barra de navegación: ${response.status}`);
      }
      return response.text();
    })
    .then((html) => {

      // INSERTAR EL HTML DE LA BARRA DE NAVEGACION EN LA PAGINA
      navbarPlaceholder.innerHTML = html;

      // MOSTRAR EL USUARIO ARRIBA DE LA BARRA
const nombreUsuario = navbarPlaceholder.dataset.usuario;

if (nombreUsuario && !document.querySelector(".nombre-usuario")) {
  const textoUsuario = document.createElement("p");
  textoUsuario.className = "nombre-usuario";
  textoUsuario.textContent = "👤 " + nombreUsuario;
  navbarPlaceholder.before(textoUsuario);
}

      // OCULTAR LOS ENLACES DE ACCESO SI YA INICIÓ SESIÓN
if (navbarPlaceholder.dataset.sesion === "1") {
  const iniciarSesion = navbarPlaceholder.querySelector(".btn-login");
  const crearCuenta = navbarPlaceholder.querySelector(".btn-registro");

  if (iniciarSesion) {
    iniciarSesion.style.display = "none";
  }

  if (crearCuenta) {
    crearCuenta.style.display = "none";
  }
}

// OCULTAR CERRAR SESIÓN EN LAS PÁGINAS PÚBLICAS SIN SESIÓN
if (navbarPlaceholder.dataset.sesion !== "1") {
  const cerrarSesion = navbarPlaceholder.querySelector(".btn-cerrar-sesion");
  if (cerrarSesion) cerrarSesion.hidden = true;
}

// AGREGAR LOS ACCESOS A CITAS PARA EL PACIENTE
if (navbarPlaceholder.dataset.paciente === "1") {
  const navegacion = navbarPlaceholder.querySelector("nav");

  if (navegacion) {
    const enlaceAgendar = document.createElement("a");
    enlaceAgendar.href = "agendarCita.php";
    enlaceAgendar.textContent = "Agendar cita";
    navegacion.appendChild(enlaceAgendar);

    const enlaceMisCitas = document.createElement("a");
    enlaceMisCitas.href = "misCitas.php";
    enlaceMisCitas.textContent = "Mis citas";
    navegacion.appendChild(enlaceMisCitas);
  }
}

      // MOSTRAR LAS OPCIONES DEL NUTRIÓLOGO
if (navbarPlaceholder.dataset.nutriologo === "1") {
  const navegacion = navbarPlaceholder.querySelector("nav");

  if (navegacion) {
    // DEJAR SOLO EL ENLACE DE INICIO
    navegacion.innerHTML = '<a href="index.php">Inicio</a>';

    // AGREGAR MIS HORARIOS
    const enlaceHorarios = document.createElement("a");
    enlaceHorarios.href = "horariosNutriologo.php";
    enlaceHorarios.textContent = "Mis horarios";
    navegacion.appendChild(enlaceHorarios);

    // AGREGAR MIS CITAS
    const enlaceCitas = document.createElement("a");
    enlaceCitas.href = "citasNutriologo.php";
    enlaceCitas.textContent = "Mis citas";
    navegacion.appendChild(enlaceCitas);

    // AGREGAR AGENDAR CITA
    const enlaceAgendar = document.createElement("a");
    enlaceAgendar.href = "agendarCita.php";
    enlaceAgendar.textContent = "Agendar cita";
    navegacion.appendChild(enlaceAgendar);
  }
}

      // AGREGAR EL ACCESO A NUTRIÓLOGOS PARA EL ADMINISTRADOR
if (navbarPlaceholder.dataset.administrador === "1") {
  const navegacion = navbarPlaceholder.querySelector("nav");

  if (navegacion) {
    const enlaceNutriologos = document.createElement("a");
    enlaceNutriologos.href = "administrarNutriologos.php";
    enlaceNutriologos.textContent = "Nutriólogos";
    navegacion.appendChild(enlaceNutriologos);

    const enlaceConsultorios = document.createElement("a");
    enlaceConsultorios.href = "consultorios.php";
    enlaceConsultorios.textContent = "Consultorios";
    navegacion.appendChild(enlaceConsultorios);
  }
}

// RESALTAR LA PÁGINA ACTUAL DESPUÉS DE AGREGAR LOS ENLACES DEL ROL
const paginaActual = window.location.pathname.split("/").pop() || "index.php";
navbarPlaceholder.querySelectorAll("nav a").forEach(function (enlace) {
  if (enlace.getAttribute("href") === paginaActual) {
    enlace.classList.add("pagina-activa");
    enlace.setAttribute("aria-current", "page");
  }
});

    })
    .catch((error) => {
      console.error("Error al cargar la barra de navegación.", error);
    });
}


//CODIGO JS PARA CONTRASEÑA (PAGINA CREAR)
const campo = document.getElementById("contrasena");
const confirmar = document.getElementById("confirmarContrasena");
const boton = document.getElementById("btnOjo");
const dibujoOjo = document.getElementById("dibujoOjo");
const pupila = document.getElementById("pupila");
if(boton && campo){
boton.addEventListener("click", function() {
    const mostrar = campo.type === "password";

    // Cambiar ambos campos al mismo tiempo
    campo.type = mostrar ? "text" : "password";
    if (confirmar) {
    confirmar.type = mostrar ? "text" : "password";
    }
    if (mostrar) {
        // Ojo cerrado
        dibujoOjo.setAttribute(
            "d",
            "M3 3l18 18 M9.9 5.2A11.5 11.5 0 0 1 12 5c5 0 8.5 4.5 9.5 7-.4 1-1.2 2.2-2.4 3.3 M6.2 6.2C3.9 7.6 2.2 10 1.5 12c1 2.5 4.5 7 10.5 7 1.4 0 2.6-.3 3.7-.8"
        );
        pupila.style.display = "none";
        boton.setAttribute("aria-label", "Ocultar contraseñas");
    } else {
        // Ojo abierto
        dibujoOjo.setAttribute(
            "d",
            "M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"
        );
        pupila.style.display = "";
        boton.setAttribute("aria-label", "Mostrar contraseñas");
    }
  });
}
//PARA VALIDAR CONTRASEÑAS
const formularioRegistro = document.querySelector("#formularioRegistro");
if (formularioRegistro && campo && confirmar) {
  formularioRegistro.addEventListener("submit", async function(evento){
    if (campo.value !== confirmar.value){
      evento.preventDefault();
      await mostrarMensaje("Las contraseñas no coinciden.", { titulo: "Revisa tu contraseña" });
    }
  });
}

//PARA ABRIR Y CERRAR LAS PREGUNTAS FRECUENTES
  function toggleFaq(pregunta){
    pregunta.classList.toggle("activo");
  }

// GENERAR AUTOMÁTICAMENTE LOS DÍAS DEL MES Y PERMITIR SELECCIONAR UNO
const contenedorDias=document.querySelector(".diasCalendario");
// RECORDAR EL DÍA QUE SE SELECCIONÓ
let fechaSeleccionada = "";
const fechaCalendario=new Date();
function mostrarCalendario() {
  
  // VACIAR LOS DIAS ANTERIORES ANTES DE GENERAR EL MES
  contenedorDias.innerHTML="";

  const tituloMes = document.querySelector("#tituloMes");
tituloMes.textContent = fechaCalendario.toLocaleDateString("es-MX", {
    month: "long",
    year: "numeric"
});
  const año= fechaCalendario.getFullYear();
  const mes= fechaCalendario.getMonth();

  // DIA DE LA SEMANA EN QUE EMPIEZA EL MES
  const primerDia= new Date(año, mes, 1).getDay()
  const ultimoDia=new Date (año, mes+1,0).getDate();

  // PARA DEJAR ESPACIOS ANTES DEL PRIMER DIA
  for(let i=0; i< primerDia; i++){
const espacio=document.createElement("span");
contenedorDias.appendChild(espacio);
  }
  // CREAR UN BOTON POR CADA DIA DEL MES
   for (let numero = 1; numero <= ultimoDia; numero++) {
        const dia = document.createElement("button");
        dia.type = "button";
        dia.classList.add("dia");
        dia.textContent = numero;

        // DESHABILITAR LOS DÍAS QUE YA PASARON
const fechaDelDia = new Date(año, mes, numero);
const hoy = new Date();
hoy.setHours(0, 0, 0, 0);

if (fechaDelDia < hoy) {
    dia.disabled = true;
}
        dia.addEventListener("click", function () {
            const anterior = contenedorDias.querySelector(".dia.seleccionado");

            if (anterior) {
                anterior.classList.remove("seleccionado");
            }

            dia.classList.add("seleccionado");
            const fechaElegida = new Date(año, mes, numero);

const fechaTexto = fechaElegida.toLocaleDateString("es-MX", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric"
});

document.querySelector(".etiquetaHorario").textContent =
    "Horarios para el " + fechaTexto + ":";

    // PREPARAR LA FECHA EN FORMATO AÑO-MES-DÍA
const mesConsulta = String(mes + 1).padStart(2, "0");
const diaConsulta = String(numero).padStart(2, "0");
const fechaConsulta = año + "-" + mesConsulta + "-" + diaConsulta;

// CONSULTAR LAS HORAS DEL DÍA SELECCIONADO
fechaSeleccionada = fechaConsulta;
cargarHorarios(fechaConsulta);
        });

        contenedorDias.appendChild(dia);
    }
}
// CONECTAR LAS FLECHAS PARA CAMBIAR DE MES Y ACTUALIZAR EL CALENDARIO
if (contenedorDias) {
    mostrarCalendario();
    const mesAnterior = document.querySelector("#mesAnterior");
    const mesSiguiente = document.querySelector("#mesSiguiente");

    mesAnterior.addEventListener("click", function () {
        limpiarSeleccionFecha();
        fechaCalendario.setDate(1);
        fechaCalendario.setMonth(fechaCalendario.getMonth() - 1);
        mostrarCalendario();
    });

    mesSiguiente.addEventListener("click", function () {
        limpiarSeleccionFecha();
        fechaCalendario.setDate(1);
        fechaCalendario.setMonth(fechaCalendario.getMonth() + 1);
        mostrarCalendario();
    });
}

// CONSULTAR LOS HORARIOS DISPONIBLES
const contenedorHorarios = document.querySelector(".horarios");
const selectorNutriologo = document.querySelector("#nutriologo");
let numeroConsulta = 0;

// LIMPIAR EL DÍA Y LAS HORAS AL CAMBIAR DE MES
function limpiarSeleccionFecha() {
  numeroConsulta++;

    fechaSeleccionada = "";
    contenedorHorarios.textContent = "Selecciona un día.";
    document.querySelector(".etiquetaHorario").textContent =
        "Selecciona un día para ver los horarios.";
}

async function cargarHorarios(fecha, conservarHora = false) {
    const consultaActual = ++numeroConsulta;
    const idNutriologo = selectorNutriologo.value;
    const horaAnterior = conservarHora ? contenedorHorarios.querySelector(".hora.seleccionado")?.textContent.trim() : null;

    // LIMPIAR LOS HORARIOS ANTERIORES
    contenedorHorarios.innerHTML = "";

    if (!idNutriologo) {
        contenedorHorarios.textContent = "Selecciona un nutriólogo.";
        return;
    }

    try {
        let direccionConsulta = "consultarDisponibilidad.php?nutriologo=" +
            encodeURIComponent(idNutriologo) +
            "&fecha=" + encodeURIComponent(fecha);
        const modalidadActual = document.querySelector(".modalidad.seleccionado");
        if (modalidadActual && modalidadActual.dataset.modalidad === "presencial" && selectorConsultorio && selectorConsultorio.value) {
            direccionConsulta += "&consultorio=" + encodeURIComponent(selectorConsultorio.value);
        }
        const respuesta = await fetch(direccionConsulta);

        if (!respuesta.ok) {
            throw new Error("No se pudieron consultar los horarios.");
        }

        const datos = await respuesta.json();

        // IGNORAR UNA RESPUESTA SI YA SE HIZO OTRA CONSULTA
       if (consultaActual !== numeroConsulta) {
        return;
        }

        if (datos.horas.length === 0) {
            contenedorHorarios.textContent = "No hay horarios disponibles.";
            return;
        }

        // CREAR UN BOTÓN PARA CADA HORA DISPONIBLE
        datos.horas.forEach(function (hora) {
            const botonHora = document.createElement("button");
            botonHora.type = "button";
            botonHora.classList.add("hora");
            botonHora.textContent = hora;
            // CONSERVAR LA HORA SOLO SI SIGUE DISPONIBLE CON EL CONSULTORIO ELEGIDO
            if (horaAnterior === hora) botonHora.classList.add("seleccionado");

            botonHora.addEventListener("click", function () {
                const anterior = contenedorHorarios.querySelector(".hora.seleccionado");

                if (anterior) {
                    anterior.classList.remove("seleccionado");
                }

                botonHora.classList.add("seleccionado");
            });

            contenedorHorarios.appendChild(botonHora);
        });
    } catch (error) {
      if (consultaActual !== numeroConsulta) {
    return;
}
        contenedorHorarios.textContent = "No se pudieron cargar los horarios.";
    }
}

// PARA ESCOGER LA MODALIDAD DE LA CITA

// ENCONTRAR EL SELECTOR DE CONSULTORIO
const contenedorConsultorio = document.querySelector("#contenedorConsultorio");
const selectorConsultorio = document.querySelector("#consultorio");
// MOSTRAR SOLO LOS CONSULTORIOS ASIGNADOS AL NUTRIÓLOGO ELEGIDO
function actualizarConsultorios() {
    if (!selectorConsultorio || !selectorNutriologo) return;
    selectorConsultorio.value = "";
    let disponibles = 0;
    Array.from(selectorConsultorio.options).slice(1).forEach(function (opcion) {
        const corresponde = !!selectorNutriologo.value && opcion.dataset.nutriologo === selectorNutriologo.value;
        opcion.hidden = !corresponde;
        opcion.disabled = !corresponde;
        if (corresponde) disponibles++;
    });
    const aviso = document.querySelector("#avisoConsultorios");
    if (aviso) {
        aviso.hidden = disponibles > 0;
        aviso.textContent = selectorNutriologo.value ? "Este nutriólogo no tiene consultorios disponibles asignados." : "Selecciona primero un nutriólogo.";
    }
    actualizarResumenConsultorio();
}
// MOSTRAR EL CONSULTORIO ELEGIDO EN EL RESUMEN
function actualizarResumenConsultorio() {
    const resumen = document.querySelector("#resumenConsultorio");
    const nombre = document.querySelector("#nombreConsultorio");
    const direccion = document.querySelector("#direccionConsultorio");

    if (!resumen || !nombre || !direccion || !selectorConsultorio) {
        return;
    }

    if (!selectorConsultorio.value) {
        resumen.hidden = true;
        return;
    }

    const opcion = selectorConsultorio.options[selectorConsultorio.selectedIndex];

    nombre.textContent = opcion.textContent.trim();
    direccion.textContent = opcion.dataset.direccion;
    resumen.hidden = false;
}

// ACTUALIZAR EL RESUMEN CUANDO SE ELIGE UN CONSULTORIO
if (selectorConsultorio) {
    selectorConsultorio.addEventListener("change", actualizarResumenConsultorio);
    selectorConsultorio.addEventListener("change", function () {
        if (fechaSeleccionada && selectorNutriologo && selectorNutriologo.value) cargarHorarios(fechaSeleccionada, true);
    });
}
const modalidades=document.querySelectorAll(".modalidad");
modalidades.forEach(function(modalidad){
  modalidad.addEventListener("click", function(){

    // PARA QUITAR LA SELECCION ANTERIOR
    modalidades.forEach(function(otraModalidad){
      otraModalidad.classList.remove("seleccionado");
    });

    // MARCAR MODALIDAD ELEGIDA
    modalidad.classList.add("seleccionado");

    // MOSTRAR CONSULTORIOS SOLO EN LA MODALIDAD PRESENCIAL
if (contenedorConsultorio && selectorConsultorio) {
    const esPresencial = modalidad.dataset.modalidad === "presencial";
    contenedorConsultorio.hidden = !esPresencial;

    if (!esPresencial) {
        selectorConsultorio.value = "";
    }
    actualizarResumenConsultorio();
    if (fechaSeleccionada && selectorNutriologo && selectorNutriologo.value) cargarHorarios(fechaSeleccionada, true);
}
  });
});

// ACTUALIZAR EL RESUMEN Y LAS HORAS SI CAMBIA EL NUTRIÓLOGO
if (selectorNutriologo) {
    actualizarConsultorios();
    selectorNutriologo.addEventListener("change", function () {
        actualizarConsultorios();
        const resumenNutriologo = document.querySelector("#resumenNutriologo");

        if (resumenNutriologo && selectorNutriologo.tagName === "SELECT") {
            if (selectorNutriologo.value) {
                resumenNutriologo.textContent =
                    selectorNutriologo.options[selectorNutriologo.selectedIndex].textContent.trim();
            } else {
                resumenNutriologo.textContent = "Selecciona un nutriólogo";
            }
        }

        if (fechaSeleccionada !== "") {
            cargarHorarios(fechaSeleccionada);
        }
    });
}

// CONFIRMAR Y GUARDAR LA CITA
const botonConfirmar = document.querySelector(".btnConfirmar");
let solicitudCitaEnCurso = false;

if (botonConfirmar) {
    botonConfirmar.addEventListener("click", async function () {
        if (solicitudCitaEnCurso) return;
        solicitudCitaEnCurso = true;
        try {
        const horaElegida = document.querySelector(".hora.seleccionado");
        const modalidadElegida = document.querySelector(".modalidad.seleccionado");

        // OBTENER EL CONSULTORIO SELECCIONADO
        const consultorioElegido = selectorConsultorio ? selectorConsultorio.value : "";

        const selectorPaciente = document.querySelector("#paciente");
        // COMPROBAR QUE SE HAYAN ELEGIDO LOS DATOS
        const faltantes = [];
        if (!selectorNutriologo.value) faltantes.push("un nutriólogo");
        if (!fechaSeleccionada) faltantes.push("un día");
        if (!horaElegida) faltantes.push("una hora disponible");
        if (!modalidadElegida) faltantes.push("una modalidad");
        if (faltantes.length) {
            await mostrarMensaje("Selecciona " + faltantes.join(", ") + ".");
            return;
        }

        // PEDIR UN CONSULTORIO SI LA CITA ES PRESENCIAL
if (modalidadElegida.dataset.modalidad === "presencial" && !consultorioElegido) {
    await mostrarMensaje("Selecciona un consultorio para la cita presencial.");
    return;
}

        // SI APARECE LA LISTA, EL NUTRIÓLOGO DEBE ELEGIR UN PACIENTE
if (selectorPaciente && !selectorPaciente.value) {
    await mostrarMensaje("Selecciona al paciente para agendar la cita.");
    return;
}

        // MOSTRAR LA POLÍTICA SOLO SI EL PACIENTE AGENDA
if (!selectorPaciente) {
    const aceptaPolitica = await mostrarMensaje(
        "Puedes cancelar sin cargo hasta 24 horas antes de tu cita.\n\n" +
        "Si cancelas con menos de 24 horas de anticipación, " +
        "deberás pagar la consulta. Si ya la pagaste, no será reembolsable.\n\n" +
        "¿Deseas continuar y agendar tu cita?", { confirmar: true, titulo: "Política de cancelación" }
    );

    if (!aceptaPolitica) {
        return;
    }
}

        const nutriologo = selectorNutriologo.value;
        const fecha = fechaSeleccionada;
        const hora = horaElegida.textContent.trim();
        const modalidad = modalidadElegida.dataset.modalidad;
        const nombreModalidad = modalidadElegida.querySelector("strong").textContent.trim();
        const observaciones = document.querySelector(".observaciones").value;

        const datosCita = new URLSearchParams({
            token: document.querySelector("#tokenCita").value,
            nutriologo: nutriologo,
            consultorio: consultorioElegido,
            paciente: selectorPaciente ? selectorPaciente.value : "",
            fecha: fecha,
            hora: hora,
            modalidad: modalidad,
            observaciones: observaciones
        });

        // EVITAR QUE SE ENVÍE DOS VECES MIENTRAS SE GUARDA
        botonConfirmar.disabled = true;

        try {
            const respuesta = await fetch("guardarCita.php", {
                method: "POST",
                body: datosCita
            });

            const mensaje = (await respuesta.text()).trim();

            // SOLO MOSTRAR ÉXITO SI PHP CONFIRMÓ EL GUARDADO
            if (!respuesta.ok || mensaje !== "Cita guardada correctamente.") {
                await mostrarMensaje("No se pudo guardar la cita. " + mensaje, { titulo: "No se pudo guardar" });
                return;
            }

            // MOSTRAR LOS DATOS GUARDADOS EN EL RESUMEN
            document.querySelector("#resumenFecha").textContent = fecha;
            document.querySelector("#resumenHora").textContent = hora;
            document.querySelector("#resumenModalidad").textContent = nombreModalidad;

            await mostrarMensaje("Cita guardada correctamente.", { titulo: "¡Cita agendada!", exito: true });

            // ACTUALIZAR LAS HORAS SI LA SELECCIÓN NO CAMBIÓ
            if (selectorNutriologo.value === nutriologo &&
                fechaSeleccionada === fecha) {
                cargarHorarios(fecha);
            }
        } catch (error) {
            await mostrarMensaje("No fue posible conectar con el servidor.", { titulo: "Error de conexión" });
        } finally {
            botonConfirmar.disabled = false;
        }
        } finally {
            solicitudCitaEnCurso = false;
        }
    });
}
