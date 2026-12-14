
<?php
include("proteger.php");
include("conexion.php");

// Comprobar el ID del paciente
if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    exit("No se recibió un identificador de paciente válido.");
}

$id = (int) $_GET["id"];

// Buscar al paciente
$consulta = $conexion->prepare(
    "SELECT ID, Edad, Sexo, Embarazos, Glucosa,
    Presion_Arterial, Grosor_Piel, Insulina, IMC,
    Antecedentes_Familiares, Actividad_Fisica,
    Resultado_IA
    FROM pacientes WHERE ID = ?"
);

if (!$consulta) {
    exit("Error al preparar la consulta del paciente.");
}

$consulta->bind_param("i", $id);
$consulta->execute();

$resultado = $consulta->get_result();
$paciente = $resultado->fetch_assoc();
$consulta->close();

if (!$paciente) {
    $conexion->close();
    exit("No se encontró el paciente.");
}

// Variables de evaluación
$estado_ia = "error";
$clasificacion = null;
$mensaje_ia = "";
$datos_faltantes = [];
$error_ia = "";
$clasificacion_guardada = false;

// Rutas de Python y del modelo
$python = "C:\\Users\\100214031\\AppData\\Local\\Microsoft\\WindowsApps\\python.exe";
$script = __DIR__ . DIRECTORY_SEPARATOR . "predecir_diabetes.py";

// Comprobar que existe el script
if (!file_exists($script)) {

    $error_ia = "No se encontró el archivo predecir_diabetes.py en la carpeta del proyecto.";

} else {

    // Ejecutar Python con argumentos separados
    $descriptores = [
        0 => ["pipe", "r"],
        1 => ["pipe", "w"],
        2 => ["pipe", "w"]
    ];

    $proceso = proc_open(
        [$python, $script],
        $descriptores,
        $pipes,
        __DIR__
    );

    if (is_resource($proceso)) {

        // Enviar los datos del paciente a Python
        $entrada_python = json_encode(
            $paciente,
            JSON_UNESCAPED_UNICODE
        );

        fwrite($pipes[0], $entrada_python);
        fclose($pipes[0]);

        // Leer respuesta y errores
        $respuesta_python = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $error_python = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $codigo_salida = proc_close($proceso);

        // Interpretar respuesta JSON
        $datos_ia = json_decode(trim($respuesta_python), true);

        if (is_array($datos_ia) && $codigo_salida === 0) {

            $estado_ia = $datos_ia["estado"] ?? "error";
            $clasificacion = $datos_ia["clasificacion_modelo"] ?? null;
            $mensaje_ia = $datos_ia["mensaje"] ?? "";
            $datos_faltantes = $datos_ia["datos_faltantes"] ?? [];

            if (
                $estado_ia === "prediccion_experimental" &&
                in_array($clasificacion, ["Si", "No"], true)
            ) {

                $actualizar = $conexion->prepare(
                    "UPDATE pacientes SET Resultado_IA = ? WHERE ID = ?"
                );

                if ($actualizar) {
                    $actualizar->bind_param("si", $clasificacion, $id);

                    if ($actualizar->execute()) {
                        $clasificacion_guardada = true;
                    } else {
                        $error_ia = "Se obtuvo la clasificación, pero no se pudo guardar.";
                    }

                    $actualizar->close();
                } else {
                    $error_ia = "No se pudo preparar el guardado de la clasificación.";
                }

            } elseif ($estado_ia === "informacion_insuficiente") {

                $actualizar = $conexion->prepare(
                    "UPDATE pacientes SET Resultado_IA = NULL WHERE ID = ?"
                );

                if ($actualizar) {
                    $actualizar->bind_param("i", $id);
                    $actualizar->execute();
                    $actualizar->close();
                }

            } else {
                $error_ia = $mensaje_ia ?: "Python no pudo generar una clasificación.";
            }

        } else {

            $detalle = trim($error_python);

            $error_ia = "No se pudo interpretar la respuesta de Python.";

            if ($detalle !== "") {
                $error_ia .= " Detalle: " . $detalle;
            }

            if ($codigo_salida !== 0) {
                $error_ia .= " Código de salida: " . $codigo_salida;
            }

            if ($respuesta_python !== "") {
                $error_ia .= " Respuesta: " . $respuesta_python;
            }
        }

    } else {
        $error_ia = "No se pudo iniciar Python. Verifica que esté instalado y que la ruta sea correcta.";
    }
}

$conexion->close();

// Función para mostrar datos
function mostrarDato($dato) {
    if ($dato === null || $dato === "") {
        return "No registrado";
    }

    return htmlspecialchars((string)$dato, ENT_QUOTES, "UTF-8");
}

// Preparar contexto del paciente para el asistente
$contextoChat = [
    "ID" => $paciente["ID"],
    "Edad" => $paciente["Edad"],
    "Sexo" => $paciente["Sexo"],
    "Embarazos" => $paciente["Embarazos"],
    "Glucosa" => $paciente["Glucosa"],
    "Presion arterial" => $paciente["Presion_Arterial"],
    "Grosor de piel" => $paciente["Grosor_Piel"],
    "Insulina" => $paciente["Insulina"],
    "IMC" => $paciente["IMC"],
    "Antecedentes familiares" => $paciente["Antecedentes_Familiares"],
    "Actividad física" => $paciente["Actividad_Fisica"],
    "Estado del modelo" => $estado_ia,
    "Clasificación experimental" => $clasificacion,
    "Datos faltantes" => $datos_faltantes
];

$contextoJson = json_encode(
    $contextoChat,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_AMP |
    JSON_HEX_QUOT
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resultados del paciente - Docto-vital</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #eef4f7;
    margin: 0;
    padding: 25px;
    color: #333;
}

.contenedor {
    max-width: 950px;
    margin: auto;
}

.tarjeta {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

h1, h2 {
    color: #1f6f8b;
}

h1 {
    text-align: center;
}

.datos {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 15px;
}

.dato {
    background: #f2f7fa;
    padding: 12px;
    border-radius: 6px;
}

.dato strong {
    display: block;
    margin-bottom: 6px;
    color: #1f6f8b;
}

.resultado {
    padding: 18px;
    border-radius: 8px;
    background: #f2f7fa;
    line-height: 1.6;
}

.aviso {
    color: #8a5a00;
    background: #fff4d6;
    padding: 12px;
    border-radius: 6px;
    margin-top: 15px;
}

.guardado {
    color: #176b35;
    background: #e5f5e9;
    padding: 12px;
    border-radius: 6px;
    margin-top: 15px;
}

.error {
    color: #a00000;
    background: #ffe6e6;
    padding: 12px;
    border-radius: 6px;
    margin-top: 15px;
    overflow-wrap: anywhere;
}

.recomendacion {
    line-height: 1.7;
}

.chat {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
}

#conversacion {
    height: 300px;
    overflow-y: auto;
    background: #f7f9fa;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 12px;
}

.mensaje {
    padding: 10px;
    margin-bottom: 10px;
    border-radius: 7px;
    white-space: pre-wrap;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.usuario {
    background: #dceef5;
}

.asistente {
    background: #e8f1e9;
}

#pregunta {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    resize: vertical;
}

button, .boton {
    display: inline-block;
    background: #1f6f8b;
    color: white;
    border: none;
    padding: 12px 18px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    margin-top: 10px;
}

button:hover, .boton:hover {
    background: #15546b;
}

button:disabled {
    background: #999;
    cursor: not-allowed;
}

.navegacion {
    text-align: center;
    margin-bottom: 25px;
}

@media(max-width:600px) {
    body {
        padding: 12px;
    }

    .tarjeta {
        padding: 17px;
    }
}
</style>
</head>

<body>

<div class="contenedor">

<h1>Resultados del paciente</h1>

<div class="navegacion">
    <a class="boton" href="pacientes.php">Ver pacientes</a>
    <a class="boton" href="registro_paciente.php">Registrar otro paciente</a>
    <a class="boton" href="bienvenida.php">Inicio</a>
</div>

<div class="tarjeta">
<h2>Información del paciente</h2>

<div class="datos">
    <div class="dato"><strong>Identificador</strong><?php echo mostrarDato($paciente["ID"]); ?></div>
    <div class="dato"><strong>Edad</strong><?php echo mostrarDato($paciente["Edad"]); ?> años</div>
    <div class="dato"><strong>Sexo</strong><?php echo mostrarDato($paciente["Sexo"]); ?></div>
    <div class="dato"><strong>Embarazos</strong><?php echo mostrarDato($paciente["Embarazos"]); ?></div>
    <div class="dato"><strong>Glucosa</strong><?php echo mostrarDato($paciente["Glucosa"]); ?></div>
    <div class="dato"><strong>Presión arterial</strong><?php echo mostrarDato($paciente["Presion_Arterial"]); ?></div>
    <div class="dato"><strong>Grosor de piel</strong><?php echo mostrarDato($paciente["Grosor_Piel"]); ?></div>
    <div class="dato"><strong>Insulina</strong><?php echo mostrarDato($paciente["Insulina"]); ?></div>
    <div class="dato"><strong>Índice de masa corporal (IMC)</strong><?php echo mostrarDato($paciente["IMC"]); ?></div>
    <div class="dato"><strong>Antecedentes familiares</strong><?php echo mostrarDato($paciente["Antecedentes_Familiares"]); ?></div>
    <div class="dato"><strong>Actividad física</strong><?php echo mostrarDato($paciente["Actividad_Fisica"]); ?></div>
</div>
</div>

<div class="tarjeta">
<h2>Clasificación experimental de IA</h2>

<div class="resultado">

<?php if ($estado_ia === "prediccion_experimental"): ?>

    <?php if ($clasificacion === "Si"): ?>
        <h3>El modelo clasificó el registro como positivo.</h3>
        <p>El modelo experimental identificó características que corresponden a la categoría positiva de sus datos de entrenamiento.</p>
    <?php else: ?>
        <h3>El modelo clasificó el registro como negativo.</h3>
        <p>El modelo no identificó la categoría positiva en este registro. Esto no garantiza que la persona no tenga diabetes.</p>
    <?php endif; ?>

    <div class="aviso">
        Este resultado es experimental y no constituye un diagnóstico médico ni una probabilidad clínica. Se recomienda consultar a un profesional de salud.
    </div>

    <?php if ($clasificacion_guardada): ?>
        <div class="guardado">
            La clasificación experimental se guardó correctamente en el expediente del paciente.
        </div>
    <?php else: ?>
        <div class="error">
            <?php echo htmlspecialchars($error_ia ?: "No se pudo guardar la clasificación.", ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

<?php elseif ($estado_ia === "informacion_insuficiente"): ?>

    <h3>Registro guardado correctamente</h3>
    <p>Los datos del paciente se registraron correctamente en la base de datos de Docto-vital.</p>

    <h3>Evaluación experimental pendiente</h3>
    <p>Por el momento no se puede generar una clasificación porque faltan algunas mediciones necesarias.</p>

    <p><strong>Mediciones pendientes:</strong></p>

    <ul>
        <?php foreach ($datos_faltantes as $campo): ?>
            <li><?php echo htmlspecialchars((string)$campo, ENT_QUOTES, "UTF-8"); ?></li>
        <?php endforeach; ?>
    </ul>

    <div class="aviso">
        Cuando se cuente con las mediciones correspondientes, se podrá realizar nuevamente la evaluación experimental. No se deben inventar ni suponer valores.
    </div>

<?php else: ?>

    <h3>No fue posible obtener el resultado.</h3>
    <div class="error">
        <?php echo htmlspecialchars($error_ia ?: $mensaje_ia ?: "Error desconocido al ejecutar Python.", ENT_QUOTES, "UTF-8"); ?>
    </div>

<?php endif; ?>

</div>
</div>

<div class="tarjeta">
<h2>Información sobre los datos registrados</h2>

<div class="recomendacion">
    <h3>Glucosa</h3>
    <p>La glucosa es el azúcar que circula en la sangre. Su medición ayuda a conocer cómo está el nivel de azúcar en el organismo.</p>

    <h3>Índice de masa corporal (IMC)</h3>
    <p>El IMC relaciona el peso con la estatura. Es una medida orientativa y no determina por sí sola el estado de salud de una persona.</p>

    <h3>Presión arterial</h3>
    <p>Es la fuerza que ejerce la sangre sobre las paredes de las arterias.</p>

    <h3>Antecedentes familiares</h3>
    <p>Tener familiares con diabetes puede ser un factor de riesgo que conviene comentar con un profesional.</p>
</div>
</div>

<div class="tarjeta">
<h2>Recomendaciones generales</h2>

<div class="recomendacion">
    <h3>Alimentación</h3>
    <ul>
        <li>Consumir verduras y frutas enteras.</li>
        <li>Preferir agua natural en lugar de bebidas azucaradas.</li>
        <li>Incluir alimentos con fibra.</li>
        <li>Reducir el consumo frecuente de dulces y postres.</li>
        <li>Mantener horarios regulares de alimentación.</li>
    </ul>

    <h3>Actividad física</h3>

    <?php if ($paciente["Actividad_Fisica"] === "Baja"): ?>
        <ul>
            <li>Comenzar con caminatas cortas de 10 a 15 minutos, si es seguro hacerlo.</li>
            <li>Aumentar gradualmente la actividad.</li>
            <li>Evitar permanecer sentado durante periodos prolongados.</li>
        </ul>
    <?php elseif ($paciente["Actividad_Fisica"] === "Media"): ?>
        <ul>
            <li>Mantener caminatas o actividades físicas regulares.</li>
            <li>Considerar ejercicios de fuerza adecuados a la condición personal.</li>
            <li>Procurar mantener una rutina constante.</li>
        </ul>
    <?php else: ?>
        <ul>
            <li>Mantener una rutina de actividad física adecuada.</li>
            <li>Combinar actividades cardiovasculares y de fuerza cuando sea apropiado.</li>
            <li>Respetar los tiempos de descanso y recuperación.</li>
        </ul>
    <?php endif; ?>
</div>
</div>

<div class="tarjeta">
<h2>Asistente de inteligencia artificial Docto-vital</h2>

<p>Puedes realizar preguntas sobre los datos registrados y recibir explicaciones sencillas.</p>

<div class="chat">
    <div id="conversacion">
        <div class="mensaje asistente">
            Hola. Soy el asistente de Docto-vital. Puedo ayudarte a comprender los datos registrados de este paciente. ¿Qué te gustaría saber?
        </div>
    </div>

    <textarea id="pregunta" rows="3" maxlength="4000" placeholder="Escribe tu pregunta sobre los resultados..."></textarea>

    <button type="button" id="enviar">Enviar pregunta</button>
    <p id="estadoChat"></p>
</div>

<div class="aviso">
    El asistente es una herramienta educativa. No realiza diagnósticos ni sustituye la atención médica.
</div>
</div>

</div>

<script>
const contextoPaciente = <?php echo $contextoJson; ?>;

const conversacion = document.getElementById("conversacion");
const pregunta = document.getElementById("pregunta");
const botonEnviar = document.getElementById("enviar");
const estadoChat = document.getElementById("estadoChat");

function agregarMensaje(texto, clase) {
    const elemento = document.createElement("div");
    elemento.className = "mensaje " + clase;
    elemento.textContent = texto;
    conversacion.appendChild(elemento);
    conversacion.scrollTop = conversacion.scrollHeight;
    return elemento;
}

botonEnviar.addEventListener("click", async function() {

    const textoPregunta = pregunta.value.trim();

    if (textoPregunta === "") {
        estadoChat.textContent = "Escribe una pregunta.";
        return;
    }

    agregarMensaje(textoPregunta, "usuario");
    pregunta.value = "";
    botonEnviar.disabled = true;
    estadoChat.textContent = "El asistente está preparando su respuesta...";

    const respuestaElemento = agregarMensaje("", "asistente");

    const mensajeCompleto =
        "DATOS DEL PACIENTE:\n" +
        JSON.stringify(contextoPaciente, null, 2) +
        "\n\nPREGUNTA:\n" +
        textoPregunta;

    try {

        const respuesta = await fetch("chat_ollama.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "text/event-stream"
            },
            body: JSON.stringify({
                mensaje: mensajeCompleto
            })
        });

        if (!respuesta.ok) {
            throw new Error("Error al comunicarse con el asistente. Código: " + respuesta.status);
        }

        if (!respuesta.body) {
            throw new Error("El navegador no recibió una respuesta del asistente.");
        }

        const lector = respuesta.body.getReader();
        const decodificador = new TextDecoder("utf-8");
        let buffer = "";

        while (true) {

            const { value, done } = await lector.read();

            if (done) break;

            buffer += decodificador.decode(value, { stream: true });

            const lineas = buffer.split("\n");
            buffer = lineas.pop();

            for (const linea of lineas) {

                if (!linea.startsWith("data: ")) continue;

                const contenido = linea.substring(6).trim();

                if (contenido === "") continue;

                const datos = JSON.parse(contenido);

                if (datos.error) {
                    throw new Error(datos.error);
                }

                if (datos.texto) {
                    respuestaElemento.textContent += datos.texto;
                    conversacion.scrollTop = conversacion.scrollHeight;
                }
            }
        }

        if (respuestaElemento.textContent === "") {
            respuestaElemento.textContent = "El asistente no generó una respuesta. Intenta nuevamente.";
        }

        estadoChat.textContent = "Respuesta finalizada.";

    } catch (error) {

        respuestaElemento.textContent = "Error: " + error.message;
        estadoChat.textContent = "No se pudo completar la consulta.";

    } finally {

        botonEnviar.disabled = false;
        pregunta.focus();

    }
});

pregunta.addEventListener("keydown", function(event) {
    if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        botonEnviar.click();
    }
});
</script>

</body>
</html>
