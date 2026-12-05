// AGREGAR BLOQUES DE ATENCIÓN ADICIONALES
const botonAgregarBloque = document.getElementById("agregarBloque");
if (botonAgregarBloque) {
    let cantidadBloques = 2;
    botonAgregarBloque.addEventListener("click", function () {
        if (cantidadBloques >= 12) return;
        cantidadBloques++;
        const fila = document.createElement("div");
        fila.className = "fila-bloque";
        const titulo = document.createElement("strong");
        titulo.textContent = "Bloque " + cantidadBloques;
        const desde = document.createElement("label");
        desde.textContent = "Desde";
        const inicio = document.createElement("input");
        inicio.type = "time";
        inicio.name = "inicios_extra[]";
        inicio.required = true;
        desde.appendChild(inicio);
        const hasta = document.createElement("label");
        hasta.textContent = "Hasta";
        const fin = document.createElement("input");
        fin.type = "time";
        fin.name = "fines_extra[]";
        fin.required = true;
        hasta.appendChild(fin);
        fila.append(titulo, desde, hasta);
        botonAgregarBloque.closest(".acciones-horario").before(fila);
        if (cantidadBloques >= 12) botonAgregarBloque.disabled = true;
    });
}
