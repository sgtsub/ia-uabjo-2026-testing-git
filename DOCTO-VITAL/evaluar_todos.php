
<?php
include("proteger.php");
include("conexion.php");

$python = "C:\\Users\\100214031\\AppData\\Local\\Microsoft\\WindowsApps\\python.exe";
$script = __DIR__ . "\\predecir_diabetes.py";
$tamanoLote = 20;

function escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

if (isset($_GET["iniciar"])) {
    $consulta = $conexion->query("
        SELECT COUNT(*) AS total
        FROM pacientes
        WHERE Resultado_IA IS NULL
        OR Resultado_IA NOT IN ('Si', 'No')
    ");

    $total = (int)$consulta->fetch_assoc()["total"];

    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Evaluación de pacientes</title>
        <style>
            body {
                font-family: Arial;
                background: #f2f6f8;
                padding: 30px;
                color: #333;
            }
            .contenedor {
                max-width: 650px;
                margin: 40px auto;
                background: white;
                padding: 30px;
                border-radius: 12px;
            }
            h1 { color: #1f6f8b; }
            .barra {
                background: #ddd;
                height: 24px;
                border-radius: 20px;
                overflow: hidden;
                margin: 20px 0;
            }
            .progreso {
                height: 100%;
                width: 0%;
                background: #1f6f8b;
                transition: width .3s;
            }
            button, a {
                display: inline-block;
                background: #1f6f8b;
                color: white;
                padding: 12px 18px;
                border: 0;
                border-radius: 6px;
                text-decoration: none;
                cursor: pointer;
            }
            .resultado {
                background: #f2f6f8;
                padding: 15px;
                border-radius: 8px;
                margin-top: 15px;
            }
        </style>
    </head>
    <body>
    <div class="contenedor">
        <h1>Evaluación de pacientes</h1>

        <p id="estado">Preparando evaluación...</p>

        <div class="barra">
            <div class="progreso" id="progreso"></div>
        </div>

        <p id="porcentaje">0%</p>

        <div class="resultado">
            <p id="evaluados">Clasificados: 0</p>
            <p id="positivos">Positivos: 0</p>
            <p id="negativos">Negativos: 0</p>
            <p id="pendientes">Información insuficiente: 0</p>
            <p id="errores">Errores: 0</p>
        </div>

        <p id="final"></p>
        <a href="pacientes.php">Ver pacientes</a>
    </div>

    <script>
    const total = <?php echo $total; ?>;
    let procesados = 0;

    const estado = document.getElementById("estado");

    async function procesar() {
        if (total === 0) {
            estado.textContent = "No hay pacientes pendientes de evaluación.";
            document.getElementById("final").textContent = "Todos los pacientes ya tienen una clasificación o requieren completar sus datos.";
            return;
        }

        estado.textContent = "Iniciando evaluación...";

        try {
            while (procesados < total) {
                const respuesta = await fetch("evaluar_todos.php?lote=1", {
                    method: "POST",
                    headers: {"Content-Type": "application/json"},
                    body: JSON.stringify({limite: 20})
                });

                const datos = await respuesta.json();

                if (!respuesta.ok || datos.error) {
                    throw new Error(datos.error || "Error al procesar el grupo.");
                }

                procesados += datos.procesados;

                document.getElementById("evaluados").textContent =
                    "Clasificados: " + datos.evaluados;

                document.getElementById("positivos").textContent =
                    "Positivos: " + datos.positivos;

                document.getElementById("negativos").textContent =
                    "Negativos: " + datos.negativos;

                document.getElementById("pendientes").textContent =
                    "Información insuficiente: " + datos.pendientes;

                document.getElementById("errores").textContent =
                    "Errores: " + datos.errores;

                const porcentaje = Math.min(100, Math.round(procesados / total * 100));

                document.getElementById("progreso").style.width = porcentaje + "%";
                document.getElementById("porcentaje").textContent =
                    procesados + " de " + total + " pacientes (" + porcentaje + "%)";

                estado.textContent = "Evaluando pacientes...";

                if (datos.procesados === 0) break;
            }

            estado.textContent = "Evaluación finalizada.";
            document.getElementById("final").textContent =
                "El proceso terminó. Revisa las estadísticas de los pacientes.";

        } catch (error) {
            estado.textContent = "La evaluación se detuvo: " + error.message;
        }
    }

    procesar();
    </script>
    </body>
    </html>
    <?php
    exit;
}

if (isset($_GET["lote"]) && $_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json; charset=UTF-8");

    $resultado = [
        "procesados" => 0,
        "evaluados" => 0,
        "positivos" => 0,
        "negativos" => 0,
        "pendientes" => 0,
        "errores" => 0
    ];

    $consulta = $conexion->query("
        SELECT ID, Edad, Sexo, Embarazos, Glucosa,
        Presion_Arterial, Grosor_Piel, Insulina, IMC,
        Antecedentes_Familiares, Actividad_Fisica
        FROM pacientes
        WHERE Resultado_IA IS NULL
        OR Resultado_IA NOT IN ('Si', 'No')
        ORDER BY ID ASC
        LIMIT 20
    ");

    if (!$consulta) {
        http_response_code(500);
        echo json_encode(["error" => $conexion->error]);
        exit;
    }

    $actualizar = $conexion->prepare(
        "UPDATE pacientes SET Resultado_IA = ? WHERE ID = ?"
    );

    if (!$actualizar) {
        http_response_code(500);
        echo json_encode(["error" => $conexion->error]);
        exit;
    }

    while ($paciente = $consulta->fetch_assoc()) {
        $resultado["procesados"]++;

        $id = (int)$paciente["ID"];

        $datos = [
            "Edad" => $paciente["Edad"],
            "Sexo" => $paciente["Sexo"],
            "Embarazos" => $paciente["Embarazos"],
            "Glucosa" => $paciente["Glucosa"],
            "Presion_Arterial" => $paciente["Presion_Arterial"],
            "Grosor_Piel" => $paciente["Grosor_Piel"],
            "Insulina" => $paciente["Insulina"],
            "IMC" => $paciente["IMC"],
            "Antecedentes_Familiares" => $paciente["Antecedentes_Familiares"],
            "Actividad_Fisica" => $paciente["Actividad_Fisica"]
        ];

        $comando = escapeshellarg($python) . " " . escapeshellarg($script);

        $proceso = proc_open(
            $comando,
            [
                0 => ["pipe", "r"],
                1 => ["pipe", "w"],
                2 => ["pipe", "w"]
            ],
            $tuberias,
            __DIR__
        );

        if (!is_resource($proceso)) {
            $resultado["errores"]++;
            continue;
        }

        fwrite($tuberias[0], json_encode($datos, JSON_UNESCAPED_UNICODE));
        fclose($tuberias[0]);

        $respuesta = stream_get_contents($tuberias[1]);
        $errorPython = stream_get_contents($tuberias[2]);

        fclose($tuberias[1]);
        fclose($tuberias[2]);

        $codigo = proc_close($proceso);

        $ia = json_decode(trim($respuesta), true);

        if ($codigo !== 0 || !is_array($ia)) {
            $resultado["errores"]++;
            continue;
        }

        $estado = $ia["estado"] ?? "";
        $clasificacion = $ia["clasificacion_modelo"] ?? null;

        if (
            $estado === "prediccion_experimental" &&
            in_array($clasificacion, ["Si", "No"], true)
        ) {
            $actualizar->bind_param("si", $clasificacion, $id);

            if ($actualizar->execute()) {
                $resultado["evaluados"]++;

                if ($clasificacion === "Si") {
                    $resultado["positivos"]++;
                } else {
                    $resultado["negativos"]++;
                }
            } else {
                $resultado["errores"]++;
            }

        } elseif ($estado === "informacion_insuficiente") {
            $resultado["pendientes"]++;
        } else {
            $resultado["errores"]++;
        }
    }

    $actualizar->close();
    $consulta->free();

    echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Evaluar pacientes - Docto-vital</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f2f6f8;
    margin: 0;
    padding: 30px;
    color: #333;
}
.contenedor {
    max-width: 700px;
    margin: 40px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
}
h1 { color: #1f6f8b; }
button, a {
    display: inline-block;
    background: #1f6f8b;
    color: white;
    padding: 13px 20px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    margin-top: 15px;
}
.nota {
    background: #fff4d6;
    padding: 12px;
    border-radius: 6px;
    margin-top: 20px;
}
</style>
</head>
<body>
<div class="contenedor">
    <h1>Evaluación de pacientes</h1>
    <p>El sistema evaluará los pacientes que todavía no tienen una clasificación experimental.</p>
    <p>El proceso se realizará en grupos de 20 pacientes y mostrará el avance.</p>

    <a href="evaluar_todos.php?iniciar=1">Iniciar evaluación de pacientes</a>

    <div class="nota">
        Los resultados son experimentales y no representan diagnósticos médicos.
        Los pacientes sin mediciones suficientes permanecerán sin clasificación.
    </div>
</div>
</body>
</html>
