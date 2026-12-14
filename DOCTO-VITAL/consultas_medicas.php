
<?php
session_start();

require_once __DIR__ . "/proteger.php";
require_once __DIR__ . "/conexion.php";

$mensaje = "";
$error = "";

// Obtener pacientes registrados
$pacientes = $conexion->query(
    "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
);

if (!$pacientes) {
    $error = "No se pudieron consultar los pacientes: " . $conexion->error;
}

// Registrar consulta médica
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_paciente = intval($_POST["id_paciente"] ?? 0);
    $doctor = $_SESSION["usuario"] ?? "Doctor";

    $fecha = $_POST["fecha_consulta"] ?? "";
    $fecha = $fecha !== ""
        ? str_replace("T", " ", $fecha) . ":00"
        : date("Y-m-d H:i:s");

    $motivo = trim($_POST["motivo_consulta"] ?? "");
    $sintomas = trim($_POST["sintomas"] ?? "");
    $presion = trim($_POST["presion_arterial"] ?? "");

    $temperatura = ($_POST["temperatura"] ?? "") !== "" ? (float)$_POST["temperatura"] : null;
    $frecuencia_cardiaca = ($_POST["frecuencia_cardiaca"] ?? "") !== "" ? (int)$_POST["frecuencia_cardiaca"] : null;
    $frecuencia_respiratoria = ($_POST["frecuencia_respiratoria"] ?? "") !== "" ? (int)$_POST["frecuencia_respiratoria"] : null;
    $peso = ($_POST["peso"] ?? "") !== "" ? (float)$_POST["peso"] : null;
    $talla = ($_POST["talla"] ?? "") !== "" ? (float)$_POST["talla"] : null;
    $glucosa = ($_POST["glucosa"] ?? "") !== "" ? (int)$_POST["glucosa"] : null;
    $hemoglobina = ($_POST["hemoglobina_glucosilada"] ?? "") !== "" ? (float)$_POST["hemoglobina_glucosilada"] : null;

    $exploracion = trim($_POST["exploracion_fisica"] ?? "");
    $diagnostico = trim($_POST["diagnostico"] ?? "");
    $tratamiento = trim($_POST["tratamiento"] ?? "");
    $medicamentos = trim($_POST["medicamentos"] ?? "");
    $observaciones = trim($_POST["observaciones"] ?? "");
    $proxima_cita = ($_POST["proxima_cita"] ?? "") !== "" ? $_POST["proxima_cita"] : null;

    // Verificar paciente
    $verificar = $conexion->prepare(
        "SELECT ID FROM pacientes WHERE ID = ?"
    );

    if (!$verificar) {
        $error = "Error al verificar el paciente: " . $conexion->error;
    } else {

        $verificar->bind_param("i", $id_paciente);
        $verificar->execute();
        $resultadoPaciente = $verificar->get_result();

        if ($id_paciente <= 0 || $resultadoPaciente->num_rows === 0) {

            $error = "El paciente seleccionado no existe.";

        } else {

            $sql = "INSERT INTO consultas_medicas (
                id_paciente, doctor, fecha_consulta, motivo_consulta,
                sintomas, presion_arterial, temperatura,
                frecuencia_cardiaca, frecuencia_respiratoria,
                peso, talla, glucosa, hemoglobina_glucosilada,
                exploracion_fisica, diagnostico, tratamiento,
                medicamentos, observaciones, proxima_cita
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

            $stmt = $conexion->prepare($sql);

            if ($stmt) {

                $stmt->bind_param(
                    "isssssdiiddidssssss",
                    $id_paciente,
                    $doctor,
                    $fecha,
                    $motivo,
                    $sintomas,
                    $presion,
                    $temperatura,
                    $frecuencia_cardiaca,
                    $frecuencia_respiratoria,
                    $peso,
                    $talla,
                    $glucosa,
                    $hemoglobina,
                    $exploracion,
                    $diagnostico,
                    $tratamiento,
                    $medicamentos,
                    $observaciones,
                    $proxima_cita
                );

                if ($stmt->execute()) {
                    $mensaje = "Consulta médica registrada correctamente.";
                } else {
                    $error = "No se pudo guardar la consulta: " . $stmt->error;
                }

                $stmt->close();

            } else {
                $error = "Error al preparar la consulta: " . $conexion->error;
            }
        }

        $verificar->close();
    }

    $pacientes = $conexion->query(
        "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registrar consulta médica - Docto-vital</title>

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
    max-width: 1000px;
    margin: 0 auto 0 280px;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}

h1 {
    color: #087f8c;
}

h2 {
    color: #087f8c;
    border-bottom: 1px solid #ddd;
    padding-bottom: 8px;
    margin-top: 30px;
}

.grupo {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

label {
    font-weight: bold;
}

input, select, textarea {
    padding: 11px;
    border: 1px solid #ccd5df;
    border-radius: 6px;
    font-size: 15px;
    width: 100%;
}

textarea {
    min-height: 85px;
    resize: vertical;
}

.completo {
    grid-column: 1 / -1;
}

button {
    background: #087f8c;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
    margin-top: 25px;
}

button:hover {
    background: #06636d;
}

.mensaje {
    background: #d8f5e7;
    padding: 12px;
    border-radius: 6px;
    color: #17613d;
}

.error {
    background: #ffe1e1;
    padding: 12px;
    border-radius: 6px;
    color: #a00000;
}

.volver {
    display: inline-block;
    margin-bottom: 20px;
    color: #087f8c;
}

@media(max-width: 850px) {
    .menu {
        position: relative;
        width: 100%;
        height: auto;
    }

    .contenedor {
        margin: 20px auto;
        width: 100%;
    }
}

@media(max-width:650px) {
    .grupo {
        grid-template-columns: 1fr;
    }

    .contenedor {
        padding: 18px;
    }

    .completo {
        grid-column: auto;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<div class="contenedor">

<a class="volver" href="bienvenida.php">← Volver al menú</a>

<h1>Registrar consulta médica</h1>
<p>Completa la información de la consulta del paciente.</p>

<?php if ($mensaje): ?>
    <p class="mensaje"><?= htmlspecialchars($mensaje) ?></p>
<?php endif; ?>

<?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">

<h2>1. Información del paciente</h2>

<div class="grupo">
    <div class="campo completo">
        <label>Seleccionar paciente *</label>

        <select name="id_paciente" required>
            <option value="">Selecciona un paciente</option>

            <?php if ($pacientes): ?>
                <?php while ($p = $pacientes->fetch_assoc()): ?>
                    <option value="<?= (int)$p['ID'] ?>"
                        <?= isset($_POST["id_paciente"]) && (int)$_POST["id_paciente"] === (int)$p["ID"] ? "selected" : "" ?>>
                        Paciente #<?= (int)$p['ID'] ?> -
                        Edad: <?= (int)$p['Edad'] ?> -
                        Sexo: <?= htmlspecialchars($p['Sexo']) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
    </div>

    <div class="campo">
        <label>Fecha y hora</label>
        <input type="datetime-local" name="fecha_consulta"
               value="<?= htmlspecialchars($_POST['fecha_consulta'] ?? date('Y-m-d\TH:i')) ?>">
    </div>

    <div class="campo">
        <label>Doctor</label>
        <input type="text"
               value="<?= htmlspecialchars($_SESSION['usuario'] ?? 'Doctor') ?>"
               disabled>
    </div>
</div>

<h2>2. Motivo y síntomas</h2>

<div class="grupo">
    <div class="campo completo">
        <label>Motivo de consulta</label>
        <textarea name="motivo_consulta"><?= htmlspecialchars($_POST['motivo_consulta'] ?? '') ?></textarea>
    </div>

    <div class="campo completo">
        <label>Síntomas</label>
        <textarea name="sintomas"><?= htmlspecialchars($_POST['sintomas'] ?? '') ?></textarea>
    </div>
</div>

<h2>3. Signos vitales y mediciones</h2>

<div class="grupo">
    <div class="campo">
        <label>Presión arterial</label>
        <input type="text" name="presion_arterial" placeholder="Ej. 120/80"
               value="<?= htmlspecialchars($_POST['presion_arterial'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Temperatura (°C)</label>
        <input type="number" step="0.1" name="temperatura"
               value="<?= htmlspecialchars($_POST['temperatura'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Frecuencia cardíaca</label>
        <input type="number" name="frecuencia_cardiaca"
               value="<?= htmlspecialchars($_POST['frecuencia_cardiaca'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Frecuencia respiratoria</label>
        <input type="number" name="frecuencia_respiratoria"
               value="<?= htmlspecialchars($_POST['frecuencia_respiratoria'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Peso (kg)</label>
        <input type="number" step="0.01" name="peso"
               value="<?= htmlspecialchars($_POST['peso'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Talla (metros)</label>
        <input type="number" step="0.01" name="talla"
               value="<?= htmlspecialchars($_POST['talla'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Glucosa (mg/dL)</label>
        <input type="number" name="glucosa"
               value="<?= htmlspecialchars($_POST['glucosa'] ?? '') ?>">
    </div>

    <div class="campo">
        <label>Hemoglobina glucosilada (%)</label>
        <input type="number" step="0.01" name="hemoglobina_glucosilada"
               value="<?= htmlspecialchars($_POST['hemoglobina_glucosilada'] ?? '') ?>">
    </div>
</div>

<h2>4. Evaluación médica</h2>

<div class="grupo">
    <div class="campo completo">
        <label>Exploración física</label>
        <textarea name="exploracion_fisica"><?= htmlspecialchars($_POST['exploracion_fisica'] ?? '') ?></textarea>
    </div>

    <div class="campo completo">
        <label>Diagnóstico</label>
        <textarea name="diagnostico"><?= htmlspecialchars($_POST['diagnostico'] ?? '') ?></textarea>
    </div>

    <div class="campo completo">
        <label>Tratamiento</label>
        <textarea name="tratamiento"><?= htmlspecialchars($_POST['tratamiento'] ?? '') ?></textarea>
    </div>

    <div class="campo completo">
        <label>Medicamentos</label>
        <textarea name="medicamentos"><?= htmlspecialchars($_POST['medicamentos'] ?? '') ?></textarea>
    </div>

    <div class="campo completo">
        <label>Observaciones</label>
        <textarea name="observaciones"><?= htmlspecialchars($_POST['observaciones'] ?? '') ?></textarea>
    </div>

    <div class="campo">
        <label>Próxima cita</label>
        <input type="date" name="proxima_cita"
               value="<?= htmlspecialchars($_POST['proxima_cita'] ?? '') ?>">
    </div>
</div>

<button type="submit">Guardar consulta médica</button>

</form>
</div>

</body>
</html>
