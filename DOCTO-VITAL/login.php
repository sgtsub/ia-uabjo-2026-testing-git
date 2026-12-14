
<?php
session_start();
include("conexion.php");

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST["usuario"];
    $contrasena = $_POST["contrasena"];

    $consulta = $conexion->prepare(
        "SELECT id, contrasena FROM usuarios WHERE usuario = ?"
    );

    $consulta->bind_param("s", $usuario);
    $consulta->execute();
    $resultado = $consulta->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        if (password_verify($contrasena, $fila["contrasena"])) {
            session_regenerate_id(true);
            $_SESSION["usuario"] = $usuario;

            header("Location: bienvenida.php");
            exit;
        }
    }

    $mensaje = "Usuario o contraseña incorrectos.";
    $consulta->close();
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - Docto-vital</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f2f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .contenedor {
            background-color: white;
            width: 300px;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
        }

        h1 {
            color: #1f6f8b;
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #1f6f8b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .mensaje {
            color: red;
        }
    </style>
</head>
<body>

    <div class="contenedor">
        <h1>Docto-vital</h1>
        <p>Inicia sesión para continuar</p>

        <form method="POST" action="login.php">
            <input
                type="text"
                name="usuario"
                placeholder="Usuario"
                required
            >

            <input
                type="password"
                name="contrasena"
                placeholder="Contraseña"
                required
            >

            <button type="submit">Iniciar sesión</button>
        </form>

        <p class="mensaje">
            <?php echo htmlspecialchars($mensaje); ?>
        </p>
    </div>

</body>
</html>

