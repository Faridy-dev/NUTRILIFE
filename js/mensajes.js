// VENTANA REUTILIZABLE PARA AVISOS Y CONFIRMACIONES
function mostrarMensaje(texto, opciones = {}) {
  return new Promise((resolve) => {
    const ventana = document.createElement("dialog");
    ventana.className = "ventana-mensaje";
    ventana.setAttribute("aria-labelledby", "titulo-ventana-mensaje");

    const icono = document.createElement("div");
    icono.className = "icono-mensaje";
    icono.textContent = opciones.confirmar ? "?" : (opciones.exito ? "✓" : "!");
    const titulo = document.createElement("h2");
    titulo.id = "titulo-ventana-mensaje";
    titulo.textContent = opciones.titulo || (opciones.confirmar ? "¿Deseas continuar?" : "Aviso");
    const contenido = document.createElement("p");
    contenido.className = "texto-ventana-mensaje";
    contenido.textContent = texto;
    const acciones = document.createElement("div");
    acciones.className = "acciones-ventana-mensaje";
    const aceptar = document.createElement("button");
    aceptar.type = "button";
    aceptar.textContent = opciones.confirmar ? "Sí, continuar" : "Aceptar";

    if (opciones.confirmar) {
      const cancelar = document.createElement("button");
      cancelar.type = "button";
      cancelar.className = "boton-cancelar-mensaje";
      cancelar.textContent = "Cancelar";
      cancelar.addEventListener("click", () => ventana.close("cancelar"));
      acciones.appendChild(cancelar);
    }
    aceptar.addEventListener("click", () => ventana.close("aceptar"));
    acciones.appendChild(aceptar);
    ventana.append(icono, titulo, contenido, acciones);
    document.body.appendChild(ventana);
    ventana.addEventListener("close", () => {
      const aceptado = ventana.returnValue === "aceptar";
      ventana.remove();
      resolve(aceptado);
    }, { once: true });
    ventana.showModal();
  });
}

// PEDIR CONFIRMACIÓN ANTES DE ENVIAR LOS FORMULARIOS INDICADOS
document.addEventListener("submit", async function (evento) {
  const formulario = evento.target;
  if (!(formulario instanceof HTMLFormElement) || !formulario.dataset.confirmacion) return;
  evento.preventDefault();
  if (formulario.dataset.confirmando === "1") return;
  formulario.dataset.confirmando = "1";
  try {
    if (await mostrarMensaje(formulario.dataset.confirmacion, { confirmar: true })) {
      HTMLFormElement.prototype.submit.call(formulario);
    }
  } finally {
    delete formulario.dataset.confirmando;
  }
});

// MOSTRAR EL ERROR DE ACCESO EN LA PÁGINA DE INICIO DE SESIÓN
document.addEventListener("DOMContentLoaded", function () {
  const url = new URL(window.location.href);
  // MARCAR LA OPCIÓN ACTUAL EN LAS BARRAS QUE ESTÁN ESCRITAS EN PHP
  let pagina = url.pathname.split("/").pop() || "index.php";
  if (pagina === "editarHorario.php") pagina = "horariosNutriologo.php";
  if (pagina === "editarNutriologo.php" || pagina === "crearNutriologo.php") pagina = "administrarNutriologos.php";
  document.querySelectorAll(".navbar nav a").forEach(function (enlace) {
    if (enlace.getAttribute("href") === pagina) {
      enlace.classList.add("pagina-activa");
      enlace.setAttribute("aria-current", "page");
    }
  });
  if (url.pathname.endsWith("/iniciarSesion.html") && url.searchParams.get("error") === "credenciales") {
    url.searchParams.delete("error");
    history.replaceState(null, "", url.pathname + url.search + url.hash);
    mostrarMensaje("Correo o contraseña incorrectos.", { titulo: "No se pudo iniciar sesión" });
  } else if (url.pathname.endsWith("/iniciarSesion.html") && url.searchParams.get("registro") === "exitoso") {
    url.searchParams.delete("registro");
    history.replaceState(null, "", url.pathname + url.search + url.hash);
    mostrarMensaje("Tu cuenta se creó correctamente. Ya puedes iniciar sesión.", { titulo: "¡Registro completado!", exito: true });
  }
});
