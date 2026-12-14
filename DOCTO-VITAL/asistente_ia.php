
<?php
// ==================================================
// DOCTO-VITAL - ASISTENTE DE INTELIGENCIA ARTIFICIAL
// ==================================================

require_once __DIR__ . "/proteger.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistente de Docto-vital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, Helvetica, sans-serif;
            background: #f2f7fa;
            color: #263238;
        }

        .contenedor {
            max-width: 750px;
            margin: 20px auto;
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        }

        h1 {
            color: #1f6f8b;
            text-align: center;
        }

        .aviso {
            padding: 12px;
            background: #eef7fa;
            border-radius: 8px;
            line-height: 1.5;
        }

        #conversacion {
            height: 350px;
            overflow-y: auto;
            border: 1px solid #d6e2e8;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
        }

        .mensaje {
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.5;
        }

        .persona {
            background: #e3f2fd;
        }

        .asistente {
            background: #e8f5e9;
        }

        textarea {
            width: 100%;
            min-height: 85px;
            padding: 12px;
            border: 1px solid #b8cbd4;
            border-radius: 8px;
            font: inherit;
            resize: vertical;
        }

        button, .volver {
            display: inline-block;
            margin-top: 12px;
            padding: 12px 18px;
            border: none;
            border-radius: 6px;
            background: #1f6f8b;
            color: white;
            font-size: 15px;
            text-decoration: none;
            cursor: pointer;
        }

        button:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .estado {
            color: #555;
            font-size: 14px;
            line-height: 1.5;
        }
    </style>
</head>

<body>

<div class="contenedor">

    <h1>Asistente de Docto-vital</h1>

    <div class="aviso">
        Puedes preguntar sobre diabetes, prevención, alimentación
        y hábitos saludables.

        Este asistente proporciona información general.
        No sustituye una consulta médica ni puede diagnosticar enfermedades.
    </div>

    <div id="conversacion" aria-live="polite">
        <div class="mensaje asistente">
            Hola. Soy el asistente de Docto-vital.
            Puedo orientarte con información general sobre diabetes.
            ¿Qué te gustaría saber?
        </div>
    </div>

    <form id="formulario">
        <label for="mensaje">
            <strong>Escribe tu pregunta:</strong>
        </label>

        <textarea
            id="mensaje"
            maxlength="2000"
            placeholder="Ejemplo: ¿Qué hábitos ayudan a prevenir la diabetes?"
            required
        ></textarea>

        <button type="submit" id="enviar">
            Enviar pregunta
        </button>

        <p id="estado" class="estado" role="status"></p>
    </form>

    <a class="volver" href="bienvenida.php">Volver al menú</a>

</div>

<script>
const formulario = document.getElementById("formulario");
const campo = document.getElementById("mensaje");
const conversacion = document.getElementById("conversacion");
const estado = document.getElementById("estado");
const boton = document.getElementById("enviar");

function agregarMensaje(texto, clase) {
    const elemento = document.createElement("div");
    elemento.className = "mensaje " + clase;
    elemento.textContent = texto;

    conversacion.appendChild(elemento);
    conversacion.scrollTop = conversacion.scrollHeight;

    return elemento;
}

formulario.addEventListener("submit", async function(evento) {
    evento.preventDefault();

    const mensaje = campo.value.trim();

    if (mensaje === "") {
        estado.textContent = "Escribe una pregunta.";
        return;
    }

    agregarMensaje("Tú: " + mensaje, "persona");

    campo.value = "";
    boton.disabled = true;
    estado.textContent = "Ollama está preparando tu respuesta...";

    let elementoRespuesta = null;
    let buffer = "";

    try {
        const respuesta = await fetch("chat_ollama.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "text/event-stream"
            },
            body: JSON.stringify({
                mensaje: mensaje
            })
        });

        if (!respuesta.ok) {
            throw new Error("Error del servidor: " + respuesta.status);
        }

        if (!respuesta.body) {
            throw new Error(
                "El navegador no permite recibir la respuesta progresiva."
            );
        }

        const lector = respuesta.body.getReader();
        const decodificador = new TextDecoder();

        elementoRespuesta = agregarMensaje("Asistente: ", "asistente");

        estado.textContent = "Recibiendo respuesta...";

        while (true) {
            const resultado = await lector.read();

            if (resultado.done) {
                break;
            }

            buffer += decodificador.decode(resultado.value, {
                stream: true
            });

            const bloques = buffer.split("\n\n");
            buffer = bloques.pop();

            for (const bloque of bloques) {
                const linea = bloque
                    .split("\n")
                    .find(parte => parte.startsWith("data: "));

                if (!linea) {
                    continue;
                }

                const contenido = linea.substring(6);

                let datos;

                try {
                    datos = JSON.parse(contenido);
                } catch (errorJSON) {
                    continue;
                }

                if (datos.error) {
                    throw new Error(datos.error);
                }

                if (datos.texto) {
                    elementoRespuesta.textContent += datos.texto;
                    conversacion.scrollTop = conversacion.scrollHeight;
                }
            }
        }

        // Procesar cualquier fragmento pendiente del flujo.
        buffer += decodificador.decode();

        if (
            !elementoRespuesta.textContent.trim() ||
            elementoRespuesta.textContent === "Asistente: "
        ) {
            throw new Error("Ollama no devolvió una respuesta.");
        }

        estado.textContent = "Respuesta recibida correctamente.";

    } catch (error) {
        estado.textContent = "Problema: " + error.message;

        if (elementoRespuesta) {
            elementoRespuesta.textContent +=
                "\nNo se pudo completar la respuesta: " + error.message;
        } else {
            agregarMensaje(
                "No se pudo obtener una respuesta: " + error.message,
                "asistente"
            );
        }

    } finally {
        boton.disabled = false;
        campo.focus();
    }
});
</script>

<!-- ==================================================
     ASISTENTE FLOTANTE GLOBAL DE DOCTO-VITAL
     ================================================== -->

<?php
require_once __DIR__ . "/asistente_flotante.php";
?>

</body>
</html>
