
<?php
session_start();

require_once __DIR__ . "/proteger.php";
require_once __DIR__ . "/conexion.php";

$mensaje = "";
$error = "";

$id_seleccionado = isset($_GET["paciente"])
    ? intval($_GET["paciente"]) : 0;

// Registrar estudio
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_paciente = intval($_POST["id_paciente"] ?? 0);
    $doctor = $_SESSION["usuario"] ?? "Doctor";

    $nombre_estudio = trim($_POST["nombre_estudio"] ?? "");
    $fecha_estudio = $_POST["fecha_estudio"] ?? "";
    $resultado = trim($_POST["resultado"] ?? "");
    $unidad = trim($_POST["unidad"] ?? "");
    $valor_referencia = trim($_POST["valor_referencia"] ?? "");
    $observaciones = trim($_POST["observaciones"] ?? "");

    $id_seleccionado = $id_paciente;

    if ($id_paciente <= 0 || $nombre_estudio === "" || $fecha_estudio === "") {

        $error = "Selecciona un paciente y completa el nombre y la fecha del estudio.";

    } else {

        // Verificar que exista el paciente
        $verificar = $conexion->prepare(
            "SELECT ID FROM pacientes WHERE ID = ?"
        );

        if (!$verificar) {

            $error = "Error al verificar el paciente: " . $conexion->error;

        } else {

            $verificar->bind_param("i", $id_paciente);
            $verificar->execute();

            $existe = $verificar->get_result();

            if ($existe->num_rows === 0) {

                $error = "El paciente seleccionado no existe.";

            } else {

                $sql = "INSERT INTO estudios_laboratorio
                (id_paciente, doctor, nombre_estudio, fecha_estudio,
                resultado, unidad, valor_referencia, observaciones)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conexion->prepare($sql);

                if ($stmt) {

                    $stmt->bind_param(
                        "isssssss",
                        $id_paciente,
                        $doctor,
                        $nombre_estudio,
                        $fecha_estudio,
                        $resultado,
                        $unidad,
                        $valor_referencia,
                        $observaciones
                    );

                    if ($stmt->execute()) {
                        $mensaje = "Estudio de laboratorio guardado correctamente.";
                    } else {
                        $error = "Error al guardar el estudio: " . $stmt->error;
                    }

                    $stmt->close();

                } else {
                    $error = "Error al preparar el registro: " . $conexion->error;
                }
            }

            $verificar->close();
        }
    }
}

// Obtener pacientes
$pacientes = $conexion->query(
    "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
);

if (!$pacientes) {
    $error = "No se pudo obtener la lista de pacientes: " . $conexion->error;
}

// Obtener estudios del paciente seleccionado
$estudios = null;

if ($id_seleccionado > 0) {

    $stmt = $conexion->prepare(
        "SELECT * FROM estudios_laboratorio
         WHERE id_paciente = ?
         ORDER BY fecha_estudio DESC, id_estudio DESC"
    );

    if ($stmt) {

        $stmt->bind_param("i", $id_seleccionado);
        $stmt->execute();

        $estudios = $stmt->get_result();
        $stmt->close();

    } else {
        $error = "No se pudo consultar el historial: " . $conexion->error;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Estudios de laboratorio - Docto-vital</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    margin: 0;
    padding: 25px;
    color: #263445;
}

.menu {
    position: fixed;
    top: 0;
    left: 0;
    width: 260px;
    height: 100vh;
    overflow-y: auto;
    background: #102a43;
    color: white;
    z-index: 1000;
}

.contenedor {
    max-width: 1100px;
    margin: 0 auto 0 280px;
}

h1 {
    color: #176b87;
}

h2 {
    color: #176b87;
}

.panel {
    background: white;
    padding: 22px;
    margin-bottom: 22px;
    border-radius: 12px;
    box-shadow: 0 2px 8px #00000012;
}

label {
    display: block;
    margin-top: 13px;
    font-weight: bold;
}

input, select, textarea {
    width: 100%;
    padding: 10px;
    margin-top: 6px;
    border: 1px solid #ccd5df;
    border-radius: 6px;
    font-size: 15px;
}

textarea {
    min-height: 80px;
    resize: vertical;
}

button, .volver {
    display: inline-block;
    background: #176b87;
    color: white;
    padding: 12px 18px;
    border: none;
    border-radius: 6px;
    margin-top: 18px;
    cursor: pointer;
    text-decoration: none;
}

button:hover, .volver:hover {
    background: #10536a;
}

.mensaje {
    background: #d9f5e5;
    color: #17643b;
    padding: 12px;
    border-radius: 6px;
}

.error {
    background: #ffe0e0;
    color: #a00000;
    padding: 12px;
    border-radius: 6px;
}

.tabla {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    min-width: 800px;
}

th, td {
    border-bottom: 1px solid #ddd;
    padding: 11px;
    text-align: left;
    vertical-align: top;
}

th {
    background: #e8f1f5;
}

@media(max-width:850px) {
    .menu {
        position: relative;
        width: 100%;
        height: auto;
    }

    .contenedor {
        margin: 20px auto;
    }
}

@media(max-width:700px) {
    body {
        padding: 10px;
    }

    .panel {
        padding: 15px;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<div class="contenedor">

<h1>Estudios de laboratorio</h1>

<p>Registro y consulta de resultados de laboratorio de los pacientes.</p>

<a class="volver" href="bienvenida.php">Volver al menú</a>

<?php if ($mensaje): ?>
    <p class="mensaje">
        <?= htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8") ?>
    </p>
<?php endif; ?>

<?php if ($error): ?>
    <p class="error">
        <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
    </p>
<?php endif; ?>

<div class="panel">

<h2>Registrar nuevo estudio</h2>

<form method="POST">

<label>Seleccionar paciente *</label>

<select name="id_paciente" required>
    <option value="">Selecciona un paciente</option>

    <?php if ($pacientes): ?>
        <?php while ($p = $pacientes->fetch_assoc()): ?>

            <option
                value="<?= (int)$p["ID"] ?>"
                <?= $id_seleccionado === (int)$p["ID"] ? "selected" : "" ?>
            >
                Paciente #<?= (int)$p["ID"] ?> -
                <?= htmlspecialchars($p["Edad"] ?? "") ?> años -
                <?= htmlspecialchars($p["Sexo"] ?? "") ?>
            </option>

        <?php endwhile; ?>
    <?php endif; ?>

</select>

<label>Nombre del estudio *</label>

<input
    type="text"
    name="nombre_estudio"
    placeholder="Ejemplo: Glucosa en sangre"
    required
>

<label>Fecha del estudio *</label>

<input
    type="date"
    name="fecha_estudio"
    required
>

<label>Resultado</label>

<textarea
    name="resultado"
    placeholder="Escribe el resultado del estudio"
></textarea>

<label>Unidad de medida</label>

<input
    type="text"
    name="unidad"
    placeholder="Ejemplo: mg/dL"
>

<label>Valor de referencia</label>

<input
    type="text"
    name="valor_referencia"
    placeholder="Ejemplo: Intervalo indicado por el laboratorio"
>

<label>Observaciones</label>

<textarea
    name="observaciones"
    placeholder="Observaciones adicionales"
></textarea>

<button type="submit">Guardar estudio</button>

</form>

</div>

<div class="panel">

<h2>Historial de estudios</h2>

<form method="GET">

<label>Seleccionar paciente</label>

<select name="paciente" required>

<option value="">Selecciona un paciente</option>

<?php
$lista_historial = $conexion->query(
    "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
);

if ($lista_historial):
    while ($p = $lista_historial->fetch_assoc()):
?>

<option
    value="<?= (int)$p["ID"] ?>"
    <?= $id_seleccionado === (int)$p["ID"] ? "selected" : "" ?>
>
    Paciente #<?= (int)$p["ID"] ?> -
    <?= htmlspecialchars($p["Edad"] ?? "") ?> años
</option>

<?php
    endwhile;
endif;
?>

</select>

<button type="submit">Consultar estudios</button>

</form>

<?php if ($id_seleccionado > 0): ?>

<h3>Estudios del paciente #<?= $id_seleccionado ?></h3>

<?php if ($estudios && $estudios->num_rows > 0): ?>

<div class="tabla">

<table>

<thead>
<tr>
    <th>Fecha</th>
    <th>Estudio</th>
    <th>Resultado</th>
    <th>Unidad</th>
    <th>Valor de referencia</th>
    <th>Observaciones</th>
    <th>Doctor</th>
</tr>
</thead>

<tbody>

<?php while ($e = $estudios->fetch_assoc()): ?>

<tr>
    <td><?= htmlspecialchars($e["fecha_estudio"] ?? "") ?></td>

    <td><?= htmlspecialchars($e["nombre_estudio"] ?? "") ?></td>

    <td><?= nl2br(htmlspecialchars($e["resultado"] ?? "")) ?></td>

    <td><?= htmlspecialchars($e["unidad"] ?? "") ?></td>

    <td><?= htmlspecialchars($e["valor_referencia"] ?? "") ?></td>

    <td><?= nl2br(htmlspecialchars($e["observaciones"] ?? "")) ?></td>

    <td><?= htmlspecialchars($e["doctor"] ?? "") ?></td>
</tr>

<?php endwhile; ?>

</tbody>
</table>

</div>

<?php else: ?>

<p>Este paciente todavía no tiene estudios de laboratorio registrados.</p>

<?php endif; ?>

<?php endif; ?>

</div>

</div>

</body>
</html>

<?php
$conexion->close();
?>
