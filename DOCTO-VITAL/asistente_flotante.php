
<?php
// ==================================================
// DOCTO-VITAL - ASISTENTE FLOTANTE GLOBAL
// ==================================================

if (defined("DOCTO_VITAL_ASISTENTE_CARGADO")) {
    return;
}

define("DOCTO_VITAL_ASISTENTE_CARGADO", true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["usuario"])) {
    return;
}

$baseRuta = str_replace(
    "\\",
    "/",
    dirname($_SERVER["SCRIPT_NAME"])
);

$baseRuta = rtrim($baseRuta, "/");

if ($baseRuta === "/") {
    $baseRuta = "";
}

$rutaChat = $baseRuta . "/chat_ollama.php";
?>

<style>
#botonAsistente {
    position: fixed;
    bottom: 25px;
    right: 25px;
    width: 65px;
    height: 65px;
    border: none;
    border-radius: 50%;
    background: #087f8c;
    color: white;
    font-size: 29px;
    cursor: pointer;
    box-shadow: 0 5px 18px rgba(0,0,0,.25);
    z-index: 99998;
}

#botonAsistente:hover {
    background: #075e68;
}

#ventanaAsistente {
    display: none;
    position: fixed;
    right: 25px;
    bottom: 105px;
    width: 370px;
    max-width: calc(100vw - 30px);
    height: 500px;
    max-height: calc(100vh - 130px);
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0,0,0,.22);
    z-index: 99999;
    overflow: hidden;
    font-family: Arial, sans-serif;
}

#encabezadoAsistente {
    background: #087f8c;
    color: white;
    padding: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

#encabezadoAsistente strong {
    font-size: 16px;
}

#cerrarAsistente {
    background: transparent;
    color: white;
    border: none;
    font-size: 25px;
    cursor: pointer;
}

#mensajesAsistente {
    height: calc(100% - 145px);
    overflow-y: auto;
    padding: 12px;
    background: #f4f8fa;
    box-sizing: border-box;
}

.mensajeFlotante {
    padding: 11px;
    border-radius: 10px;
    margin-bottom: 10px;
    font-size: 14px;
    line-height: 1.5;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.mensajeUsuario {
    background: #dceff5;
    margin-left: 35px;
}

.mensajeIA {
    background: white;
    margin-right: 25px;
    border: 1px solid #e0e8ec;
}

#formularioAsistente {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    padding: 10px;
    background: white;
    border-top: 1px solid #ddd;
    display: flex;
    gap: 7px;
    box-sizing: border-box;
}

#entradaAsistente {
    flex: 1;
    min-width: 0;
    height: 42px;
    padding: 9px;
    border: 1px solid #bdcbd1;
    border-radius: 8px;
    outline: none;
}

#entradaAsistente:focus {
    border-color: #087f8c;
}

#enviarAsistente {
    width: 45px;
    border: none;
    border-radius: 8px;
    background: #087f8c;
    color: white;
    font-size: 20px;
    cursor: pointer;
}

#enviarAsistente:disabled {
    opacity: .5;
    cursor: wait;
}

#estadoAsistente {
    padding: 4px 12px;
    font-size: 11px;
    color: #667;
    background: white;
}

@media(max-width:480px) {
    #ventanaAsistente {
        right: 10px;
        bottom: 90px;
        width: calc(100vw - 20px);
    }

    #botonAsistente {
        right: 15px;
        bottom: 15px;
    }
}
</style>

<button id="botonAsistente"
        type="button"
        title="Abrir asistente Docto-vital"
        aria-label="Abrir asistente">
    ✚
</button>

<div id="ventanaAsistente" role="dialog"
     aria-label="Asistente médico">

    <div id="encabezadoAsistente">
        <strong>✚ Asistente Docto-vital</strong>
        <button id="cerrarAsistente" type="button">×</button>
    </div>

    <div id="mensajesAsistente" aria-live="polite"></div>

    <div id="estadoAsistente">
        Asistente disponible
    </div>

    <form id="formularioAsistente">

        <input type="text"
               id="entradaAsistente"
               maxlength="2000"
               placeholder="¿Qué necesitas hacer?"
               autocomplete="off"
               required>

        <button id="enviarAsistente"
                type="submit"
                aria-label="Enviar">
            ➤
        </button>

    </form>
</div>

<script>
(function () {

    const boton = document.getElementById("botonAsistente");
    const ventana = document.getElementById("ventanaAsistente");
    const cerrar = document.getElementById("cerrarAsistente");
    const formulario = document.getElementById("formularioAsistente");
    const entrada = document.getElementById("entradaAsistente");
    const mensajes = document.getElementById("mensajesAsistente");
    const estado = document.getElementById("estadoAsistente");
    const enviar = document.getElementById("enviarAsistente");

    const rutaChat = <?= json_encode($rutaChat) ?>;
    const baseRuta = <?= json_encode($baseRuta) ?>;

    const CLAVE_HISTORIAL = "doctovital_chat_historial";
    const CLAVE_ABIERTO = "doctovital_chat_abierto";

    // ==========================================
    // GUARDAR ESTADO
    // ==========================================

    function guardarEstado() {
        try {
            sessionStorage.setItem(
                CLAVE_ABIERTO,
                ventana.style.display === "block" ? "1" : "0"
            );
        } catch (e) {}
    }

    // ==========================================
    // GUARDAR CONVERSACION
    // ==========================================

    function guardarHistorial() {

        try {

            const historial = [];

            mensajes.querySelectorAll(".mensajeFlotante")
                .forEach(elemento => {

                    historial.push({
                        texto: elemento.textContent,
                        clase: elemento.classList.contains("mensajeUsuario")
                            ? "mensajeUsuario"
                            : "mensajeIA"
                    });

                });

            sessionStorage.setItem(
                CLAVE_HISTORIAL,
                JSON.stringify(historial.slice(-40))
            );

        } catch (e) {}
    }

    // ==========================================
    // AGREGAR MENSAJE
    // ==========================================

    function agregarMensaje(texto, clase) {

        const elemento = document.createElement("div");

        elemento.className = "mensajeFlotante " + clase;
        elemento.textContent = texto;

        mensajes.appendChild(elemento);

        mensajes.scrollTop = mensajes.scrollHeight;

        guardarHistorial();

        return elemento;
    }

    // ==========================================
    // RECUPERAR CONVERSACION
    // ==========================================

    function cargarHistorial() {

        try {

            const historial = JSON.parse(
                sessionStorage.getItem(CLAVE_HISTORIAL) || "[]"
            );

            if (Array.isArray(historial) && historial.length > 0) {

                historial.forEach(item => {

                    const elemento = document.createElement("div");

                    elemento.className =
                        "mensajeFlotante " +
                        (item.clase === "mensajeUsuario"
                            ? "mensajeUsuario"
                            : "mensajeIA");

                    elemento.textContent = item.texto || "";

                    mensajes.appendChild(elemento);

                });

            } else {

                agregarMensaje(
                    "¡Hola! Soy el asistente de Docto-vital.\n\n" +
                    "Puedo ayudarte a consultar expedientes, " +
                    "registrar consultas y navegar por el sistema.\n\n" +
                    "Ejemplo: Abre el expediente del paciente 1.",
                    "mensajeIA"
                );

            }

        } catch (e) {

            agregarMensaje(
                "¡Hola! Soy el asistente de Docto-vital.",
                "mensajeIA"
            );

        }

        mensajes.scrollTop = mensajes.scrollHeight;
    }

    cargarHistorial();

    // ==========================================
    // RESTAURAR VENTANA
    // ==========================================

    if (sessionStorage.getItem(CLAVE_ABIERTO) === "1") {

        ventana.style.display = "block";
        boton.style.display = "none";

    }

    boton.addEventListener("click", function () {

        ventana.style.display = "block";
        boton.style.display = "none";

        guardarEstado();

        entrada.focus();

    });

    cerrar.addEventListener("click", function () {

        ventana.style.display = "none";
        boton.style.display = "block";

        guardarEstado();

    });

    // ==========================================
    // NAVEGACION SEGURA
    // ==========================================

    function navegar(url) {

        try {

            const destino = new URL(url, window.location.origin);

            if (destino.origin !== window.location.origin) {
                throw new Error("No se permiten páginas externas.");
            }

            if (
                baseRuta &&
                !destino.pathname.startsWith(baseRuta + "/") &&
                destino.pathname !== baseRuta
            ) {
                throw new Error("La ruta no pertenece a Docto-vital.");
            }

            guardarHistorial();
            guardarEstado();

            window.location.assign(destino.href);

        } catch (error) {

            agregarMensaje(
                "No se pudo navegar: " + error.message,
                "mensajeIA"
            );

        }
    }

    // ==========================================
    // PROCESAR RESPUESTAS SSE
    // ==========================================

    function procesarBloque(bloque, respuestaIA, acciones) {

        const lineas = bloque.split(/\r?\n/);

        for (const linea of lineas) {

            if (!linea.startsWith("data:")) continue;

            const contenido = linea.substring(5).trim();

            if (!contenido) continue;

            let datos;

            try {
                datos = JSON.parse(contenido);
            } catch (error) {
                continue;
            }

            if (datos.error) {
                throw new Error(datos.error);
            }

            if (datos.texto && respuestaIA) {
                respuestaIA.textContent += datos.texto;
            }

            if (
                datos.accion === "navegar" &&
                typeof datos.url === "string" &&
                datos.url.trim() !== ""
            ) {
                acciones.url = datos.url;
            }

        }

        mensajes.scrollTop = mensajes.scrollHeight;
    }

    // ==========================================
    // ENVIAR MENSAJE
    // ==========================================

    formulario.addEventListener("submit", async function (evento) {

        evento.preventDefault();

        const pregunta = entrada.value.trim();

        if (!pregunta || enviar.disabled) return;

        agregarMensaje(
            "Tú: " + pregunta,
            "mensajeUsuario"
        );

        entrada.value = "";

        enviar.disabled = true;

        estado.textContent = "Procesando solicitud...";

        let respuestaIA = null;

        const acciones = { url: null };

        try {

            const respuesta = await fetch(rutaChat, {

                method: "POST",

                credentials: "same-origin",

                headers: {
                    "Content-Type": "application/json",
                    "Accept": "text/event-stream"
                },

                body: JSON.stringify({
                    mensaje: pregunta
                })

            });

            if (!respuesta.ok) {
                throw new Error("Error HTTP " + respuesta.status);
            }

            if (!respuesta.body) {
                throw new Error("No se recibió respuesta del servidor.");
            }

            respuestaIA = agregarMensaje(
                "Asistente: ",
                "mensajeIA"
            );

            const lector = respuesta.body.getReader();
            const decodificador = new TextDecoder();

            let buffer = "";

            while (true) {

                const resultado = await lector.read();

                if (resultado.done) break;

                buffer += decodificador.decode(
                    resultado.value,
                    { stream: true }
                );

                const bloques = buffer.split(/\r?\n\r?\n/);

                buffer = bloques.pop();

                for (const bloque of bloques) {

                    procesarBloque(
                        bloque,
                        respuestaIA,
                        acciones
                    );

                }

            }

            buffer += decodificador.decode();

            if (buffer.trim()) {

                procesarBloque(
                    buffer,
                    respuestaIA,
                    acciones
                );

            }

            if (
                !acciones.url &&
                (!respuestaIA.textContent.trim() ||
                respuestaIA.textContent === "Asistente: ")
            ) {
                throw new Error("El chatbot no devolvió una respuesta.");
            }

            guardarHistorial();

            if (acciones.url) {

                estado.textContent = "Abriendo página solicitada...";

                navegar(acciones.url);

            } else {

                estado.textContent = "Asistente disponible";

            }

        } catch (error) {

            console.error("Error del asistente:", error);

            estado.textContent = "Error en la consulta";

            if (respuestaIA) {

                respuestaIA.textContent +=
                    "\nError: " + error.message;

            } else {

                agregarMensaje(
                    "No se pudo conectar: " + error.message,
                    "mensajeIA"
                );

            }

            guardarHistorial();

        } finally {

            enviar.disabled = false;
            entrada.focus();

        }

    });

})();
</script>
