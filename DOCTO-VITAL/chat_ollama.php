
<?php
// =====================================================
// DOCTO-VITAL
// ASISTENTE DE GESTION MEDICA CON MYSQL Y OLLAMA
// CRUD DE PACIENTES + PREGUNTAS NATURALES
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// SEGURIDAD Y SESION
// =====================================================

if (!isset($_SESSION["usuario"])) {
    http_response_code(401);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["error" => "Debes iniciar sesión."], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    header("Content-Type: text/plain; charset=UTF-8");
    exit("Asistente de Docto-vital conectado.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Método no permitido.");
}

$entrada = json_decode(file_get_contents("php://input"), true);
$mensaje = trim($entrada["mensaje"] ?? "");

if ($mensaje === "" || mb_strlen($mensaje, "UTF-8") > 2000) {
    http_response_code(400);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["error" => "Mensaje vacío o demasiado largo."], JSON_UNESCAPED_UNICODE);
    exit;
}

// =====================================================
// RESPUESTAS SSE
// =====================================================

header("Content-Type: text/event-stream; charset=UTF-8");
header("Cache-Control: no-cache");
header("Connection: keep-alive");
header("X-Accel-Buffering: no");

ignore_user_abort(true);
set_time_limit(180);

while (ob_get_level() > 0) {
    @ob_end_clean();
}

function enviarEvento($datos) {
    echo "data: " . json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    ) . "\n\n";

    if (function_exists("ob_flush")) {
        @ob_flush();
    }

    flush();
}

function terminar($texto, $error = false) {
    enviarEvento(
        $error
            ? ["error" => $texto]
            : ["texto" => $texto]
    );

    enviarEvento(["finalizado" => true]);
    exit;
}

function normalizarTexto($texto) {
    $texto = mb_strtolower(trim($texto), "UTF-8");

    return strtr($texto, [
        "á" => "a",
        "é" => "e",
        "í" => "i",
        "ó" => "o",
        "ú" => "u",
        "ü" => "u"
    ]);
}

$mensajeNormalizado = normalizarTexto($mensaje);

// =====================================================
// CONEXION MYSQL
// =====================================================

function conectarBD() {
    require_once __DIR__ . "/conexion.php";

    if (!isset($conexion) || $conexion->connect_error) {
        throw new Exception("No se pudo conectar con la base de datos.");
    }

    $conexion->set_charset("utf8mb4");

    return $conexion;
}

// =====================================================
// CONSULTAS PREPARADAS
// =====================================================

function ejecutarPreparado($consulta, $tipos, $valores) {

    if (strlen($tipos) !== count($valores)) {
        throw new Exception("La cantidad de parámetros SQL no coincide.");
    }

    if (count($valores) > 0) {
        $parametros = [$tipos];

        foreach ($valores as $i => $valor) {
            $parametros[] = &$valores[$i];
        }

        call_user_func_array(
            [$consulta, "bind_param"],
            $parametros
        );
    }

    return $consulta->execute();
}

// =====================================================
// CAMPOS PERMITIDOS PARA PACIENTES
// =====================================================

function camposPaciente() {
    return [
        "edad" => "Edad",
        "sexo" => "Sexo",
        "embarazos" => "Embarazos",
        "glucosa" => "Glucosa",
        "presion arterial" => "Presion_Arterial",
        "presion arterial mmhg" => "Presion_Arterial",
        "presion_arterial" => "Presion_Arterial",
        "grosor de piel" => "Grosor_Piel",
        "grosor_piel" => "Grosor_Piel",
        "insulina" => "Insulina",
        "imc" => "IMC",
        "antecedentes familiares" => "Antecedentes_Familiares",
        "antecedentes_familiares" => "Antecedentes_Familiares",
        "actividad fisica" => "Actividad_Fisica",
        "actividad_fisica" => "Actividad_Fisica",
        "diabetes" => "Diabetes"
    ];
}

// =====================================================
// INTERPRETAR CAMPOS DEL USUARIO
// =====================================================

function interpretarCampos($mensaje) {

    $etiquetas = camposPaciente();
    $resultado = [];
    $errores = [];

    $patronCampos =
        'edad|sexo|embarazos|glucosa|' .
        'presi[oó]n(?:\s+arterial)?|' .
        'grosor(?:\s+de\s+piel)?|' .
        'insulina|imc|' .
        'antecedentes\s+familiares|' .
        'actividad\s+f[ií]sica|diabetes';

    $mensaje = preg_replace(
        '/(?:\s+|[,;]\s*)(?=(?:' . $patronCampos . ')\s*[:=])/iu',
        "\n",
        trim($mensaje)
    );

    $lineas = preg_split('/[\r\n,;]+/u', $mensaje);

    foreach ($lineas as $linea) {

        if (!preg_match('/^\s*([^:=]+)\s*[:=]\s*(.*?)\s*$/u', $linea, $partes)) {
            continue;
        }

        $etiqueta = str_replace("_", " ", normalizarTexto($partes[1]));
        $valor = trim($partes[2]);

        if ($valor === "" || !isset($etiquetas[$etiqueta])) {
            continue;
        }

        $campo = $etiquetas[$etiqueta];
        $normalizado = normalizarTexto($valor);

        $numericos = [
            "Edad", "Embarazos", "Glucosa",
            "Presion_Arterial", "Grosor_Piel",
            "Insulina", "IMC"
        ];

        if (in_array($campo, $numericos, true)) {

            if (
                $campo === "Edad" &&
                preg_match('/^\s*(\d+)\s*años?\s*$/iu', $valor, $numeroEdad)
            ) {
                $valor = $numeroEdad[1];
            }

            if ($campo === "IMC") {
                $valor = str_replace(",", ".", $valor);
            }

            if (!is_numeric($valor) || (float)$valor < 0) {
                $errores[] = $campo . ": introduce un número válido.";
                continue;
            }

            $numero = (float)$valor;

            if ($campo === "Edad" && ($numero < 1 || $numero > 120)) {
                $errores[] = "La edad debe estar entre 1 y 120.";
                continue;
            }

            if ($campo === "IMC") {
                if ($numero > 1000) {
                    $errores[] = "El IMC supera el límite permitido.";
                    continue;
                }

                $resultado[$campo] = $numero;

            } else {

                if ($numero > 100000) {
                    $errores[] = $campo . ": valor demasiado alto.";
                    continue;
                }

                $resultado[$campo] = (int)$numero;
            }

        } elseif ($campo === "Sexo") {

            if (in_array($normalizado, ["masculino", "hombre", "m"], true)) {
                $resultado[$campo] = "Masculino";

            } elseif (in_array($normalizado, ["femenino", "mujer", "f"], true)) {
                $resultado[$campo] = "Femenino";

            } else {
                $errores[] = "Sexo debe ser Masculino o Femenino.";
            }

        } elseif (in_array($campo, ["Diabetes", "Antecedentes_Familiares"], true)) {

            if (in_array($normalizado, ["si", "sí"], true)) {
                $resultado[$campo] = "Si";

            } elseif ($normalizado === "no") {
                $resultado[$campo] = "No";

            } else {
                $errores[] = $campo . " debe ser Si o No.";
            }

        } elseif ($campo === "Actividad_Fisica") {

            if (in_array($normalizado, ["baja", "poca", "sedentaria", "sedentario"], true)) {
                $resultado[$campo] = "Baja";

            } elseif (in_array($normalizado, ["media", "moderada"], true)) {
                $resultado[$campo] = "Media";

            } elseif (in_array($normalizado, ["alta", "intensa"], true)) {
                $resultado[$campo] = "Alta";

            } else {
                $errores[] = "Actividad física debe ser Baja, Media o Alta.";
            }
        }
    }

    return [
        "datos" => $resultado,
        "errores" => $errores
    ];
}

// =====================================================
// OBTENER PACIENTE
// =====================================================

function obtenerPaciente($conexion, $id) {

    $sql = "SELECT
        ID, Edad, Sexo, Embarazos, Glucosa,
        Presion_Arterial, Grosor_Piel, Insulina,
        IMC, Antecedentes_Familiares,
        Actividad_Fisica, Diabetes, Resultado_IA
        FROM pacientes
        WHERE ID = ?";

    $consulta = $conexion->prepare($sql);

    if (!$consulta) {
        throw new Exception($conexion->error);
    }

    $consulta->bind_param("i", $id);
    $consulta->execute();

    $resultado = $consulta->get_result();
    $paciente = $resultado->fetch_assoc();

    $consulta->close();

    return $paciente;
}

// =====================================================
// MOSTRAR EXPEDIENTE O MODULO
// =====================================================

function consultarPaciente($conexion, $id, $modulo) {

    $paciente = obtenerPaciente($conexion, $id);

    if (!$paciente) {
        return "No existe un paciente con el ID " . $id . ".";
    }

    $respuesta = "EXPEDIENTE DEL PACIENTE ID " . $id . "\n\n";

    if ($modulo === "historial" || $modulo === "paciente") {

        $respuesta .= "DATOS GENERALES\n";

        foreach ($paciente as $campo => $valor) {
            $respuesta .= $campo . ": " .
                (($valor === null || $valor === "") ? "Sin dato" : $valor) . "\n";
        }
    }

    $tablas = [
        "consultas" => [
            "tabla" => "consultas_medicas",
            "orden" => "id_consulta",
            "titulo" => "CONSULTAS MEDICAS"
        ],
        "medicamentos" => [
            "tabla" => "medicamentos",
            "orden" => "id_medicamento",
            "titulo" => "MEDICAMENTOS Y TRATAMIENTOS"
        ],
        "estudios" => [
            "tabla" => "estudios_laboratorio",
            "orden" => "id_estudio",
            "titulo" => "ESTUDIOS DE LABORATORIO"
        ],
        "seguimiento" => [
            "tabla" => "seguimiento_clinico",
            "orden" => "id_seguimiento",
            "titulo" => "SEGUIMIENTO CLINICO"
        ]
    ];

    $modulos = ($modulo === "historial")
        ? array_keys($tablas)
        : [$modulo];

    foreach ($modulos as $nombreModulo) {

        if (!isset($tablas[$nombreModulo])) {
            continue;
        }

        $config = $tablas[$nombreModulo];

        $sql = "SELECT * FROM `" . $config["tabla"] . "`
                WHERE id_paciente = ?
                ORDER BY `" . $config["orden"] . "` DESC";

        $consulta = $conexion->prepare($sql);

        if (!$consulta) {
            throw new Exception($conexion->error);
        }

        $consulta->bind_param("i", $id);
        $consulta->execute();

        $resultado = $consulta->get_result();

        $respuesta .= "\n\n" . $config["titulo"] . "\n";

        if ($resultado->num_rows === 0) {
            $respuesta .= "No hay registros.\n";
        }

        while ($fila = $resultado->fetch_assoc()) {

            foreach ($fila as $campo => $valor) {
                $respuesta .= $campo . ": " .
                    (($valor === null || $valor === "") ? "Sin dato" : $valor) . "\n";
            }

            $respuesta .= "------------------------------\n";
        }

        $consulta->close();
    }

    return $respuesta;
}

// =====================================================
// OBTENER ULTIMA CONSULTA MEDICA
// =====================================================

function obtenerUltimaConsulta($conexion, $id) {

    $sql = "SELECT *
            FROM consultas_medicas
            WHERE id_paciente = ?
            ORDER BY fecha_consulta DESC, id_consulta DESC
            LIMIT 1";

    $consulta = $conexion->prepare($sql);

    if (!$consulta) {
        throw new Exception($conexion->error);
    }

    $consulta->bind_param("i", $id);
    $consulta->execute();

    $resultado = $consulta->get_result();
    $fila = $resultado->fetch_assoc();

    $consulta->close();

    return $fila;
}

// =====================================================
// RESPONDER PREGUNTAS NATURALES CON MYSQL
// =====================================================

function responderPreguntaNatural($conexion, $id, $mensaje) {

    $pregunta = normalizarTexto($mensaje);

    // ---------------------------------------------
    // PROXIMA CITA
    // ---------------------------------------------

    if (preg_match('/\b(proxima cita|cuando.*cita|fecha.*cita)\b/u', $pregunta)) {

        $sql = "SELECT proxima_cita, fecha_consulta
                FROM consultas_medicas
                WHERE id_paciente = ?
                AND proxima_cita IS NOT NULL
                AND proxima_cita <> ''
                ORDER BY
                    CASE WHEN proxima_cita >= CURDATE() THEN 0 ELSE 1 END,
                    CASE WHEN proxima_cita >= CURDATE() THEN proxima_cita END ASC,
                    fecha_consulta DESC
                LIMIT 1";

        $consulta = $conexion->prepare($sql);

        if (!$consulta) {
            throw new Exception($conexion->error);
        }

        $consulta->bind_param("i", $id);
        $consulta->execute();

        $fila = $consulta->get_result()->fetch_assoc();
        $consulta->close();

        if (!$fila) {
            return "El paciente ID " . $id .
                " no tiene una próxima cita registrada.";
        }

        return "PROXIMA CITA DEL PACIENTE ID " . $id . "\n\n" .
            "Fecha registrada: " . $fila["proxima_cita"] . "\n" .
            "Consulta relacionada: " . $fila["fecha_consulta"];
    }

    // ---------------------------------------------
    // MEDICAMENTOS
    // ---------------------------------------------

    if (preg_match('/\b(medicamento|medicamentos|farmaco|farmacos)\b/u', $pregunta)) {
        return consultarPaciente($conexion, $id, "medicamentos");
    }

    // ---------------------------------------------
    // ESTUDIOS DE LABORATORIO
    // ---------------------------------------------

    if (preg_match('/\b(estudio|estudios|laboratorio)\b/u', $pregunta)) {
        return consultarPaciente($conexion, $id, "estudios");
    }

    // ---------------------------------------------
    // SEGUIMIENTO Y EVOLUCION
    // ---------------------------------------------

    if (preg_match('/\b(seguimiento|evolucion|evolucion clinica)\b/u', $pregunta)) {
        return consultarPaciente($conexion, $id, "seguimiento");
    }

    // ---------------------------------------------
    // ULTIMA CONSULTA O DATOS DE LA CONSULTA
    // ---------------------------------------------

    $consulta = obtenerUltimaConsulta($conexion, $id);

    if (!$consulta) {
        return "El paciente ID " . $id .
            " no tiene consultas médicas registradas.";
    }

    if (
        preg_match('/\b(ultima consulta|ultimo registro medico|consulta mas reciente)\b/u', $pregunta)
    ) {

        $respuesta = "ULTIMA CONSULTA MEDICA\n";
        $respuesta .= "PACIENTE ID: " . $id . "\n\n";

        foreach ($consulta as $campo => $valor) {
            $respuesta .= $campo . ": " .
                (($valor === null || $valor === "") ? "Sin dato" : $valor) . "\n";
        }

        return $respuesta;
    }

    // ---------------------------------------------
    // PREGUNTAS SOBRE SINTOMAS
    // ---------------------------------------------

    if (preg_match('/\b(sintoma|sintomas)\b/u', $pregunta)) {
        return "SINTOMAS REGISTRADOS EN LA ULTIMA CONSULTA\n\n" .
            (($consulta["sintomas"] ?? "") !== ""
                ? $consulta["sintomas"]
                : "No hay síntomas registrados en la última consulta.");
    }

    // ---------------------------------------------
    // DIAGNOSTICO
    // ---------------------------------------------

    if (preg_match('/\b(diagnostico|diagnosticos)\b/u', $pregunta)) {
        return "DIAGNOSTICO REGISTRADO EN LA ULTIMA CONSULTA\n\n" .
            (($consulta["diagnostico"] ?? "") !== ""
                ? $consulta["diagnostico"]
                : "No hay diagnóstico registrado en la última consulta.");
    }

    // ---------------------------------------------
    // TRATAMIENTO
    // ---------------------------------------------

    if (preg_match('/\b(tratamiento|tratamientos)\b/u', $pregunta)) {
        return "TRATAMIENTO REGISTRADO EN LA ULTIMA CONSULTA\n\n" .
            (($consulta["tratamiento"] ?? "") !== ""
                ? $consulta["tratamiento"]
                : "No hay tratamiento registrado en la última consulta.");
    }

    // ---------------------------------------------
    // DATOS DE GLUCOSA EN CONSULTA
    // ---------------------------------------------

    if (preg_match('/\b(glucosa|azucar)\b/u', $pregunta)) {
        return "GLUCOSA REGISTRADA EN LA ULTIMA CONSULTA\n\n" .
            (($consulta["glucosa"] ?? "") !== ""
                ? $consulta["glucosa"]
                : "No hay dato de glucosa en la última consulta.");
    }

    // ---------------------------------------------
    // PESO Y TALLA
    // ---------------------------------------------

    if (preg_match('/\b(peso|talla|estatura)\b/u', $pregunta)) {

        return "DATOS FISICOS DE LA ULTIMA CONSULTA\n\n" .
            "Peso: " . ($consulta["peso"] ?: "Sin dato") . "\n" .
            "Talla: " . ($consulta["talla"] ?: "Sin dato");
    }

    // Si no se identifica una pregunta específica,
    // se muestra la última consulta completa.
    return consultarUltimaConsultaCompleta($consulta, $id);
}

// =====================================================
// FORMATEAR ULTIMA CONSULTA COMPLETA
// =====================================================

function consultarUltimaConsultaCompleta($consulta, $id) {

    $respuesta = "ULTIMA CONSULTA MEDICA\n";
    $respuesta .= "PACIENTE ID: " . $id . "\n\n";

    foreach ($consulta as $campo => $valor) {
        $respuesta .= $campo . ": " .
            (($valor === null || $valor === "") ? "Sin dato" : $valor) . "\n";
    }

    return $respuesta;
}

// =====================================================
// NAVEGACION INTELIGENTE A EXPEDIENTES Y MODULOS
// =====================================================

// Detectar el ID del paciente en distintas formas:
// "paciente 1", "paciente ID 1", "expediente 1".
$idNavegacion = null;

if (preg_match('/\\b(?:paciente|expediente)\\s*(?:id\\s*)?#?\\s*(\\d+)\\b/u', $mensajeNormalizado, $coincidenciaID)) {
    $idNavegacion = (int)$coincidenciaID[1];
}

// No convertir operaciones CRUD en simples cambios de página.
$esOperacionCRUD = (bool)preg_match(
    '/\\b(editar|modificar|actualizar|corregir|eliminar|borrar|dar de baja)\\b/u',
    $mensajeNormalizado
);

// Rutas existentes de los módulos de Atención médica.
$modulosDoctoVital = [
    "registro" => [
        "archivo" => "registro_paciente.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(registro|registrar paciente|nuevo paciente)\\b|^registro de pacientes?$|^registro de paciente$/u'
    ],
    "expedientes" => [
        "archivo" => "pacientes.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(expedientes? clinicos?|lista de pacientes)\\b|^expedientes? clinicos?$|^lista de pacientes$/u'
    ],
    "consultas" => [
        "archivo" => "consultas_medicas.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(consultas? medicas?)\\b|^consultas? medicas?$/u'
    ],
    "historial_consultas" => [
        "archivo" => "historial_consultas.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(historial de consultas?|consultas anteriores)\\b|^historial de consultas?$|^consultas anteriores$/u'
    ],
    "seguimiento" => [
        "archivo" => "seguimiento_clinico.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(seguimiento clinico)\\b|^seguimiento clinico$/u'
    ],
    "estudios" => [
        "archivo" => "estudios_laboratorio.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(estudios? de laboratorio)\\b|^estudios? de laboratorio$/u'
    ],
    "medicamentos" => [
        "archivo" => "medicamentos.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(medicamentos y tratamientos|medicamentos|tratamientos)\\b|^medicamentos y tratamientos$|^medicamentos$|^tratamientos$/u'
    ],
    "alertas" => [
        "archivo" => "alertas_medicamentos.php",
        "patron" => '/\\b(abrir|abre|ir a|ve a|entrar|entra|mostrar|muestrame)\\b.*\\b(alertas de medicamentos|alertas)\\b|^alertas de medicamentos$|^alertas$/u'
    ]
];

$archivoDestino = null;

if (!$esOperacionCRUD) {
    foreach ($modulosDoctoVital as $configuracion) {
        if (preg_match($configuracion["patron"], $mensajeNormalizado)) {
            $archivoDestino = $configuracion["archivo"];
            break;
        }
    }
}

// Si se solicita explícitamente un expediente, o solo se escribe
// "del paciente 1", abrir la ficha individual del paciente.
$solicitaExpediente = (bool)preg_match(
    '/\\b(expediente|historial del paciente|datos del paciente|informacion del paciente)\\b/u',
    $mensajeNormalizado
);

$mensajeSoloPaciente = (bool)preg_match(
    '/^\\s*(?:del\\s+)?paciente\\s*(?:id\\s*)?#?\\s*\\d+\\s*$/u',
    $mensajeNormalizado
);

if (!$esOperacionCRUD && $archivoDestino === null && ($solicitaExpediente || $mensajeSoloPaciente)) {
    $archivoDestino = "resultado_paciente.php";
}

// Recordar el último paciente indicado para preguntas posteriores.
if ($idNavegacion !== null && $idNavegacion > 0 && !$esOperacionCRUD) {
    $_SESSION["dv_ultimo_paciente"] = $idNavegacion;
}

// Construir y enviar la navegación.
if ($archivoDestino !== null) {

    $conexionNavegacion = null;

    try {
        if ($idNavegacion !== null && $idNavegacion > 0) {
            $conexionNavegacion = conectarBD();
            $pacienteNavegacion = obtenerPaciente($conexionNavegacion, $idNavegacion);
            $conexionNavegacion->close();
            $conexionNavegacion = null;

            if (!$pacienteNavegacion) {
                terminar("No existe un paciente con el ID " . $idNavegacion . ".");
            }
        }

        $baseRuta = str_replace('\\', '/', dirname($_SERVER["SCRIPT_NAME"] ?? ""));
        $baseRuta = rtrim($baseRuta, "/");

        if ($baseRuta === "." || $baseRuta === "/") {
            $baseRuta = "";
        }

        $urlDestino = $baseRuta . "/" . $archivoDestino;

        if ($idNavegacion !== null && $idNavegacion > 0) {
            $urlDestino .= "?id=" . $idNavegacion;
            $_SESSION["dv_ultimo_paciente"] = $idNavegacion;
        }

        $nombreModulo = str_replace(".php", "", $archivoDestino);

        enviarEvento([
            "texto" => "Abriendo " . $nombreModulo .
                ($idNavegacion ? " del paciente ID " . $idNavegacion : "") . ".",
            "accion" => "navegar",
            "url" => $urlDestino
        ]);

        enviarEvento(["finalizado" => true]);
        exit;

    } catch (Throwable $error) {
        if ($conexionNavegacion instanceof mysqli) {
            $conexionNavegacion->close();
        }

        error_log("Error de navegación Docto-vital: " . $error->getMessage());
        terminar("No se pudo abrir la página solicitada. Verifica el paciente y la conexión con MySQL.", true);
    }
}

// =====================================================
// CANCELAR OPERACION PENDIENTE
// =====================================================

if (
    isset($_SESSION["dv_accion"]) &&
    in_array($mensajeNormalizado, ["cancelar", "cancelar operacion", "salir"], true)
) {

    unset(
        $_SESSION["dv_accion"],
        $_SESSION["dv_id"],
        $_SESSION["dv_datos"],
        $_SESSION["dv_actual"]
    );

    terminar("Operación cancelada. No se modificó la base de datos.");
}

// =====================================================
// PROCESAR OPERACIONES PENDIENTES
// =====================================================

if (isset($_SESSION["dv_accion"])) {

    $accion = $_SESSION["dv_accion"];
    $id = (int)($_SESSION["dv_id"] ?? 0);
    $datos = $_SESSION["dv_datos"] ?? [];

    // =============================================
    // CREAR PACIENTE: RECIBIR DATOS
    // =============================================

    if ($accion === "crear_datos") {

        $interpretacion = interpretarCampos($mensaje);

        if (!empty($interpretacion["errores"])) {
            terminar(implode("\n", $interpretacion["errores"]));
        }

        $datos = array_merge($datos, $interpretacion["datos"]);

        if (empty($datos["Edad"]) || empty($datos["Sexo"])) {

            $_SESSION["dv_datos"] = $datos;

            terminar(
                "PARA REGISTRAR AL PACIENTE FALTAN DATOS OBLIGATORIOS.\n\n" .
                "Edad: escribe la edad del paciente.\n" .
                "Sexo: escribe Masculino o Femenino.\n\n" .
                "También puedes proporcionar glucosa, IMC y otros campos.\n\n" .
                "Escribe CANCELAR para detener el registro."
            );
        }

        $_SESSION["dv_datos"] = $datos;
        $_SESSION["dv_accion"] = "crear_confirmar";

        $resumen = "REVISION DEL NUEVO PACIENTE\n\n";

        foreach ($datos as $campo => $valor) {
            $resumen .= $campo . ": " . $valor . "\n";
        }

        $resumen .=
            "\nLos campos no proporcionados se guardarán con los valores predeterminados del sistema.\n" .
            "\nEscribe CONFIRMAR para registrar o CANCELAR.";

        terminar($resumen);
    }

    // =============================================
    // CREAR PACIENTE: GUARDAR EN MYSQL
    // =============================================

    if ($accion === "crear_confirmar") {

        if ($mensajeNormalizado !== "confirmar") {
            terminar("Escribe CONFIRMAR para registrar al paciente o CANCELAR.");
        }

        $conexion = null;

        try {

            $conexion = conectarBD();

            $campos = [
                "Edad", "Sexo", "Embarazos", "Glucosa",
                "Presion_Arterial", "Grosor_Piel", "Insulina",
                "IMC", "Antecedentes_Familiares",
                "Actividad_Fisica", "Diabetes"
            ];

            $valores = [
                $datos["Edad"],
                $datos["Sexo"],
                $datos["Embarazos"] ?? 0,
                $datos["Glucosa"] ?? null,
                $datos["Presion_Arterial"] ?? null,
                $datos["Grosor_Piel"] ?? null,
                $datos["Insulina"] ?? null,
                $datos["IMC"] ?? null,
                $datos["Antecedentes_Familiares"] ?? "No",
                $datos["Actividad_Fisica"] ?? "Baja",
                $datos["Diabetes"] ?? "No"
            ];

            $sql = "INSERT INTO pacientes (" . implode(",", $campos) . ")
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $consulta = $conexion->prepare($sql);

            if (!$consulta) {
                throw new Exception($conexion->error);
            }

            ejecutarPreparado($consulta, "isiiiiidsss", $valores);

            $nuevoID = $conexion->insert_id;

            $consulta->close();
            $conexion->close();

            unset(
                $_SESSION["dv_accion"],
                $_SESSION["dv_id"],
                $_SESSION["dv_datos"],
                $_SESSION["dv_actual"]
            );

            terminar(
                "PACIENTE REGISTRADO CORRECTAMENTE.\n\n" .
                "ID asignado: " . $nuevoID . "\n\n" .
                "Ya puedes consultar su expediente escribiendo:\n" .
                "HISTORIAL DEL PACIENTE ID " . $nuevoID
            );

        } catch (Throwable $error) {

            if ($conexion instanceof mysqli) {
                $conexion->close();
            }

            error_log("Error al crear paciente: " . $error->getMessage());

            terminar(
                "No se pudo registrar al paciente. Revisa la conexión y la estructura de la base de datos.",
                true
            );
        }
    }

    // =============================================
    // EDITAR PACIENTE: RECIBIR CAMBIOS
    // =============================================

    if ($accion === "editar_datos") {

        $interpretacion = interpretarCampos($mensaje);

        if (!empty($interpretacion["errores"])) {
            terminar(implode("\n", $interpretacion["errores"]));
        }

        $cambios = $interpretacion["datos"];

        if (empty($cambios)) {
            terminar(
                "No identifiqué los campos que deseas modificar.\n\n" .
                "Ejemplo:\nEdad: 59\nIMC: 25.4\nGlucosa: 140"
            );
        }

        $actual = $_SESSION["dv_actual"];

        $_SESSION["dv_datos"] = $cambios;
        $_SESSION["dv_accion"] = "editar_confirmar";

        $respuesta = "REVISION DE CAMBIOS\n";
        $respuesta .= "PACIENTE ID " . $id . "\n\n";

        foreach ($cambios as $campo => $nuevo) {

            $anterior = $actual[$campo] ?? "Sin dato";

            $respuesta .= $campo . "\n";
            $respuesta .= "Anterior: " .
                ($anterior === null ? "Sin dato" : $anterior) . "\n";
            $respuesta .= "Nuevo: " . $nuevo . "\n\n";
        }

        $respuesta .= "Escribe CONFIRMAR para guardar los cambios o CANCELAR.";

        terminar($respuesta);
    }

    // =============================================
    // EDITAR PACIENTE: GUARDAR CAMBIOS
    // =============================================

    if ($accion === "editar_confirmar") {

        if ($mensajeNormalizado !== "confirmar") {
            terminar("Escribe CONFIRMAR para guardar los cambios o CANCELAR.");
        }

        $conexion = null;

        try {

            $conexion = conectarBD();
            $cambios = $_SESSION["dv_datos"];

            $conexion->begin_transaction();

            foreach ($cambios as $campo => $valor) {

                $permitidos = array_values(camposPaciente());

                if (!in_array($campo, $permitidos, true)) {
                    throw new Exception("Campo no permitido.");
                }

                $tipo = "s";

                if ($campo === "IMC") {
                    $tipo = "d";

                } elseif (in_array($campo, [
                    "Edad", "Embarazos", "Glucosa",
                    "Presion_Arterial", "Grosor_Piel", "Insulina"
                ], true)) {
                    $tipo = "i";
                }

                $sql = "UPDATE pacientes SET `$campo` = ? WHERE ID = ?";
                $consulta = $conexion->prepare($sql);

                if (!$consulta) {
                    throw new Exception($conexion->error);
                }

                $valores = [$valor, $id];

                ejecutarPreparado($consulta, $tipo . "i", $valores);

                $consulta->close();
            }

            $conexion->commit();
            $conexion->close();

            unset(
                $_SESSION["dv_accion"],
                $_SESSION["dv_id"],
                $_SESSION["dv_datos"],
                $_SESSION["dv_actual"]
            );

            terminar(
                "Los cambios del paciente ID " . $id .
                " se guardaron correctamente en MySQL."
            );

        } catch (Throwable $error) {

            if ($conexion instanceof mysqli) {
                try {
                    $conexion->rollback();
                    $conexion->close();
                } catch (Throwable $e) {
                }
            }

            error_log("Error al editar paciente: " . $error->getMessage());

            terminar("No se pudieron guardar los cambios. La operación fue cancelada.", true);
        }
    }

    // =============================================
    // ELIMINAR PACIENTE: CONFIRMACION
    // =============================================

    if ($accion === "eliminar_confirmar") {

        $frase = "eliminar paciente id " . $id;

        if ($mensajeNormalizado !== $frase) {
            terminar(
                "Para confirmar la eliminación escribe exactamente:\n\n" .
                "ELIMINAR PACIENTE ID " . $id . "\n\n" .
                "Esta operación también eliminará sus consultas, medicamentos, estudios y seguimientos.\n\n" .
                "Escribe CANCELAR para conservar toda la información."
            );
        }

        $conexion = null;

        try {

            $conexion = conectarBD();
            $conexion->begin_transaction();

            $tablasRelacionadas = [
                "consultas_medicas",
                "medicamentos",
                "estudios_laboratorio",
                "seguimiento_clinico"
            ];

            foreach ($tablasRelacionadas as $tabla) {

                $consulta = $conexion->prepare(
                    "DELETE FROM `$tabla` WHERE id_paciente = ?"
                );

                if (!$consulta) {
                    throw new Exception($conexion->error);
                }

                $consulta->bind_param("i", $id);
                $consulta->execute();
                $consulta->close();
            }

            $consulta = $conexion->prepare(
                "DELETE FROM pacientes WHERE ID = ?"
            );

            if (!$consulta) {
                throw new Exception($conexion->error);
            }

            $consulta->bind_param("i", $id);
            $consulta->execute();

            $eliminado = $consulta->affected_rows;
            $consulta->close();

            if ($eliminado !== 1) {
                throw new Exception("No se pudo eliminar el paciente.");
            }

            $conexion->commit();
            $conexion->close();

            if (($_SESSION["dv_ultimo_paciente"] ?? 0) === $id) {
                unset($_SESSION["dv_ultimo_paciente"]);
            }

            unset(
                $_SESSION["dv_accion"],
                $_SESSION["dv_id"],
                $_SESSION["dv_datos"],
                $_SESSION["dv_actual"]
            );

            terminar(
                "El paciente ID " . $id .
                " y sus registros relacionados fueron eliminados."
            );

        } catch (Throwable $error) {

            if ($conexion instanceof mysqli) {
                try {
                    $conexion->rollback();
                    $conexion->close();
                } catch (Throwable $e) {
                }
            }

            error_log("Error al eliminar paciente: " . $error->getMessage());

            terminar("No se pudo completar la eliminación. La operación fue cancelada.", true);
        }
    }
}

// =====================================================
// INICIAR REGISTRO DE PACIENTE
// =====================================================

if (
    preg_match(
        '/\b(registrar|registra|crear|nuevo|nueva|alta)\b.*\bpaciente\b/u',
        $mensajeNormalizado
    )
) {

    $_SESSION["dv_accion"] = "crear_datos";

    $_SESSION["dv_datos"] = [
        "Embarazos" => 0,
        "Antecedentes_Familiares" => "No",
        "Actividad_Fisica" => "Baja",
        "Diabetes" => "No"
    ];

    unset($_SESSION["dv_id"], $_SESSION["dv_actual"]);

    terminar(
        "VAMOS A REGISTRAR UN NUEVO PACIENTE.\n\n" .
        "Escribe sus datos así:\n\n" .
        "Edad: 58\n" .
        "Sexo: Femenino\n" .
        "Embarazos: 0\n" .
        "Glucosa: 140\n" .
        "Presion arterial: 90\n" .
        "IMC: 25.4\n" .
        "Antecedentes familiares: No\n" .
        "Actividad fisica: Baja\n\n" .
        "Edad y sexo son obligatorios.\n" .
        "Puedes proporcionar varios campos juntos."
    );
}

// =====================================================
// INICIAR EDICION DE PACIENTE
// =====================================================

if (
    preg_match(
        '/\b(?:editar|modificar|actualizar|corregir)\s+' .
        '(?:los\s+datos\s+del\s+)?paciente\s*' .
        '(?:id\s*)?#?\s*(\d+)\b/u',
        $mensajeNormalizado,
        $coincidencia
    )
) {

    $id = (int)$coincidencia[1];

    try {

        $conexion = conectarBD();
        $paciente = obtenerPaciente($conexion, $id);
        $conexion->close();

        if (!$paciente) {
            terminar("No existe el paciente ID " . $id . ".");
        }

        $_SESSION["dv_accion"] = "editar_datos";
        $_SESSION["dv_id"] = $id;
        $_SESSION["dv_actual"] = $paciente;
        $_SESSION["dv_datos"] = [];

        $respuesta = "EDICION DEL PACIENTE ID " . $id . "\n\nDATOS ACTUALES\n";

        foreach ($paciente as $campo => $valor) {

            if ($campo === "ID" || $campo === "Resultado_IA") {
                continue;
            }

            $respuesta .= $campo . ": " .
                (($valor === null || $valor === "") ? "Sin dato" : $valor) . "\n";
        }

        $respuesta .=
            "\nEscribe los campos que deseas cambiar.\n" .
            "Ejemplo:\nEdad: 59\nIMC: 25.4\nGlucosa: 140\n\n" .
            "Escribe CANCELAR para salir.";

        terminar($respuesta);

    } catch (Throwable $error) {

        error_log("Error al iniciar edición: " . $error->getMessage());
        terminar("No se pudo consultar al paciente.", true);
    }
}

// =====================================================
// INICIAR ELIMINACION DE PACIENTE
// =====================================================

if (
    preg_match(
        '/\b(?:eliminar|borrar|dar de baja)\s+' .
        '(?:al\s+)?paciente\s*(?:id\s*)?#?\s*(\d+)\b/u',
        $mensajeNormalizado,
        $coincidencia
    )
) {

    $id = (int)$coincidencia[1];

    try {

        $conexion = conectarBD();
        $paciente = obtenerPaciente($conexion, $id);
        $conexion->close();

        if (!$paciente) {
            terminar("No existe el paciente ID " . $id . ".");
        }

        $_SESSION["dv_accion"] = "eliminar_confirmar";
        $_SESSION["dv_id"] = $id;

        unset($_SESSION["dv_datos"], $_SESSION["dv_actual"]);

        terminar(
            "ADVERTENCIA: SOLICITUD DE ELIMINACION\n\n" .
            "Paciente ID: " . $id . "\n" .
            "Edad: " . $paciente["Edad"] . "\n" .
            "Sexo: " . $paciente["Sexo"] . "\n\n" .
            "También se eliminarán sus consultas, medicamentos, estudios y seguimientos.\n\n" .
            "Para confirmar escribe exactamente:\n" .
            "ELIMINAR PACIENTE ID " . $id . "\n\n" .
            "Para conservarlo escribe CANCELAR."
        );

    } catch (Throwable $error) {

        error_log("Error al iniciar eliminación: " . $error->getMessage());
        terminar("No se pudo verificar al paciente.", true);
    }
}

// =====================================================
// DETECTAR ID DEL PACIENTE
// =====================================================

$idPaciente = null;

if (
    preg_match(
        '/\b(?:paciente|expediente)\s*(?:id\s*)?#?\s*(\d+)\b/u',
        $mensajeNormalizado,
        $coincidencia
    )
) {

    $idPaciente = (int)$coincidencia[1];

} elseif (
    preg_match('/\bid\s*#?\s*(\d+)\b/u', $mensajeNormalizado, $coincidencia)
) {

    $idPaciente = (int)$coincidencia[1];
}

// =====================================================
// DETECTAR PREGUNTAS SOBRE PACIENTES
// =====================================================

$preguntaConsultaNatural = preg_match(
    '/\b(ultima|ultimo|consulta|consultas|sintoma|sintomas|' .
    'diagnostico|tratamiento|medicamento|medicamentos|' .
    'proxima|cita|glucosa|azucar|peso|talla|' .
    'estudio|estudios|laboratorio|seguimiento|evolucion)\b/u',
    $mensajeNormalizado
);

$esConsulta = preg_match(
    '/\b(historial|expediente|muestra|mostrar|dame|' .
    'consulta|consultar|ver|lista|listar|medicamentos|' .
    'medicamento|tratamiento|estudios|estudio|laboratorio|' .
    'seguimiento|evolucion|citas|datos|sintomas|' .
    'diagnostico|proxima|ultima|ultimo|glucosa|peso|talla)\b/u',
    $mensajeNormalizado
);

// =====================================================
// RECORDAR ULTIMO PACIENTE CONSULTADO
// =====================================================

if ($idPaciente !== null && $esConsulta) {
    $_SESSION["dv_ultimo_paciente"] = $idPaciente;
}

// Si la pregunta no contiene ID, utilizar el último paciente.
if (
    $idPaciente === null &&
    $preguntaConsultaNatural &&
    isset($_SESSION["dv_ultimo_paciente"])
) {
    $idPaciente = (int)$_SESSION["dv_ultimo_paciente"];
}

// =====================================================
// CONSULTAR MYSQL
// =====================================================

if ($idPaciente !== null && $esConsulta) {

    try {

        $conexion = conectarBD();

        // Preguntas naturales: consultar directamente MySQL.
        if (
            $preguntaConsultaNatural &&
            !preg_match('/\b(historial|expediente)\b/u', $mensajeNormalizado)
        ) {

            $respuesta = responderPreguntaNatural(
                $conexion,
                $idPaciente,
                $mensaje
            );

            $conexion->close();

            terminar($respuesta);
        }

        $modulo = "historial";

        if (
            preg_match('/\b(medicamentos|medicamento|tratamiento)\b/u', $mensajeNormalizado)
        ) {

            $modulo = "medicamentos";

        } elseif (
            preg_match('/\b(estudios|estudio|laboratorio)\b/u', $mensajeNormalizado)
        ) {

            $modulo = "estudios";

        } elseif (
            preg_match('/\b(seguimiento|evolucion)\b/u', $mensajeNormalizado)
        ) {

            $modulo = "seguimiento";

        } elseif (
            preg_match('/\b(consultas|consulta|citas)\b/u', $mensajeNormalizado)
        ) {

            $modulo = "consultas";

        } elseif (
            preg_match('/\b(datos generales|datos del paciente)\b/u', $mensajeNormalizado)
        ) {

            $modulo = "paciente";
        }

        $respuesta = consultarPaciente($conexion, $idPaciente, $modulo);

        $conexion->close();

        terminar($respuesta);

    } catch (Throwable $error) {

        error_log("Error de consulta: " . $error->getMessage());

        terminar(
            "No se pudo consultar el expediente. Verifica la base de datos.",
            true
        );
    }
}

// =====================================================
// SI PREGUNTA POR UN PACIENTE PERO NO HAY ID RECORDADO
// =====================================================

if ($preguntaConsultaNatural && !isset($_SESSION["dv_ultimo_paciente"])) {

    terminar(
        "Primero necesito saber de qué paciente deseas consultar información.\n\n" .
        "Escribe, por ejemplo:\n" .
        "HISTORIAL DEL PACIENTE ID 1\n\n" .
        "Después podrás hacer preguntas sin repetir el ID."
    );
}

// =====================================================
// AYUDA DEL CHATBOT
// =====================================================

if (
    preg_match(
        '/\b(ayuda|que puedes hacer|que haces|funciones|comandos)\b/u',
        $mensajeNormalizado
    )
) {

    terminar(
        "ASISTENTE DE DOCTO-VITAL\n\n" .
        "PUEDO AYUDARTE CON:\n\n" .
        "1. Registrar paciente:\nREGISTRAR PACIENTE NUEVO\n\n" .
        "2. Consultar expediente:\nHISTORIAL DEL PACIENTE ID 1\n\n" .
        "3. Consultar medicamentos:\nMEDICAMENTOS DEL PACIENTE ID 1\n\n" .
        "4. Consultar estudios:\nESTUDIOS DEL PACIENTE ID 1\n\n" .
        "5. Consultar consultas:\nCONSULTAS DEL PACIENTE ID 1\n\n" .
        "6. Consultar seguimiento:\nSEGUIMIENTO DEL PACIENTE ID 1\n\n" .
        "7. Editar paciente:\nEDITAR PACIENTE ID 1\n\n" .
        "8. Eliminar paciente:\nELIMINAR PACIENTE ID 1\n\n" .
        "También puedes hacer preguntas naturales sobre el último paciente consultado.\n\n" .
        "Todas las modificaciones y eliminaciones requieren confirmación."
    );
}

// =====================================================
// OLLAMA: PREGUNTAS GENERALES
// =====================================================

$servidorOllama = "http://127.0.0.1:11434/api/chat";
$modeloOllama = "llama3.2:latest";

$instrucciones = "
Eres el asistente general de Docto-vital.

Responde en español, con palabras sencillas y de forma breve.

Puedes explicar el funcionamiento del sistema y proporcionar información
general y educativa sobre diabetes.

REGLAS:
- No inventes datos de pacientes.
- No afirmes haber consultado MySQL.
- No diagnostiques enfermedades.
- No prescribas medicamentos ni dosis.
- No solicites nombres ni apellidos.
- Los pacientes se identifican únicamente mediante su ID.
- Las operaciones de pacientes las realiza PHP y MySQL.
- No sustituyes al personal médico.
- No envíes instrucciones para modificar directamente la base de datos.
";

$datosOllama = [
    "model" => $modeloOllama,
    "messages" => [
        [
            "role" => "system",
            "content" => $instrucciones
        ],
        [
            "role" => "user",
            "content" => $mensaje
        ]
    ],
    "stream" => true,
    "keep_alive" => "10m",
    "options" => [
        "temperature" => 0.3,
        "num_predict" => 180,
        "num_ctx" => 2048,
        "top_k" => 20,
        "top_p" => 0.8
    ]
];

// =====================================================
// CONEXION CON OLLAMA
// =====================================================

$curl = curl_init($servidorOllama);

$huboRespuesta = false;
$errorOllama = null;
$buffer = "";

curl_setopt_array($curl, [

    CURLOPT_POST => true,

    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json"
    ],

    CURLOPT_POSTFIELDS => json_encode(
        $datosOllama,
        JSON_UNESCAPED_UNICODE
    ),

    CURLOPT_RETURNTRANSFER => false,

    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 180,

    CURLOPT_WRITEFUNCTION => function($curl, $fragmento) use (
        &$buffer,
        &$huboRespuesta,
        &$errorOllama
    ) {

        $buffer .= $fragmento;

        while (($posicion = strpos($buffer, "\n")) !== false) {

            $linea = trim(substr($buffer, 0, $posicion));
            $buffer = substr($buffer, $posicion + 1);

            if ($linea === "") {
                continue;
            }

            $respuesta = json_decode($linea, true);

            if (!is_array($respuesta)) {
                continue;
            }

            if (!empty($respuesta["error"])) {
                $errorOllama = $respuesta["error"];
                continue;
            }

            $texto = $respuesta["message"]["content"] ?? "";

            if ($texto !== "") {
                $huboRespuesta = true;

                enviarEvento([
                    "texto" => $texto
                ]);
            }
        }

        return strlen($fragmento);
    }
]);

$resultado = curl_exec($curl);
$errorCurl = curl_error($curl);
$codigoHTTP = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

// =====================================================
// VERIFICAR RESPUESTA DE OLLAMA
// =====================================================

if ($errorOllama !== null) {
    terminar("Error de Ollama: " . $errorOllama, true);
}

if ($resultado === false || $errorCurl !== "") {
    terminar(
        "No se pudo conectar con Ollama. Verifica que esté iniciado.",
        true
    );
}

if ($codigoHTTP < 200 || $codigoHTTP >= 300) {
    terminar(
        "Ollama respondió con el código HTTP " . $codigoHTTP,
        true
    );
}

if (!$huboRespuesta) {
    terminar(
        "Ollama no generó una respuesta. Intenta nuevamente.",
        true
    );
}

enviarEvento(["finalizado" => true]);
exit;
