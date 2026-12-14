
<?php
include("proteger.php");
include("conexion.php");

$mensaje = "";
$error = "";
$medicamento_editar = null;

// FUNCIÓN PARA MOSTRAR TEXTO DE FORMA SEGURA
function limpiar($valor) {
    return htmlspecialchars((string)($valor ?? ""), ENT_QUOTES, "UTF-8");
}

// PROCESAR ACCIONES
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";
    $id = intval($_POST["id_medicamento"] ?? 0);

    // FINALIZAR O SUSPENDER
    if ($accion === "cambiar_estado" && $id > 0) {

        $estado = $_POST["estado"] ?? "";

        if (in_array($estado, ["Finalizado", "Suspendido"], true)) {

            $stmt = $conexion->prepare(
                "UPDATE medicamentos SET estado = ? WHERE id_medicamento = ?"
            );

            $stmt->bind_param("si", $estado, $id);

            if ($stmt->execute() && $stmt->affected_rows >= 0) {
                $mensaje = "El estado del tratamiento fue actualizado.";
            } else {
                $error = "No se pudo actualizar el tratamiento.";
            }

            $stmt->close();

        } else {
            $error = "Estado no válido.";
        }
    }

    // REGISTRAR O ACTUALIZAR MEDICAMENTO
    elseif ($accion === "guardar" || $accion === "actualizar") {

        $id_paciente = intval($_POST["id_paciente"] ?? 0);
        $doctor = trim($_POST["doctor"] ?? "");
        $nombre = trim($_POST["nombre_medicamento"] ?? "");
        $dosis = trim($_POST["dosis"] ?? "");
        $frecuencia = trim($_POST["frecuencia"] ?? "");
        $via = trim($_POST["via_administracion"] ?? "");
        $fecha_inicio = $_POST["fecha_inicio"] ?? "";
        $fecha_fin = $_POST["fecha_fin"] ?? "";
        $indicaciones = trim($_POST["indicaciones"] ?? "");
        $observaciones = trim($_POST["observaciones"] ?? "");

        if (
            $id_paciente <= 0 ||
            $doctor === "" ||
            $nombre === "" ||
            $dosis === "" ||
            $frecuencia === "" ||
            $fecha_inicio === ""
        ) {
            $error = "Completa todos los campos obligatorios.";
        } elseif (
            !empty($fecha_fin) &&
            $fecha_fin < $fecha_inicio
        ) {
            $error = "La fecha de término no puede ser anterior a la fecha de inicio.";
        } else {

            // VERIFICAR QUE EXISTA EL PACIENTE
            $verificar = $conexion->prepare(
                "SELECT ID FROM pacientes WHERE ID = ?"
            );

            $verificar->bind_param("i", $id_paciente);
            $verificar->execute();

            $existe = $verificar->get_result()->num_rows > 0;
            $verificar->close();

            if (!$existe) {
                $error = "El paciente seleccionado no existe.";
            } else {

                if ($accion === "guardar") {

                    $sql = "INSERT INTO medicamentos
                    (
                        id_paciente,
                        doctor,
                        nombre_medicamento,
                        dosis,
                        frecuencia,
                        via_administracion,
                        fecha_inicio,
                        fecha_fin,
                        indicaciones,
                        observaciones
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), ?, ?)";

                    $stmt = $conexion->prepare($sql);

                    if ($stmt) {

                        $stmt->bind_param(
                            "isssssssss",
                            $id_paciente,
                            $doctor,
                            $nombre,
                            $dosis,
                            $frecuencia,
                            $via,
                            $fecha_inicio,
                            $fecha_fin,
                            $indicaciones,
                            $observaciones
                        );

                        if ($stmt->execute()) {
                            $mensaje = "Medicamento registrado correctamente.";
                        } else {
                            $error = "Error al registrar: " . $stmt->error;
                        }

                        $stmt->close();

                    } else {
                        $error = "Error al preparar el registro.";
                    }

                } elseif ($accion === "actualizar" && $id > 0) {

                    $sql = "UPDATE medicamentos SET
                        id_paciente = ?,
                        doctor = ?,
                        nombre_medicamento = ?,
                        dosis = ?,
                        frecuencia = ?,
                        via_administracion = ?,
                        fecha_inicio = ?,
                        fecha_fin = NULLIF(?, ''),
                        indicaciones = ?,
                        observaciones = ?
                        WHERE id_medicamento = ?";

                    $stmt = $conexion->prepare($sql);

                    if ($stmt) {

                        $stmt->bind_param(
                            "isssssssssi",
                            $id_paciente,
                            $doctor,
                            $nombre,
                            $dosis,
                            $frecuencia,
                            $via,
                            $fecha_inicio,
                            $fecha_fin,
                            $indicaciones,
                            $observaciones,
                            $id
                        );

                        if ($stmt->execute()) {
                            $mensaje = "Tratamiento actualizado correctamente.";
                        } else {
                            $error = "Error al actualizar: " . $stmt->error;
                        }

                        $stmt->close();

                    } else {
                        $error = "Error al preparar la actualización.";
                    }
                }
            }
        }
    }
}

// CONSULTAR MEDICAMENTO PARA EDITAR
if (isset($_GET["editar"])) {

    $id_editar = intval($_GET["editar"]);

    if ($id_editar > 0) {

        $stmt = $conexion->prepare(
            "SELECT * FROM medicamentos WHERE id_medicamento = ?"
        );

        $stmt->bind_param("i", $id_editar);
        $stmt->execute();

        $resultado_editar = $stmt->get_result();

        if ($resultado_editar->num_rows > 0) {
            $medicamento_editar = $resultado_editar->fetch_assoc();
        }

        $stmt->close();
    }
}

// CONSULTAR PACIENTES
$pacientes = $conexion->query(
    "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
);

// CONSULTAR HISTORIAL
$historial = $conexion->query(
    "SELECT m.*, p.ID AS paciente
     FROM medicamentos m
     INNER JOIN pacientes p ON m.id_paciente = p.ID
     ORDER BY m.fecha_registro DESC"
);
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Medicamentos y tratamientos - Docto-vital</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f5f9;
    margin: 0;
    padding: 25px;
    padding-left: 290px;
    color: #263445;
}

.contenedor {
    max-width: 1200px;
    margin: auto;
}

h1 {
    color: #087f8c;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

.formulario {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.campo {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.campo.completo {
    grid-column: 1 / -1;
}

label {
    font-weight: bold;
}

input, select, textarea {
    padding: 11px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 14px;
    width: 100%;
}

textarea {
    resize: vertical;
    min-height: 80px;
}

button {
    background: #087f8c;
    color: white;
    padding: 10px 14px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 13px;
    margin: 2px;
}

button:hover {
    opacity: 0.85;
}

.boton-finalizar {
    background: #16834a;
}

.boton-suspender {
    background: #b45309;
}

.boton-editar {
    background: #2563a6;
}

.boton-cancelar {
    background: #64748b;
}

.mensaje {
    background: #dcfce7;
    color: #166534;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
}

th {
    background: #e0f2f1;
    color: #075b63;
}

.estado {
    font-weight: bold;
}

.estado-activo {
    color: #16834a;
}

.estado-finalizado {
    color: #2563a6;
}

.estado-suspendido {
    color: #b45309;
}

.volver {
    display: inline-block;
    margin-bottom: 20px;
    color: #087f8c;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width: 850px) {

    body {
        padding: 15px;
        padding-left: 15px;
    }

    .formulario {
        grid-template-columns: 1fr;
    }

    .campo.completo {
        grid-column: auto;
    }
}

</style>

</head>

<body>

<?php
// Cargar el menú lateral.
// menu.php incluye el asistente flotante.
require_once __DIR__ . "/menu.php";
?>

<div class="contenedor">

<a class="volver" href="bienvenida.php">
    ← Volver al panel principal
</a>

<h1>Control de medicamentos y tratamientos</h1>

<p>
Registro, edición y seguimiento de los medicamentos indicados
a los pacientes.
</p>

<div class="panel">

<?php if ($medicamento_editar): ?>
    <h2>Editar medicamento</h2>
<?php else: ?>
    <h2>Registrar medicamento</h2>
<?php endif; ?>

<?php if ($mensaje): ?>
    <div class="mensaje">
        <?= limpiar($mensaje) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="error">
        <?= limpiar($error) ?>
    </div>
<?php endif; ?>

<form method="POST" class="formulario">

<input type="hidden" name="accion"
value="<?= $medicamento_editar ? 'actualizar' : 'guardar' ?>">

<?php if ($medicamento_editar): ?>
<input type="hidden" name="id_medicamento"
value="<?= (int)$medicamento_editar['id_medicamento'] ?>">
<?php endif; ?>

<div class="campo">

<label>Paciente *</label>

<select name="id_paciente" required>

<option value="">Seleccionar paciente</option>

<?php if ($pacientes): ?>

<?php while ($p = $pacientes->fetch_assoc()): ?>

<option
value="<?= (int)$p['ID'] ?>"
<?= (
    $medicamento_editar &&
    $medicamento_editar['id_paciente'] == $p['ID']
) ? 'selected' : '' ?>>

Paciente #<?= (int)$p['ID'] ?>
- Edad: <?= limpiar($p['Edad']) ?>
- Sexo: <?= limpiar($p['Sexo']) ?>

</option>

<?php endwhile; ?>

<?php endif; ?>

</select>

</div>

<div class="campo">

<label>Nombre del médico *</label>

<input
type="text"
name="doctor"
required
value="<?= limpiar(
    $medicamento_editar['doctor'] ??
    ($_SESSION['usuario'] ?? '')
) ?>">

</div>

<div class="campo">

<label>Nombre del medicamento *</label>

<input
type="text"
name="nombre_medicamento"
placeholder="Ej. Metformina"
required
value="<?= limpiar($medicamento_editar['nombre_medicamento'] ?? '') ?>">

</div>

<div class="campo">

<label>Dosis *</label>

<input
type="text"
name="dosis"
placeholder="Ej. 500 mg"
required
value="<?= limpiar($medicamento_editar['dosis'] ?? '') ?>">

</div>

<div class="campo">

<label>Frecuencia *</label>

<select name="frecuencia" required>

<option value="">Seleccionar frecuencia</option>

<?php
$frecuencias = [
    "Cada 4 horas",
    "Cada 6 horas",
    "Cada 8 horas",
    "Cada 12 horas",
    "Cada 24 horas",
    "Una vez al día",
    "Dos veces al día",
    "Según indicación médica"
];

$frecuencia_actual = $medicamento_editar['frecuencia'] ?? '';

foreach ($frecuencias as $frecuencia_opcion):
?>

<option
value="<?= limpiar($frecuencia_opcion) ?>"
<?= $frecuencia_actual === $frecuencia_opcion ? 'selected' : '' ?>>

<?= limpiar($frecuencia_opcion) ?>

</option>

<?php endforeach; ?>

</select>

</div>

<div class="campo">

<label>Vía de administración</label>

<select name="via_administracion">

<?php
$vias = [
    "",
    "Oral",
    "Subcutánea",
    "Intramuscular",
    "Intravenosa",
    "Tópica",
    "Otra"
];

$via_actual = $medicamento_editar['via_administracion'] ?? '';

foreach ($vias as $via_opcion):
?>

<option
value="<?= limpiar($via_opcion) ?>"
<?= $via_actual === $via_opcion ? 'selected' : '' ?>>

<?= $via_opcion === "" ? "Seleccionar vía" : limpiar($via_opcion) ?>

</option>

<?php endforeach; ?>

</select>

</div>

<div class="campo">

<label>Fecha de inicio *</label>

<input
type="date"
name="fecha_inicio"
required
value="<?= limpiar($medicamento_editar['fecha_inicio'] ?? '') ?>">

</div>

<div class="campo">

<label>Fecha de término</label>

<input
type="date"
name="fecha_fin"
value="<?= limpiar($medicamento_editar['fecha_fin'] ?? '') ?>">

</div>

<div class="campo completo">

<label>Indicaciones</label>

<textarea
name="indicaciones"
placeholder="Escribir las indicaciones del médico"><?= limpiar($medicamento_editar['indicaciones'] ?? '') ?></textarea>

</div>

<div class="campo completo">

<label>Observaciones</label>

<textarea
name="observaciones"
placeholder="Observaciones adicionales"><?= limpiar($medicamento_editar['observaciones'] ?? '') ?></textarea>

</div>

<div class="campo completo">

<button type="submit">
<?= $medicamento_editar ? 'Actualizar medicamento' : 'Guardar medicamento' ?>
</button>

<?php if ($medicamento_editar): ?>

<a href="medicamentos.php">
<button type="button" class="boton-cancelar">
Cancelar edición
</button>
</a>

<?php endif; ?>

</div>

</form>

</div>

<div class="panel">

<h2>Historial de medicamentos</h2>

<div class="tabla-contenedor">

<table>

<thead>

<tr>
<th>Paciente</th>
<th>Medicamento</th>
<th>Dosis</th>
<th>Frecuencia</th>
<th>Vía</th>
<th>Inicio</th>
<th>Término</th>
<th>Estado</th>
<th>Acciones</th>
</tr>

</thead>

<tbody>

<?php if ($historial && $historial->num_rows > 0): ?>

<?php while ($m = $historial->fetch_assoc()): ?>

<tr>

<td>#<?= (int)$m['paciente'] ?></td>

<td><?= limpiar($m['nombre_medicamento']) ?></td>

<td><?= limpiar($m['dosis']) ?></td>

<td><?= limpiar($m['frecuencia']) ?></td>

<td><?= limpiar($m['via_administracion']) ?></td>

<td><?= limpiar($m['fecha_inicio']) ?></td>

<td><?= limpiar($m['fecha_fin'] ?: 'Sin fecha') ?></td>

<td class="estado estado-<?= strtolower(limpiar($m['estado'])) ?>">
<?= limpiar($m['estado']) ?>
</td>

<td>

<a href="medicamentos.php?editar=<?= (int)$m['id_medicamento'] ?>">
<button type="button" class="boton-editar">
Editar
</button>
</a>

<?php if ($m['estado'] === 'Activo'): ?>

<form method="POST" style="display:inline;">

<input type="hidden" name="accion" value="cambiar_estado">

<input type="hidden" name="id_medicamento"
value="<?= (int)$m['id_medicamento'] ?>">

<input type="hidden" name="estado" value="Finalizado">

<button
type="submit"
class="boton-finalizar"
onclick="return confirm('¿Deseas finalizar este tratamiento?');">
Finalizar
</button>

</form>

<form method="POST" style="display:inline;">

<input type="hidden" name="accion" value="cambiar_estado">

<input type="hidden" name="id_medicamento"
value="<?= (int)$m['id_medicamento'] ?>">

<input type="hidden" name="estado" value="Suspendido">

<button
type="submit"
class="boton-suspender"
onclick="return confirm('¿Deseas suspender este tratamiento?');">
Suspender
</button>

</form>

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="9">
Todavía no hay medicamentos registrados.
</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</div>

</body>
</html>
