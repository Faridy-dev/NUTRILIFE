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

      // AGREGAR EL ACCESO A HORARIOS PARA EL NUTRIÓLOGO
      if (navbarPlaceholder.dataset.nutriologo === "1") {
        const navegacion = navbarPlaceholder.querySelector("nav");
        if (navegacion) {
          const enlaceHorarios = document.createElement("a");
          enlaceHorarios.href = "horariosNutriologo.php";
          enlaceHorarios.textContent = "Mis horarios";
          navegacion.appendChild(enlaceHorarios);
        }
      }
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
  formularioRegistro.addEventListener("submit", function(evento){
    evento.preventDefault();
    if (campo.value !== confirmar.value){
      alert("las contraseñas no coinciden");
    } else {
      alert("Las contraseñas coinciden. Esta es una demostración; no se creó una cuenta.");
    }
  });
}

//PARA ABRIR Y CERRAR LAS PREGUNTAS FRECUENTES
  function toggleFaq(pregunta){
    pregunta.classList.toggle("activo");
  }

// GENERAR AUTOMÁTICAMENTE LOS DÍAS DEL MES Y PERMITIR SELECCIONAR UNO
const contenedorDias=document.querySelector(".diasCalendario");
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
        fechaCalendario.setDate(1);
        fechaCalendario.setMonth(fechaCalendario.getMonth() - 1);
        mostrarCalendario();
    });

    mesSiguiente.addEventListener("click", function () {
        fechaCalendario.setDate(1);
        fechaCalendario.setMonth(fechaCalendario.getMonth() + 1);
        mostrarCalendario();
    });
}

// PARA CREAR LOS HORARIOS DE 10:00 A 20:00
const contenedorHorarios = document.querySelector(".horarios");
if (contenedorHorarios) {
  for (let hora = 10; hora <= 20; hora++) {
    const botonHora = document.createElement("button");
    botonHora.type = "button";
    botonHora.classList.add("hora");
    botonHora.textContent = hora + ":00";
    contenedorHorarios.appendChild(botonHora);
  }
}

//PARA SELECCIONAR LA HORA DE LA CITA
const horas=document.querySelectorAll(".hora:not(.deshabilitado)");
horas.forEach(function(hora){
  hora.addEventListener("click", function(){
    // PARA QUITAR LA SELECCION DE LA HORA ANTERIOR
    horas.forEach(function(otraHora){
      otraHora.classList.remove("seleccionado");
    });
    // MARCAR LA HORA ELEGIDA
    hora.classList.add("seleccionado");
  });
});

// PARA ESCOGER LA MODALIDAD DE LA CITA
const modalidades=document.querySelectorAll(".modalidad");
modalidades.forEach(function(modalidad){
  modalidad.addEventListener("click", function(){

    // PARA QUITAR LA SELECCION ANTERIOR
    modalidades.forEach(function(otraModalidad){
      otraModalidad.classList.remove("seleccionado");
    });

    // MARCAR MODALIDAD ELEGIDA
    modalidad.classList.add("seleccionado");
  });
});

// CONFRIMAR LA CITA Y MOSTRAR EL RESUMEN
const botonConfirmar=document.querySelector(".btnConfirmar");
if(botonConfirmar){
  botonConfirmar.addEventListener("click",function(){
    const diaElegido=document.querySelector(".dia.seleccionado");
    const horaElegida =document.querySelector(".hora.seleccionado");
    const modalidadElegida=document.querySelector(".modalidad.seleccionado");
 if(!diaElegido || !horaElegida || !modalidadElegida){
  alert("Selecciona un dia, una hora y una modalidad");
  return;
 }
 // CREAR LA FECHA ELEGIDA PARA MOSTRARLA COMPLETA EN EL RESUMEN DE LA CITA
 const fechaCita = new Date(
    fechaCalendario.getFullYear(),
    fechaCalendario.getMonth(),
    Number(diaElegido.textContent)
);

document.querySelector("#resumenFecha").textContent =
    fechaCita.toLocaleDateString("es-MX", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric"
    });

document.querySelector("#resumenHora").textContent =
    horaElegida.textContent.trim();

 document.querySelector("#resumenModalidad").textContent=
 modalidadElegida.querySelector("strong").textContent.trim();

// PARA GUARDAR CITA EN MIS CITAS
const fechaLimite=new Date(fechaCita);
fechaLimite.setDate(fechaLimite.getDate()-1);
const cita={
    fecha: document.querySelector("#resumenFecha").textContent,
  hora: horaElegida.textContent.trim(),
  modalidad: modalidadElegida.querySelector("strong").textContent.trim(),
  limite: fechaLimite.toLocaleDateString("es-MX")
};
localStorage.setItem("cita", JSON.stringify(cita));
 botonConfirmar.textContent="Cita Confirmada";
  });
}

// PARA MOSTRAR LA CITA AGENDAD EN LA INTERFAZ MIS CITAS
const citaFecha = document.querySelector("#citaFecha");

if (citaFecha) {
    const citaGuardada = localStorage.getItem("cita");

    if (citaGuardada) {
        const cita = JSON.parse(citaGuardada);

        document.querySelector("#estadoCita").textContent = "Tu próxima cita activa";
        citaFecha.textContent = cita.fecha;
        document.querySelector("#citaHora").textContent = cita.hora;
        document.querySelector("#citaModalidad").textContent = cita.modalidad;
        document.querySelector("#limiteCancelacion").textContent=
        cita.limite ? "Límite de cancelación: " + cita.limite + " a las " + cita.hora : "Límite no disponible";
    }
}
// PARA CANCELAR LA CITA Y MOSTRAR EL MENSAJE

const botonCancelar = document.querySelector(".btnCancelarCita");

if (botonCancelar) {
    botonCancelar.addEventListener("click", function () {
        // ELIMINAR LA CITA GUARDADA Y CAMBIAR SU ESTADO
        localStorage.removeItem("cita");
        document.querySelector("#estadoCita").textContent = "Cita cancelada";
        document.querySelector("#citaFecha").textContent = "Sin cita agendada";
        document.querySelector("#citaHora").textContent = "-";
        document.querySelector("#citaModalidad").textContent = "-";
        document.querySelector("#limiteCancelacion").textContent = "-";
        alert("Cita cancelada");
    });
}
