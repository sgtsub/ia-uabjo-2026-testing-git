
<?php
include("proteger.php");
include("conexion.php");

// =====================================
// ESTADISTICAS GENERALES
// =====================================

$sqlEstadisticas = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN Resultado_IA = 'Si' THEN 1 ELSE 0 END) AS positivos,
        SUM(CASE WHEN Resultado_IA = 'No' THEN 1 ELSE 0 END) AS negativos,
        SUM(CASE
            WHEN Resultado_IA IS NULL
            OR Resultado_IA NOT IN ('Si', 'No')
            THEN 1 ELSE 0
        END) AS pendientes
    FROM pacientes
";

$consultaEstadisticas = $conexion->query($sqlEstadisticas);

if (!$consultaEstadisticas) {
    die("Error al obtener estadísticas: " . $conexion->error);
}

$estadisticas = $consultaEstadisticas->fetch_assoc();

$total = (int)$estadisticas["total"];
$positivos = (int)$estadisticas["positivos"];
$negativos = (int)$estadisticas["negativos"];
$pendientes = (int)$estadisticas["pendientes"];

// =====================================
// ESTADISTICAS POR EDAD
// =====================================

$sqlEdades = "
    SELECT
        SUM(CASE WHEN Edad < 30 THEN 1 ELSE 0 END) AS grupo1,
        SUM(CASE WHEN Edad BETWEEN 30 AND 44 THEN 1 ELSE 0 END) AS grupo2,
        SUM(CASE WHEN Edad BETWEEN 45 AND 59 THEN 1 ELSE 0 END) AS grupo3,
        SUM(CASE WHEN Edad >= 60 THEN 1 ELSE 0 END) AS grupo4
    FROM pacientes
";

$consultaEdades = $conexion->query($sqlEdades);

if (!$consultaEdades) {
    die("Error al obtener edades: " . $conexion->error);
}

$edades = $consultaEdades->fetch_assoc();

$grupo1 = (int)$edades["grupo1"];
$grupo2 = (int)$edades["grupo2"];
$grupo3 = (int)$edades["grupo3"];
$grupo4 = (int)$edades["grupo4"];

// =====================================
// BUSCAR PACIENTES POR ID
// =====================================

$busqueda = "";
$resultado = false;
$consultaBusqueda = null;

if (isset($_GET["buscar"]) && $_GET["buscar"] !== "") {

    $busqueda = trim($_GET["buscar"]);

    if (ctype_digit($busqueda) && (int)$busqueda > 0) {

        $idBusqueda = (int)$busqueda;

        $consultaBusqueda = $conexion->prepare(
            "SELECT ID, Edad, Sexo, Embarazos, Glucosa,
            Presion_Arterial, Grosor_Piel, Insulina, IMC,
            Antecedentes_Familiares, Actividad_Fisica,
            Diabetes, Resultado_IA
            FROM pacientes
            WHERE ID = ?"
        );

        if (!$consultaBusqueda) {
            die("Error al preparar la búsqueda: " . $conexion->error);
        }

        $consultaBusqueda->bind_param("i", $idBusqueda);
        $consultaBusqueda->execute();

        $resultado = $consultaBusqueda->get_result();

    } else {

        $resultado = false;
    }

} else {

    $resultado = $conexion->query(
        "SELECT ID, Edad, Sexo, Embarazos, Glucosa,
        Presion_Arterial, Grosor_Piel, Insulina, IMC,
        Antecedentes_Familiares, Actividad_Fisica,
        Diabetes, Resultado_IA
        FROM pacientes
        ORDER BY ID ASC"
    );

    if (!$resultado) {
        die("Error al consultar pacientes: " . $conexion->error);
    }
}

// =====================================
// FUNCIONES AUXILIARES
// =====================================

function mostrar($valor) {
    if ($valor === null || $valor === "") {
        return "No registrado";
    }

    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function porcentaje($cantidad, $total) {
    if ($total <= 0) {
        return 0;
    }

    return round(($cantidad / $total) * 100, 1);
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Expedientes clínicos | Docto-vital</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7fa;
    color: #263746;
}

/* MENU LATERAL */

.menu {
    width: 260px;
    height: 100vh;
    background: #153c50;
    position: fixed;
    left: 0;
    top: 0;
    padding: 22px 15px;
    color: white;
    overflow-y: auto;
    z-index: 100;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    padding: 12px;
    margin-bottom: 25px;
}

.logo span {
    color: #65d6c2;
}

.menu h4 {
    color: #91b5c3;
    font-size: 11px;
    margin: 23px 10px 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #e5eff3;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 4px;
    font-size: 13px;
}

.menu a:hover,
.menu a.activo {
    background: #286078;
    color: white;
}

.menu a.activo {
    border-left: 3px solid #65d6c2;
}

.menu .salir {
    margin-top: 25px;
    background: #8d3941;
    justify-content: center;
}

/* CONTENIDO */

.contenido {
    margin-left: 260px;
    padding: 30px;
}

.encabezado {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.encabezado h1 {
    margin: 0;
    color: #173e52;
    font-size: 27px;
}

.encabezado p {
    color: #71808c;
    margin: 7px 0 0;
    font-size: 14px;
}

.seccion-titulo {
    color: #173e52;
    font-size: 19px;
    margin: 30px 0 17px;
}

/* BOTONES */

.boton {
    display: inline-block;
    background: #17627b;
    color: white;
    padding: 10px 15px;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
}

.boton:hover {
    background: #15546a;
}

/* TARJETAS */

.tarjetas {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 17px;
    margin: 20px 0;
}

.tarjeta {
    background: white;
    padding: 21px;
    border-radius: 11px;
    border: 1px solid #e4eaf0;
}

.tarjeta h3 {
    font-size: 13px;
    color: #71808c;
    font-weight: normal;
    margin-top: 0;
}

.numero {
    font-size: 30px;
    font-weight: bold;
    color: #17627b;
}

.positivos {
    color: #c0392b;
}

.negativos {
    color: #238b57;
}

.pendientes {
    color: #b7791f;
}

/* GRAFICAS */

.graficas {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin: 20px 0;
}

.grafica {
    background: white;
    padding: 22px;
    border-radius: 11px;
    border: 1px solid #e4eaf0;
}

.grafica h3 {
    color: #20566d;
    font-size: 16px;
}

.barra-fondo {
    background: #e6edf0;
    height: 18px;
    border-radius: 10px;
    overflow: hidden;
    margin: 8px 0 15px;
}

.barra {
    height: 18px;
    border-radius: 10px;
}

.roja {
    background: #d9534f;
}

.verde {
    background: #38a169;
}

.amarilla {
    background: #d69e2e;
}

.azul {
    background: #3182ce;
}

/* AVISO */

.aviso {
    background: #fff4d6;
    padding: 15px;
    border-radius: 8px;
    margin-top: 20px;
    font-size: 13px;
    line-height: 1.6;
}

/* BUSCADOR */

.buscar {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin: 20px 0;
    border: 1px solid #e4eaf0;
}

.buscar form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}

input {
    padding: 11px;
    border: 1px solid #ccd6dc;
    border-radius: 6px;
    min-width: 180px;
}

button {
    padding: 11px 16px;
    background: #17627b;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #15546a;
}

/* TABLA */

.tabla-contenedor {
    overflow-x: auto;
    background: white;
    border-radius: 10px;
    margin-top: 15px;
    border: 1px solid #e4eaf0;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1150px;
}

th {
    background: #153c50;
    color: white;
    padding: 13px;
    font-size: 12px;
}

td {
    padding: 11px;
    border-bottom: 1px solid #e4eaf0;
    text-align: center;
    font-size: 12px;
}

tr:hover {
    background: #f1f7f9;
}

.ver {
    color: #17627b;
    font-weight: bold;
    text-decoration: none;
}

.ver:hover {
    text-decoration: underline;
}

.pie {
    margin-top: 35px;
    padding: 20px;
    text-align: center;
    color: #8a969f;
    font-size: 12px;
}

/* RESPONSIVE */

@media (max-width: 750px) {

    .menu {
        position: relative;
        width: 100%;
        height: auto;
    }

    .contenido {
        margin-left: 0;
        padding: 18px;
    }

    .encabezado h1 {
        font-size: 22px;
    }
}

</style>

</head>

<body>

<!-- MENU COMPARTIDO Y ASISTENTE FLOTANTE -->

<?php require_once __DIR__ . "/menu.php"; ?>

<main class="contenido">

<header class="encabezado">

    <div>
        <h1>Expedientes clínicos</h1>
        <p>Administración y consulta de pacientes registrados</p>
    </div>

    <a class="boton" href="registro_paciente.php">
        + Registrar paciente
    </a>

</header>

<!-- RESUMEN -->

<h2 class="seccion-titulo">Resumen de pacientes</h2>

<section class="tarjetas">

    <div class="tarjeta">
        <h3>Total de pacientes</h3>
        <div class="numero"><?php echo $total; ?></div>
    </div>

    <div class="tarjeta">
        <h3>Clasificaciones positivas</h3>
        <div class="numero positivos"><?php echo $positivos; ?></div>
    </div>

    <div class="tarjeta">
        <h3>Clasificaciones negativas</h3>
        <div class="numero negativos"><?php echo $negativos; ?></div>
    </div>

    <div class="tarjeta">
        <h3>Evaluaciones pendientes</h3>
        <div class="numero pendientes"><?php echo $pendientes; ?></div>
    </div>

</section>

<!-- GRAFICAS -->

<h2 class="seccion-titulo">Gráficas estadísticas</h2>

<section class="graficas">

    <div class="grafica">

        <h3>Clasificaciones de IA</h3>

        <p>Positivas: <?php echo $positivos; ?></p>

        <div class="barra-fondo">
            <div class="barra roja"
                style="width: <?php echo porcentaje($positivos, $total); ?>%">
            </div>
        </div>

        <p>Negativas: <?php echo $negativos; ?></p>

        <div class="barra-fondo">
            <div class="barra verde"
                style="width: <?php echo porcentaje($negativos, $total); ?>%">
            </div>
        </div>

        <p>Pendientes: <?php echo $pendientes; ?></p>

        <div class="barra-fondo">
            <div class="barra amarilla"
                style="width: <?php echo porcentaje($pendientes, $total); ?>%">
            </div>
        </div>

        <small>Porcentajes calculados sobre el total de pacientes.</small>

    </div>

    <div class="grafica">

        <h3>Pacientes por edad</h3>

        <p>Menores de 30 años: <?php echo $grupo1; ?></p>

        <div class="barra-fondo">
            <div class="barra azul"
                style="width: <?php echo porcentaje($grupo1, $total); ?>%">
            </div>
        </div>

        <p>De 30 a 44 años: <?php echo $grupo2; ?></p>

        <div class="barra-fondo">
            <div class="barra azul"
                style="width: <?php echo porcentaje($grupo2, $total); ?>%">
            </div>
        </div>

        <p>De 45 a 59 años: <?php echo $grupo3; ?></p>

        <div class="barra-fondo">
            <div class="barra azul"
                style="width: <?php echo porcentaje($grupo3, $total); ?>%">
            </div>
        </div>

        <p>60 años o más: <?php echo $grupo4; ?></p>

        <div class="barra-fondo">
            <div class="barra azul"
                style="width: <?php echo porcentaje($grupo4, $total); ?>%">
            </div>
        </div>

    </div>

</section>

<!-- AVISO -->

<div class="aviso">

    <strong>Importante:</strong>
    Las clasificaciones positivas y negativas son resultados
    experimentales del modelo de inteligencia artificial.
    No representan diagnósticos médicos.

</div>

<!-- BUSCADOR -->

<h2 class="seccion-titulo">Directorio de pacientes</h2>

<div class="buscar">

    <form method="GET" action="pacientes.php">

        <label for="buscar">
            Buscar paciente por ID:
        </label>

        <input
            type="number"
            id="buscar"
            name="buscar"
            min="1"
            placeholder="Escribe el ID"
            value="<?php echo mostrar($busqueda); ?>"
        >

        <button type="submit">Buscar</button>

        <a class="boton" href="pacientes.php">
            Mostrar todos
        </a>

    </form>

</div>

<!-- TABLA -->

<div class="tabla-contenedor">

<table>

<thead>

<tr>
    <th>ID</th>
    <th>Edad</th>
    <th>Sexo</th>
    <th>Embarazos</th>
    <th>Glucosa</th>
    <th>Presión arterial</th>
    <th>Grosor de piel</th>
    <th>Insulina</th>
    <th>IMC</th>
    <th>Antecedentes</th>
    <th>Actividad física</th>
    <th>Diabetes (dataset)</th>
    <th>Resultado IA</th>
    <th>Expediente</th>
</tr>

</thead>

<tbody>

<?php if ($resultado && $resultado->num_rows > 0): ?>

    <?php while ($paciente = $resultado->fetch_assoc()): ?>

    <tr>

        <td><?php echo mostrar($paciente["ID"]); ?></td>
        <td><?php echo mostrar($paciente["Edad"]); ?></td>
        <td><?php echo mostrar($paciente["Sexo"]); ?></td>
        <td><?php echo mostrar($paciente["Embarazos"]); ?></td>
        <td><?php echo mostrar($paciente["Glucosa"]); ?></td>
        <td><?php echo mostrar($paciente["Presion_Arterial"]); ?></td>
        <td><?php echo mostrar($paciente["Grosor_Piel"]); ?></td>
        <td><?php echo mostrar($paciente["Insulina"]); ?></td>
        <td><?php echo mostrar($paciente["IMC"]); ?></td>
        <td><?php echo mostrar($paciente["Antecedentes_Familiares"]); ?></td>
        <td><?php echo mostrar($paciente["Actividad_Fisica"]); ?></td>
        <td><?php echo mostrar($paciente["Diabetes"]); ?></td>

        <td>
            <?php
            if ($paciente["Resultado_IA"] === "Si") {
                echo '<span class="positivos">Positivo</span>';
            } elseif ($paciente["Resultado_IA"] === "No") {
                echo '<span class="negativos">Negativo</span>';
            } else {
                echo '<span class="pendientes">Pendiente</span>';
            }
            ?>
        </td>

        <td>
            <a class="ver"
               href="resultado_paciente.php?id=<?php echo (int)$paciente["ID"]; ?>">
                Ver expediente
            </a>
        </td>

    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="14">No se encontraron pacientes.</td>
    </tr>

<?php endif; ?>

</tbody>

</table>

</div>

<footer class="pie">
    Docto-vital | Sistema de apoyo para la gestión médica
</footer>

</main>

<?php
if ($consultaBusqueda instanceof mysqli_stmt) {
    $consultaBusqueda->close();
}

if ($resultado instanceof mysqli_result) {
    $resultado->free();
}

$conexion->close();
?>

</body>
</html>
