
<?php
session_start();

require_once __DIR__ . "/proteger.php";
require_once __DIR__ . "/conexion.php";

$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $especialidad = trim($_POST["especialidad"] ?? "");
    $usuario = trim($_POST["usuario"] ?? "");
    $contrasenaTexto = $_POST["contrasena"] ?? "";

    if (
        $nombre === "" ||
        $correo === "" ||
        $especialidad === "" ||
        $usuario === "" ||
        $contrasenaTexto === ""
    ) {

        $mensaje = "Todos los campos son obligatorios.";
        $tipoMensaje = "error";

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $mensaje = "El correo electrónico no es válido.";
        $tipoMensaje = "error";

    } elseif (strlen($contrasenaTexto) < 8) {

        $mensaje = "La contraseña debe tener al menos 8 caracteres.";
        $tipoMensaje = "error";

    } else {

        $contrasena = password_hash(
            $contrasenaTexto,
            PASSWORD_DEFAULT
        );

        $consulta = $conexion->prepare(
            "INSERT INTO usuarios
            (nombre, correo, especialidad, usuario, contrasena)
            VALUES (?, ?, ?, ?, ?)"
        );

        if ($consulta) {

            $consulta->bind_param(
                "sssss",
                $nombre,
                $correo,
                $especialidad,
                $usuario,
                $contrasena
            );

            if ($consulta->execute()) {

                $mensaje = "Doctor registrado correctamente.";
                $tipoMensaje = "correcto";

            } else {

                if ($consulta->errno === 1062) {
                    $mensaje = "El nombre de usuario o correo ya existe.";
                } else {
                    $mensaje = "No se pudo registrar el doctor.";
                }

                $tipoMensaje = "error";
            }

            $consulta->close();

        } else {

            $mensaje = "No se pudo preparar el registro.";
            $tipoMensaje = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registro de doctores - Docto-vital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f7fa;
            margin: 0;
            color: #333;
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

        .contenido {
            margin-left: 260px;
            padding: 35px 20px;
            min-height: 100vh;
        }

        .contenedor {
            background: white;
            max-width: 500px;
            margin: 20px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px #00000012;
        }

        h1 {
            color: #1f6f8b;
            text-align: center;
            margin-top: 0;
        }

        .descripcion {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-top: 15px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #ccd6dd;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #1f6f8b;
        }

        button, .enlace {
            display: inline-block;
            background: #1f6f8b;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 22px;
        }

        button:hover, .enlace:hover {
            background: #15546b;
        }

        .mensaje {
            text-align: center;
            padding: 12px;
            border-radius: 6px;
            margin-top: 20px;
        }

        .correcto {
            background: #d9f5e5;
            color: #176b3a;
        }

        .error {
            background: #ffe1e1;
            color: #a12626;
        }

        .acciones {
            text-align: center;
            margin-top: 20px;
        }

        @media(max-width:850px) {

            .menu {
                position: relative;
                width: 100%;
                height: auto;
            }

            .contenido {
                margin-left: 0;
                padding: 15px;
            }
        }

        @media(max-width:500px) {

            .contenedor {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<main class="contenido">

    <div class="contenedor">

        <h1>Registro de doctores</h1>

        <p class="descripcion">
            Registra nuevos profesionales para acceder a Docto-vital.
        </p>

        <form method="POST" action="registro_doctor.php">

            <label>Nombre completo</label>
            <input
                type="text"
                name="nombre"
                required
                maxlength="100"
                autocomplete="name"
            >

            <label>Correo electrónico</label>
            <input
                type="email"
                name="correo"
                required
                maxlength="100"
                autocomplete="email"
            >

            <label>Especialidad</label>
            <input
                type="text"
                name="especialidad"
                required
                maxlength="100"
            >

            <label>Nombre de usuario</label>
            <input
                type="text"
                name="usuario"
                required
                maxlength="50"
                autocomplete="username"
            >

            <label>Contraseña</label>
            <input
                type="password"
                name="contrasena"
                required
                minlength="8"
                autocomplete="new-password"
            >

            <button type="submit">
                Registrar doctor
            </button>

        </form>

        <?php if ($mensaje !== ""): ?>

            <div class="mensaje <?php echo htmlspecialchars($tipoMensaje); ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>

        <?php endif; ?>

        <div class="acciones">

            <a class="enlace" href="login.php">
                Ir al inicio de sesión
            </a>

        </div>

    </div>

</main>

</body>
</html>

<?php
$conexion->close();
?>
