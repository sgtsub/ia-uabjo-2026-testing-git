
<?php
session_start();

require_once __DIR__ . "/proteger.php";
require_once __DIR__ . "/conexion.php";

date_default_timezone_set("America/Mexico_City");

function limpiar($dato) {
    return htmlspecialchars((string)$dato, ENT_QUOTES, "UTF-8");
}

$hoy = date("Y-m-d");
$limite = date("Y-m-d", strtotime("+7 days"));

$sql = "SELECT
            m.id_medicamento,
            m.id_paciente,
            m.nombre_medicamento,
            m.dosis,
            m.frecuencia,
            m.fecha_inicio,
            m.fecha_fin,
            m.estado,
            p.Edad,
            p.Sexo
        FROM medicamentos m
        INNER JOIN pacientes p ON m.id_paciente = p.ID
        WHERE m.estado = 'Activo'
        ORDER BY m.fecha_fin ASC";

$resultado = $conexion->query($sql);

$error = "";

$vencidos = [];
$proximos = [];
$sin_alerta = [];

if (!$resultado) {

    $error = "Error al consultar las alertas: " . $conexion->error;

} else {

    while ($fila = $resultado->fetch_assoc()) {

        if (empty($fila["fecha_fin"])) {

            $sin_alerta[] = $fila;

        } elseif ($fila["fecha_fin"] < $hoy) {

            $vencidos[] = $fila;

        } elseif ($fila["fecha_fin"] <= $limite) {

            $proximos[] = $fila;

        } else {

            $sin_alerta[] = $fila;
        }
    }

    $resultado->free();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Alertas de medicamentos - Docto-vital</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f2f6fa;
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
    color: #174b70;
}

.resumen {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin: 25px 0;
}

.tarjeta {
    flex: 1;
    min-width: 180px;
    padding: 20px;
    border-radius: 10px;
    background: white;
    box-shadow: 0 2px 8px #0001;
}

.numero {
    font-size: 30px;
    font-weight: bold;
    margin-top: 8px;
}

.rojo {
    color: #c62828;
}

.naranja {
    color: #e58a00;
}

.verde {
    color: #238443;
}

.seccion {
    margin-top: 30px;
    padding: 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 8px #0001;
}

.tabla {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    min-width: 650px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #eaf1f7;
}

.etiqueta {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 5px;
    font-weight: bold;
}

.etiqueta-roja {
    background: #ffdddd;
    color: #a00000;
}

.etiqueta-naranja {
    background: #fff0cc;
    color: #995c00;
}

.etiqueta-verde {
    background: #d9f5df;
    color: #176b2c;
}

.volver {
    display: inline-block;
    margin-top: 25px;
    padding: 12px 18px;
    background: #174b70;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.volver:hover {
    background: #103650;
}

.vacio {
    color: #667;
    padding: 12px 0;
}

.error {
    background: #ffe0e0;
    color: #a00000;
    padding: 12px;
    border-radius: 6px;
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

    .seccion {
        padding: 12px;
    }

    .tarjeta {
        min-width: 100%;
    }
}
</style>
</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<div class="contenedor">

<h1>Alertas de medicamentos</h1>

<p>
Revisión automática de los tratamientos activos de los pacientes.
</p>

<?php if ($error): ?>
    <p class="error"><?= limpiar($error) ?></p>
<?php endif; ?>

<div class="resumen">

    <div class="tarjeta">
        <div>Tratamientos vencidos</div>
        <div class="numero rojo">
            <?= count($vencidos) ?>
        </div>
    </div>

    <div class="tarjeta">
        <div>Próximos a terminar</div>
        <div class="numero naranja">
            <?= count($proximos) ?>
        </div>
        <small>Dentro de los próximos 7 días</small>
    </div>

    <div class="tarjeta">
        <div>Sin alerta</div>
        <div class="numero verde">
            <?= count($sin_alerta) ?>
        </div>
    </div>

</div>

<div class="seccion">

<h2 class="rojo">Tratamientos vencidos</h2>

<?php if (count($vencidos) > 0): ?>

<div class="tabla">
<table>

<thead>
<tr>
    <th>Paciente</th>
    <th>Medicamento</th>
    <th>Dosis</th>
    <th>Frecuencia</th>
    <th>Fecha de término</th>
</tr>
</thead>

<tbody>

<?php foreach ($vencidos as $fila): ?>

<tr>
    <td>ID: <?= limpiar($fila["id_paciente"]) ?></td>
    <td><?= limpiar($fila["nombre_medicamento"]) ?></td>
    <td><?= limpiar($fila["dosis"]) ?></td>
    <td><?= limpiar($fila["frecuencia"]) ?></td>
    <td>
        <span class="etiqueta etiqueta-roja">
            <?= limpiar($fila["fecha_fin"]) ?>
        </span>
    </td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>

<?php else: ?>

<p class="vacio">No hay tratamientos vencidos.</p>

<?php endif; ?>

</div>

<div class="seccion">

<h2 class="naranja">Próximos a terminar</h2>

<?php if (count($proximos) > 0): ?>

<div class="tabla">
<table>

<thead>
<tr>
    <th>Paciente</th>
    <th>Medicamento</th>
    <th>Dosis</th>
    <th>Frecuencia</th>
    <th>Fecha de término</th>
</tr>
</thead>

<tbody>

<?php foreach ($proximos as $fila): ?>

<tr>
    <td>ID: <?= limpiar($fila["id_paciente"]) ?></td>
    <td><?= limpiar($fila["nombre_medicamento"]) ?></td>
    <td><?= limpiar($fila["dosis"]) ?></td>
    <td><?= limpiar($fila["frecuencia"]) ?></td>
    <td>
        <span class="etiqueta etiqueta-naranja">
            <?= limpiar($fila["fecha_fin"]) ?>
        </span>
    </td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>

<?php else: ?>

<p class="vacio">No hay tratamientos próximos a terminar.</p>

<?php endif; ?>

</div>

<div class="seccion">

<h2 class="verde">Tratamientos sin alerta</h2>

<?php if (count($sin_alerta) > 0): ?>

<div class="tabla">
<table>

<thead>
<tr>
    <th>Paciente</th>
    <th>Medicamento</th>
    <th>Dosis</th>
    <th>Frecuencia</th>
    <th>Fecha de término</th>
</tr>
</thead>

<tbody>

<?php foreach ($sin_alerta as $fila): ?>

<tr>
    <td>ID: <?= limpiar($fila["id_paciente"]) ?></td>
    <td><?= limpiar($fila["nombre_medicamento"]) ?></td>
    <td><?= limpiar($fila["dosis"]) ?></td>
    <td><?= limpiar($fila["frecuencia"]) ?></td>
    <td>
        <?php
        echo !empty($fila["fecha_fin"])
            ? limpiar($fila["fecha_fin"])
            : "Sin fecha definida";
        ?>
    </td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>

<?php else: ?>

<p class="vacio">No hay tratamientos en esta categoría.</p>

<?php endif; ?>

</div>

<a href="bienvenida.php" class="volver">
    Volver al menú principal
</a>

</div>

</body>
</html>

<?php
$conexion->close();
?>
