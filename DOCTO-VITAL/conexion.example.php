<?php
$servidor = "127.0.0.1:3307";
$usuario = "root";
$contrasena = "";
$base_datos = "pacientes_diabetes";

$conexion = new mysqli(
    $servidor,
    $usuario,
    $contrasena,
    $base_datos
);

if ($conexion->connect_error) {
    die("Error de conexión a la base de datos.");
}

$conexion->set_charset("utf8mb4");
?>
