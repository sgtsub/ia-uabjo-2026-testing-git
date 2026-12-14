
<?php
include("proteger.php");
include("conexion.php");

// Nombre del doctor
$doctor = htmlspecialchars(
    $_SESSION["usuario"],
    ENT_QUOTES,
    "UTF-8"
);

// Obtener estadísticas
function obtenerTotal($conexion, $consulta) {
    $resultado = $conexion->query($consulta);

    if ($resultado) {
        $fila = $resultado->fetch_assoc();
        return (int)$fila["total"];
    }

    return null;
}

$total_pacientes = obtenerTotal(
    $conexion,
    "SELECT COUNT(*) AS total FROM pacientes"
);

$total_consultas = obtenerTotal(
    $conexion,
    "SELECT COUNT(*) AS total FROM consultas_medicas"
);

$total_estudios = obtenerTotal(
    $conexion,
    "SELECT COUNT(*) AS total FROM estudios_laboratorio"
);

$total_medicamentos = obtenerTotal(
    $conexion,
    "SELECT COUNT(*) AS total FROM medicamentos WHERE estado = 'Activo'"
);

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Panel Médico | Docto-vital</title>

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
    letter-spacing: 0.5px;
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
    transition: 0.2s;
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

.doctor {
    background: white;
    padding: 13px 18px;
    border-radius: 9px;
    border: 1px solid #e3e9ee;
    font-size: 13px;
}

/* BIENVENIDA */

.bienvenida {
    background: linear-gradient(120deg, #17475e, #247b8b);
    color: white;
    padding: 30px;
    border-radius: 13px;
    margin-bottom: 28px;
}

.bienvenida h2 {
    margin: 0 0 12px;
    font-size: 24px;
}

.bienvenida p {
    color: #e0edf1;
    margin: 0;
    line-height: 1.6;
    font-size: 14px;
}

/* ESTADISTICAS */

.seccion-titulo {
    color: #173e52;
    font-size: 19px;
    margin: 30px 0 17px;
}

.estadisticas {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 17px;
}

.tarjeta {
    background: white;
    padding: 21px;
    border-radius: 11px;
    border: 1px solid #e4eaf0;
    box-shadow: 0 2px 7px rgba(0,0,0,0.025);
}

.tarjeta .icono {
    font-size: 23px;
    margin-bottom: 12px;
}

.tarjeta h3 {
    color: #71808c;
    font-size: 13px;
    font-weight: normal;
    margin: 0 0 10px;
}

.numero {
    font-size: 30px;
    font-weight: bold;
    color: #17627b;
}

.tarjeta p {
    color: #87939d;
    font-size: 12px;
    margin-bottom: 0;
}

/* MODULOS */

.modulos {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(225px, 1fr));
    gap: 17px;
}

.modulo {
    background: white;
    border: 1px solid #e4eaf0;
    border-radius: 11px;
    padding: 21px;
    transition: 0.2s;
}

.modulo:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 18px rgba(0,0,0,0.07);
}

.modulo .icono {
    font-size: 27px;
    margin-bottom: 10px;
}

.modulo h3 {
    color: #20566d;
    font-size: 16px;
    margin: 8px 0;
}

.modulo p {
    color: #697985;
    font-size: 13px;
    line-height: 1.6;
    min-height: 58px;
}

.modulo a {
    display: inline-block;
    background: #e6f3f5;
    color: #17627b;
    text-decoration: none;
    padding: 10px 13px;
    border-radius: 6px;
    font-weight: bold;
    font-size: 12px;
}

.modulo a:hover {
    background: #cce8ec;
}

/* PIE */

.pie {
    margin-top: 35px;
    padding: 20px;
    text-align: center;
    color: #8a969f;
    font-size: 12px;
}

/* CELULARES */

@media (max-width: 750px) {
    .menu {
        position: relative;
        width: 100%;
        height: auto;
    }

    .logo {
        margin-bottom: 10px;
    }

    .contenido {
        margin-left: 0;
        padding: 18px;
    }

    .encabezado h1 {
        font-size: 22px;
    }

    .bienvenida {
        padding: 22px;
    }
}
</style>
</head>

<body>

<!-- MENU COMPARTIDO: TAMBIÉN CARGA EL ASISTENTE -->

<?php require_once __DIR__ . "/menu.php"; ?>

<!-- CONTENIDO PRINCIPAL -->

<main class="contenido">

    <header class="encabezado">

        <div>
            <h1>Panel médico</h1>
            <p>Centro de administración y gestión clínica</p>
        </div>

        <div class="doctor">
            Médico: <strong><?php echo $doctor; ?></strong>
        </div>

    </header>

    <section class="bienvenida">

        <h2>Bienvenido a Docto-vital</h2>

        <p>
            Desde este panel puedes administrar los expedientes clínicos,
            registrar consultas, dar seguimiento a tus pacientes y
            gestionar sus estudios, medicamentos y tratamientos.
        </p>

    </section>

    <h2 class="seccion-titulo">Resumen del sistema</h2>

    <section class="estadisticas">

        <div class="tarjeta">
            <div class="icono">♙</div>
            <h3>Pacientes registrados</h3>
            <div class="numero">
                <?php echo $total_pacientes === null ? "—" : $total_pacientes; ?>
            </div>
            <p>Total de pacientes almacenados</p>
        </div>

        <div class="tarjeta">
            <div class="icono">▣</div>
            <h3>Consultas médicas</h3>
            <div class="numero">
                <?php echo $total_consultas === null ? "—" : $total_consultas; ?>
            </div>
            <p>Consultas registradas</p>
        </div>

        <div class="tarjeta">
            <div class="icono">♧</div>
            <h3>Estudios de laboratorio</h3>
            <div class="numero">
                <?php echo $total_estudios === null ? "—" : $total_estudios; ?>
            </div>
            <p>Estudios registrados</p>
        </div>

        <div class="tarjeta">
            <div class="icono">♡</div>
            <h3>Tratamientos activos</h3>
            <div class="numero">
                <?php echo $total_medicamentos === null ? "—" : $total_medicamentos; ?>
            </div>
            <p>Medicamentos con estado activo</p>
        </div>

    </section>

    <h2 class="seccion-titulo">Atención médica</h2>

    <section class="modulos">

        <div class="modulo">
            <div class="icono">♙</div>
            <h3>Registrar paciente</h3>
            <p>Agregar nuevos pacientes y capturar sus datos personales y de salud.</p>
            <a href="registro_paciente.php">Registrar paciente</a>
        </div>

        <div class="modulo">
            <div class="icono">▤</div>
            <h3>Expedientes clínicos</h3>
            <p>Buscar pacientes y consultar la información almacenada en el sistema.</p>
            <a href="pacientes.php">Consultar expedientes</a>
        </div>

        <div class="modulo">
            <div class="icono">▣</div>
            <h3>Consultas médicas</h3>
            <p>Registrar consultas, signos vitales, síntomas, diagnósticos y tratamientos.</p>
            <a href="consultas_medicas.php">Abrir consultas</a>
        </div>

        <div class="modulo">
            <div class="icono">▤</div>
            <h3>Historial de consultas</h3>
            <p>Consultar las atenciones anteriores y los tratamientos registrados.</p>
            <a href="historial_consultas.php">Consultar historial</a>
        </div>

        <div class="modulo">
            <div class="icono">♥</div>
            <h3>Seguimiento clínico</h3>
            <p>Registrar peso, glucosa, presión arterial, síntomas y evolución del paciente.</p>
            <a href="seguimiento_clinico.php">Abrir seguimiento</a>
        </div>

        <div class="modulo">
            <div class="icono">♧</div>
            <h3>Estudios de laboratorio</h3>
            <p>Registrar y consultar resultados de laboratorio y observaciones médicas.</p>
            <a href="estudios_laboratorio.php">Abrir estudios</a>
        </div>

        <div class="modulo">
            <div class="icono">♡</div>
            <h3>Medicamentos y tratamientos</h3>
            <p>Consultar y administrar los medicamentos registrados para cada paciente.</p>
            <a href="medicamentos.php">Abrir medicamentos</a>
        </div>

        <div class="modulo">
            <div class="icono">⚑</div>
            <h3>Alertas de medicamentos</h3>
            <p>Consultar alertas relacionadas con los tratamientos registrados.</p>
            <a href="alertas_medicamentos.php">Consultar alertas</a>
        </div>

    </section>

    <h2 class="seccion-titulo">Herramientas médicas</h2>

    <section class="modulos">

        <div class="modulo">
            <div class="icono">✚</div>
            <h3>Biblioteca médica</h3>
            <p>Consultar información educativa sobre diabetes, prevención y factores de riesgo.</p>
            <a href="ayuda_diabetes.php">Consultar información</a>
        </div>

    </section>

    <h2 class="seccion-titulo">Administración</h2>

    <section class="modulos">

        <div class="modulo">
            <div class="icono">✚</div>
            <h3>Registro de doctores</h3>
            <p>Acceder al registro de profesionales de salud del sistema.</p>
            <a href="registro_doctor.php">Registrar doctor</a>
        </div>

    </section>

    <footer class="pie">
        Docto-vital | Sistema de apoyo para la gestión médica
    </footer>

</main>

</body>
</html>
