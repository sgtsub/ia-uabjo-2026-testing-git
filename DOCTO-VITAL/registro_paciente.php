

<?php
include("proteger.php");
include("conexion.php");

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Datos médicos
    $edad = (int)($_POST["Edad"] ?? 0);
    $sexo = $_POST["Sexo"] ?? "";

    $embarazos = ($_POST["Embarazos"] ?? "") === ""
        ? 0 : (int)$_POST["Embarazos"];

    $glucosa = ($_POST["Glucosa"] ?? "") === ""
        ? null : (int)$_POST["Glucosa"];

    $presion = ($_POST["Presion_Arterial"] ?? "") === ""
        ? null : (int)$_POST["Presion_Arterial"];

    $piel = ($_POST["Grosor_Piel"] ?? "") === ""
        ? null : (int)$_POST["Grosor_Piel"];

    $insulina = ($_POST["Insulina"] ?? "") === ""
        ? null : (int)$_POST["Insulina"];

    $imc = ($_POST["IMC"] ?? "") === ""
        ? null : (float)$_POST["IMC"];

    $antecedentes = $_POST["Antecedentes_Familiares"] ?? "No";
    $actividad = $_POST["Actividad_Fisica"] ?? "Baja";

    $diabetes = "No";

    // Validar datos obligatorios
    if (
        $edad < 1 ||
        $edad > 120 ||
        !in_array($sexo, ["Masculino", "Femenino"], true)
    ) {

        $mensaje = "Completa correctamente la edad y el sexo.";

    } elseif (
        !in_array($antecedentes, ["Si", "No"], true) ||
        !in_array($actividad, ["Baja", "Media", "Alta"], true)
    ) {

        $mensaje = "Verifica los antecedentes familiares y la actividad física.";

    } else {

        $consulta = $conexion->prepare(
            "INSERT INTO pacientes
            (
                Edad,
                Sexo,
                Embarazos,
                Glucosa,
                Presion_Arterial,
                Grosor_Piel,
                Insulina,
                IMC,
                Antecedentes_Familiares,
                Actividad_Fisica,
                Diabetes
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($consulta) {

            // Tipos: i=entero, s=texto, d=decimal
            $consulta->bind_param(
                "isiiiiidsss",
                $edad,
                $sexo,
                $embarazos,
                $glucosa,
                $presion,
                $piel,
                $insulina,
                $imc,
                $antecedentes,
                $actividad,
                $diabetes
            );

            if ($consulta->execute()) {

                // Obtener el ID generado automáticamente
                $id = $conexion->insert_id;

                $consulta->close();
                $conexion->close();

                header("Location: resultado_paciente.php?id=" . $id);
                exit;

            } else {

                $mensaje = "Error al guardar el paciente: " . $consulta->error;
            }

            $consulta->close();

        } else {

            $mensaje = "No fue posible preparar el registro: " . $conexion->error;
        }
    }
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Registro de paciente | Docto-vital</title>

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

.menu a.volver-panel {
    display: block;
    width: 100%;
    margin: 15px 0 20px;
    padding: 14px 8px;
    background: #dff5f1;
    color: #087f70;
    border-radius: 8px;
    text-align: center;
    font-weight: bold;
    text-decoration: none;
}

.contenido {
    margin-left: 260px;
    padding: 30px;
}

.encabezado {
    margin-bottom: 25px;
}

.encabezado h1 {
    color: #173e52;
    margin: 0 0 8px;
    font-size: 27px;
}

.encabezado p {
    color: #71808c;
    font-size: 14px;
}

.contenedor {
    background: white;
    max-width: 850px;
    margin: auto;
    padding: 30px;
    border-radius: 12px;
    border: 1px solid #e4eaf0;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.contenedor h2 {
    color: #20566d;
    margin-top: 0;
    font-size: 20px;
}

.formulario {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.campo {
    display: flex;
    flex-direction: column;
}

.campo label {
    font-weight: bold;
    color: #344c5a;
    margin-bottom: 7px;
    font-size: 13px;
}

.campo input,
.campo select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d6e0e7;
    border-radius: 7px;
    font-size: 14px;
    background: white;
}

.campo input:focus,
.campo select:focus {
    outline: none;
    border-color: #238b91;
    box-shadow: 0 0 0 2px rgba(35,139,145,0.12);
}

.ayuda {
    color: #7b8992;
    font-size: 11px;
    font-weight: normal;
    margin-top: 4px;
}

.boton-registrar {
    grid-column: 1 / -1;
    padding: 14px;
    margin-top: 10px;
    background: #176b7d;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.boton-registrar:hover {
    background: #125568;
}

.mensaje {
    padding: 12px;
    margin-bottom: 18px;
    background: #fff0f0;
    color: #a52c35;
    border-radius: 7px;
    font-size: 13px;
}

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

    .formulario {
        grid-template-columns: 1fr;
    }

    .contenedor {
        padding: 20px;
    }
}

</style>

</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<main class="contenido">

    <header class="encabezado">
        <h1>Registro de paciente</h1>
        <p>Captura de información médica del paciente.</p>
    </header>

    <section class="contenedor">

        <h2>Información del paciente</h2>

        <?php if ($mensaje != ""): ?>
            <div class="mensaje">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="formulario">

            <div class="campo">
                <label>Edad:</label>
                <input
                    type="number"
                    name="Edad"
                    min="1"
                    max="120"
                    value="<?php echo htmlspecialchars($_POST["Edad"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                    required
                >
            </div>

            <div class="campo">
                <label>Sexo:</label>
                <select name="Sexo" required>
                    <option value="">Selecciona</option>
                    <option value="Masculino" <?php echo (($_POST["Sexo"] ?? "") === "Masculino") ? "selected" : ""; ?>>Masculino</option>
                    <option value="Femenino" <?php echo (($_POST["Sexo"] ?? "") === "Femenino") ? "selected" : ""; ?>>Femenino</option>
                </select>
            </div>

            <div class="campo">
                <label>Embarazos:</label>
                <input
                    type="number"
                    name="Embarazos"
                    min="0"
                    value="<?php echo htmlspecialchars($_POST["Embarazos"] ?? "0", ENT_QUOTES, "UTF-8"); ?>"
                >
            </div>

            <div class="campo">
                <label>Glucosa:</label>
                <input type="number" name="Glucosa" min="0"
                    value="<?php echo htmlspecialchars($_POST["Glucosa"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
                <span class="ayuda">Opcional. Déjelo vacío si no conoce el dato.</span>
            </div>

            <div class="campo">
                <label>Presión arterial:</label>
                <input type="number" name="Presion_Arterial" min="0"
                    value="<?php echo htmlspecialchars($_POST["Presion_Arterial"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
                <span class="ayuda">Dato opcional.</span>
            </div>

            <div class="campo">
                <label>Grosor de piel:</label>
                <input type="number" name="Grosor_Piel" min="0"
                    value="<?php echo htmlspecialchars($_POST["Grosor_Piel"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
                <span class="ayuda">Dato opcional.</span>
            </div>

            <div class="campo">
                <label>Insulina:</label>
                <input type="number" name="Insulina" min="0"
                    value="<?php echo htmlspecialchars($_POST["Insulina"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
                <span class="ayuda">Dato opcional.</span>
            </div>

            <div class="campo">
                <label>IMC:</label>
                <input type="number" name="IMC" min="0" step="0.01"
                    value="<?php echo htmlspecialchars($_POST["IMC"] ?? "", ENT_QUOTES, "UTF-8"); ?>">
            </div>

            <div class="campo">
                <label>Antecedentes familiares:</label>
                <select name="Antecedentes_Familiares" required>
                    <option value="No" <?php echo (($_POST["Antecedentes_Familiares"] ?? "No") === "No") ? "selected" : ""; ?>>No</option>
                    <option value="Si" <?php echo (($_POST["Antecedentes_Familiares"] ?? "") === "Si") ? "selected" : ""; ?>>Sí</option>
                </select>
            </div>

            <div class="campo">
                <label>Actividad física:</label>
                <select name="Actividad_Fisica" required>
                    <option value="Baja" <?php echo (($_POST["Actividad_Fisica"] ?? "Baja") === "Baja") ? "selected" : ""; ?>>Baja</option>
                    <option value="Media" <?php echo (($_POST["Actividad_Fisica"] ?? "") === "Media") ? "selected" : ""; ?>>Media</option>
                    <option value="Alta" <?php echo (($_POST["Actividad_Fisica"] ?? "") === "Alta") ? "selected" : ""; ?>>Alta</option>
                </select>
            </div>

            <button type="submit" class="boton-registrar">
                Registrar paciente
            </button>

        </form>

    </section>

</main>

</body>
</html>
