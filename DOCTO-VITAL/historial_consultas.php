
<?php
session_start();

require_once __DIR__ . "/proteger.php";
require_once __DIR__ . "/conexion.php";

$paciente = null;
$consultas = null;
$error = "";
$id_paciente = isset($_GET["id"]) ? intval($_GET["id"]) : 0;

// Obtener lista de pacientes
$lista_pacientes = $conexion->query(
    "SELECT ID, Edad, Sexo FROM pacientes ORDER BY ID DESC"
);

if (!$lista_pacientes) {
    $error = "No se pudo obtener la lista de pacientes: " . $conexion->error;
}

// Si se seleccionó un paciente
if ($id_paciente > 0) {

    // Buscar información del paciente
    $stmt = $conexion->prepare(
        "SELECT ID, Edad, Sexo, Glucosa, IMC
         FROM pacientes
         WHERE ID = ?"
    );

    if ($stmt) {

        $stmt->bind_param("i", $id_paciente);
        $stmt->execute();

        $resultado_paciente = $stmt->get_result();
        $paciente = $resultado_paciente->fetch_assoc();

        $stmt->close();

        if ($paciente) {

            // Buscar todas las consultas del paciente
            $stmt = $conexion->prepare(
                "SELECT *
                 FROM consultas_medicas
                 WHERE id_paciente = ?
                 ORDER BY fecha_consulta DESC"
            );

            if ($stmt) {
                $stmt->bind_param("i", $id_paciente);
                $stmt->execute();

                $consultas = $stmt->get_result();
                $stmt->close();

            } else {
                $error = "No se pudo preparar el historial: " . $conexion->error;
            }

        } else {
            $error = "No se encontró el paciente seleccionado.";
        }

    } else {
        $error = "Error al buscar el paciente: " . $conexion->error;
    }
}

function mostrar($valor) {
    if ($valor === null || $valor === "") {
        return "No registrado";
    }

    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Historial de consultas - Docto-vital</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #f3f6fa;
    color: #263746;
    font-family: Arial, sans-serif;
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

.encabezado {
    background: #17475e;
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 22px;
}

.encabezado h1 {
    margin-top: 0;
}

.encabezado p {
    margin-bottom: 0;
    color: #dcecf0;
}

.volver {
    display: inline-block;
    color: #087f8c;
    margin-bottom: 18px;
    text-decoration: none;
    font-weight: bold;
}

.tarjeta {
    background: white;
    padding: 22px;
    border-radius: 10px;
    border: 1px solid #e3e9ee;
    margin-bottom: 20px;
}

h2 {
    color: #17627b;
    font-size: 20px;
}

select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5df;
    border-radius: 6px;
    font-size: 15px;
    margin-top: 8px;
}

button {
    background: #087f8c;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 12px;
    font-size: 15px;
}

button:hover {
    background: #06636d;
}

.datos {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

.dato {
    background: #f3f8fa;
    padding: 15px;
    border-radius: 7px;
}

.dato strong {
    display: block;
    color: #17627b;
    margin-bottom: 7px;
}

.consulta {
    background: white;
    padding: 22px;
    border-radius: 10px;
    border: 1px solid #e3e9ee;
    margin-bottom: 18px;
}

.consulta h3 {
    color: #17627b;
    margin-top: 0;
}

.fecha {
    color: #71808c;
    font-size: 13px;
    margin-bottom: 18px;
}

.detalle {
    margin-bottom: 15px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.detalle strong {
    color: #20566d;
}

.vacio {
    background: #fff3d8;
    color: #8a6722;
    padding: 15px;
    border-radius: 7px;
}

.error {
    background: #ffe1e1;
    color: #a00000;
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
}

@media(max-width: 850px) {
    .menu {
        position: relative;
        width: 100%;
        height: auto;
    }

    .contenedor {
        margin: 20px auto;
    }
}

@media(max-width: 600px) {
    body {
        padding: 12px;
    }

    .tarjeta,
    .consulta {
        padding: 16px;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<div class="contenedor">

<a class="volver" href="bienvenida.php">← Volver al panel médico</a>

<header class="encabezado">
    <h1>Historial de consultas médicas</h1>
    <p>Consulta las atenciones médicas registradas de cada paciente.</p>
</header>

<section class="tarjeta">

    <h2>Seleccionar paciente</h2>

    <form method="GET" action="historial_consultas.php">

        <select name="id" required>
            <option value="">Selecciona un paciente</option>

            <?php if ($lista_pacientes): ?>

                <?php while ($p = $lista_pacientes->fetch_assoc()): ?>

                    <option
                        value="<?= (int)$p["ID"] ?>"
                        <?= ($id_paciente === (int)$p["ID"]) ? "selected" : "" ?>
                    >
                        Paciente #<?= (int)$p["ID"] ?> -
                        Edad: <?= (int)$p["Edad"] ?> -
                        Sexo: <?= mostrar($p["Sexo"]) ?>
                    </option>

                <?php endwhile; ?>

            <?php endif; ?>

        </select>

        <button type="submit">Consultar historial</button>

    </form>

</section>

<?php if ($error): ?>

    <div class="error">
        <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
    </div>

<?php endif; ?>

<?php if ($paciente): ?>

    <section class="tarjeta">

        <h2>Información del paciente</h2>

        <div class="datos">

            <div class="dato">
                <strong>Número de paciente</strong>
                #<?= (int)$paciente["ID"] ?>
            </div>

            <div class="dato">
                <strong>Edad</strong>
                <?= mostrar($paciente["Edad"]) ?> años
            </div>

            <div class="dato">
                <strong>Sexo</strong>
                <?= mostrar($paciente["Sexo"]) ?>
            </div>

            <div class="dato">
                <strong>Glucosa registrada</strong>
                <?= mostrar($paciente["Glucosa"]) ?>
            </div>

            <div class="dato">
                <strong>IMC registrado</strong>
                <?= mostrar($paciente["IMC"]) ?>
            </div>

        </div>

    </section>

    <h2>Consultas anteriores</h2>

    <?php if ($consultas && $consultas->num_rows > 0): ?>

        <?php while ($c = $consultas->fetch_assoc()): ?>

            <article class="consulta">

                <h3>Consulta médica #<?= mostrar($c["id_consulta"]) ?></h3>

                <div class="fecha">
                    Fecha: <?= mostrar($c["fecha_consulta"]) ?>
                    | Doctor: <?= mostrar($c["doctor"]) ?>
                </div>

                <div class="detalle">
                    <strong>Motivo de consulta:</strong><br>
                    <?= nl2br(mostrar($c["motivo_consulta"])) ?>
                </div>

                <div class="detalle">
                    <strong>Síntomas:</strong><br>
                    <?= nl2br(mostrar($c["sintomas"])) ?>
                </div>

                <div class="detalle">
                    <strong>Signos vitales y mediciones:</strong><br>
                    Presión arterial: <?= mostrar($c["presion_arterial"]) ?><br>
                    Temperatura: <?= mostrar($c["temperatura"]) ?> °C<br>
                    Frecuencia cardíaca: <?= mostrar($c["frecuencia_cardiaca"]) ?><br>
                    Frecuencia respiratoria: <?= mostrar($c["frecuencia_respiratoria"]) ?><br>
                    Peso: <?= mostrar($c["peso"]) ?> kg<br>
                    Talla: <?= mostrar($c["talla"]) ?> m<br>
                    Glucosa: <?= mostrar($c["glucosa"]) ?> mg/dL<br>
                    Hemoglobina glucosilada: <?= mostrar($c["hemoglobina_glucosilada"]) ?> %
                </div>

                <div class="detalle">
                    <strong>Exploración física:</strong><br>
                    <?= nl2br(mostrar($c["exploracion_fisica"])) ?>
                </div>

                <div class="detalle">
                    <strong>Diagnóstico:</strong><br>
                    <?= nl2br(mostrar($c["diagnostico"])) ?>
                </div>

                <div class="detalle">
                    <strong>Tratamiento:</strong><br>
                    <?= nl2br(mostrar($c["tratamiento"])) ?>
                </div>

                <div class="detalle">
                    <strong>Medicamentos:</strong><br>
                    <?= nl2br(mostrar($c["medicamentos"])) ?>
                </div>

                <div class="detalle">
                    <strong>Observaciones:</strong><br>
                    <?= nl2br(mostrar($c["observaciones"])) ?>
                </div>

                <div class="detalle">
                    <strong>Próxima cita:</strong>
                    <?= mostrar($c["proxima_cita"]) ?>
                </div>

            </article>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="vacio">
            Este paciente todavía no tiene consultas médicas registradas.
        </div>

    <?php endif; ?>

<?php endif; ?>

</div>

</body>
</html>

<?php
$conexion->close();
?>
