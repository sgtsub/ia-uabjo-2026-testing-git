

<?php
session_start();

require_once __DIR__ . "/proteger.php";
require_once __DIR__ . "/conexion.php";

$mensaje = "";
$error = "";

$id_seleccionado = isset($_GET["paciente"])
    ? intval($_GET["paciente"]) : 0;

// Registrar seguimiento
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_paciente = intval($_POST["id_paciente"] ?? 0);
    $doctor = $_SESSION["usuario"] ?? "Doctor";

    $peso = ($_POST["peso"] ?? "") !== ""
        ? (float)$_POST["peso"] : null;

    $glucosa = ($_POST["glucosa"] ?? "") !== ""
        ? intval($_POST["glucosa"]) : null;

    $presion = trim($_POST["presion_arterial"] ?? "");

    if ($presion === "") {
        $presion = null;
    }

    $temperatura = ($_POST["temperatura"] ?? "") !== ""
        ? (float)$_POST["temperatura"] : null;

    $sintomas = trim($_POST["sintomas"] ?? "");
    $evolucion = trim($_POST["evolucion"] ?? "");
    $observaciones = trim($_POST["observaciones"] ?? "");

    $proxima = ($_POST["proxima_revision"] ?? "") !== ""
        ? $_POST["proxima_revision"] : null;

    $id_seleccionado = $id_paciente;

    // Verificar que exista el paciente
    $verificar = $conexion->prepare(
        "SELECT ID FROM pacientes WHERE ID = ?"
    );

    if (!$verificar) {

        $error = "Error al verificar el paciente: " . $conexion->error;

    } else {

        $verificar->bind_param("i", $id_paciente);
        $verificar->execute();

        $resultado = $verificar->get_result();

        if ($id_paciente <= 0 || $resultado->num_rows === 0) {

            $error = "El paciente seleccionado no existe.";

        } else {

            $sql = "INSERT INTO seguimiento_clinico (
                id_paciente,
                doctor,
                peso,
                glucosa,
                presion_arterial,
                temperatura,
                sintomas,
                evolucion,
                observaciones,
                proxima_revision
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conexion->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "isdissssss",
                    $id_paciente,
                    $doctor,
                    $peso,
                    $glucosa,
                    $presion,
                    $temperatura,
                    $sintomas,
                    $evolucion,
                    $observaciones,
                    $proxima
                );

                if ($stmt->execute()) {
                    $mensaje = "Seguimiento clínico guardado correctamente.";
                } else {
                    $error = "Error al guardar: " . $stmt->error;
                }

                $stmt->close();

            } else {
                $error = "Error al preparar el registro: " . $conexion->error;
            }
        }

        $verificar->close();
    }
}

// Obtener pacientes
$pacientes = $conexion->query(
    "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
);

if (!$pacientes) {
    $error = "No se pudo obtener la lista de pacientes: " . $conexion->error;
}

// Obtener seguimientos anteriores
$seguimientos = null;

if ($id_seleccionado > 0) {

    $stmt = $conexion->prepare(
        "SELECT *
         FROM seguimiento_clinico
         WHERE id_paciente = ?
         ORDER BY fecha_seguimiento DESC"
    );

    if ($stmt) {

        $stmt->bind_param("i", $id_seleccionado);
        $stmt->execute();

        $seguimientos = $stmt->get_result();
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

<title>Seguimiento clínico - Docto-vital</title>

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

.panel {
    background: white;
    padding: 22px;
    margin-bottom: 22px;
    border-radius: 12px;
    box-shadow: 0 2px 8px #00000012;
}

h2 {
    color: #176b87;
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
    min-width: 900px;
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

<h1>Seguimiento clínico</h1>

<p>Registro y consulta de la evolución de los pacientes.</p>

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

<h2>Registrar nuevo seguimiento</h2>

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
                <?= htmlspecialchars($p["Edad"]) ?> años -
                <?= htmlspecialchars($p["Sexo"]) ?>
            </option>

        <?php endwhile; ?>
    <?php endif; ?>

</select>

<label>Peso (kg)</label>
<input type="number" name="peso" step="0.01" min="0">

<label>Glucosa (mg/dL)</label>
<input type="number" name="glucosa" min="0">

<label>Presión arterial</label>
<input type="text" name="presion_arterial" placeholder="Ejemplo: 120/80">

<label>Temperatura (°C)</label>
<input type="number" name="temperatura" step="0.1" min="0">

<label>Síntomas actuales</label>
<textarea name="sintomas"></textarea>

<label>Evolución del paciente</label>
<textarea name="evolucion"
placeholder="Describe los cambios desde la última consulta"></textarea>

<label>Observaciones</label>
<textarea name="observaciones"></textarea>

<label>Próxima revisión</label>
<input type="date" name="proxima_revision">

<button type="submit">Guardar seguimiento</button>

</form>
</div>

<div class="panel">

<h2>Consultar seguimientos anteriores</h2>

<form method="GET">

<label>Seleccionar paciente</label>

<select name="paciente" required>
    <option value="">Selecciona un paciente</option>

    <?php
    $lista = $conexion->query(
        "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
    );

    if ($lista):
        while ($p = $lista->fetch_assoc()):
    ?>

        <option
            value="<?= (int)$p["ID"] ?>"
            <?= $id_seleccionado === (int)$p["ID"] ? "selected" : "" ?>
        >
            Paciente #<?= (int)$p["ID"] ?> -
            <?= htmlspecialchars($p["Edad"]) ?> años
        </option>

    <?php
        endwhile;
    endif;
    ?>

</select>

<button type="submit">Ver historial</button>

</form>

<?php if ($id_seleccionado > 0): ?>

<h3>Historial del paciente #<?= $id_seleccionado ?></h3>

<?php if ($seguimientos && $seguimientos->num_rows > 0): ?>

<div class="tabla">

<table>

<thead>
<tr>
    <th>Fecha</th>
    <th>Peso</th>
    <th>Glucosa</th>
    <th>Presión</th>
    <th>Temperatura</th>
    <th>Síntomas</th>
    <th>Evolución</th>
    <th>Observaciones</th>
    <th>Próxima revisión</th>
</tr>
</thead>

<tbody>

<?php while ($s = $seguimientos->fetch_assoc()): ?>

<tr>
    <td><?= htmlspecialchars($s["fecha_seguimiento"] ?? "") ?></td>
    <td><?= htmlspecialchars($s["peso"] ?? "No registrado") ?></td>
    <td><?= htmlspecialchars($s["glucosa"] ?? "No registrada") ?></td>
    <td><?= htmlspecialchars($s["presion_arterial"] ?? "No registrada") ?></td>
    <td><?= htmlspecialchars($s["temperatura"] ?? "No registrada") ?></td>
    <td><?= nl2br(htmlspecialchars($s["sintomas"] ?? "")) ?></td>
    <td><?= nl2br(htmlspecialchars($s["evolucion"] ?? "")) ?></td>
    <td><?= nl2br(htmlspecialchars($s["observaciones"] ?? "")) ?></td>
    <td><?= htmlspecialchars($s["proxima_revision"] ?? "No programada") ?></td>
</tr>

<?php endwhile; ?>

</tbody>
</table>

</div>

<?php else: ?>

<p>Este paciente todavía no tiene seguimientos registrados.</p>

<?php endif; ?>

<?php endif; ?>

</div>
</div>

</body>
</html>

<?php
$conexion->close();
?>
