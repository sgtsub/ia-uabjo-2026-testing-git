
<?php
header("Content-Type: application/json; charset=utf-8");

$campos = [
    "Edad",
    "Sexo",
    "Embarazos",
    "Glucosa",
    "Presion_Arterial",
    "Grosor_Piel",
    "Insulina",
    "IMC",
    "Antecedentes_Familiares",
    "Actividad_Fisica"
];

$entrada = json_decode(file_get_contents("php://input"), true);

if (!is_array($entrada)) {
    http_response_code(400);
    echo json_encode(["error" => "Datos no válidos"]);
    exit;
}

foreach ($campos as $campo) {
    if (!isset($entrada[$campo]) || !is_scalar($entrada[$campo])) {
        http_response_code(400);
        echo json_encode(["error" => "Falta el campo: " . $campo]);
        exit;
    }
}

$datos = [];

foreach ($campos as $campo) {
    $datos[$campo] = $entrada[$campo];
}

$python = "C:\\Users\\100214031\\AppData\\Local\\Microsoft\\WindowsApps\\python.exe";
$script = __DIR__ . "\\predecir_diabetes.py";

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
    http_response_code(500);
    echo json_encode(["error" => "No se pudo iniciar Python"]);
    exit;
}

fwrite($tuberias[0], json_encode($datos, JSON_UNESCAPED_UNICODE) . PHP_EOL);
fclose($tuberias[0]);

$respuesta = stream_get_contents($tuberias[1]);
$error = stream_get_contents($tuberias[2]);

fclose($tuberias[1]);
fclose($tuberias[2]);

$codigo = proc_close($proceso);

if ($codigo !== 0) {
    http_response_code(500);
    echo json_encode([
        "error" => "No se pudo consultar el modelo",
        "detalle" => $error
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo $respuesta;
?>
