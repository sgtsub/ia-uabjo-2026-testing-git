
<?php
include("conexion.php");

$usuario = "doctor";
$contrasena = password_hash("Doctor123", PASSWORD_DEFAULT);

$sql = $conexion->prepare(
    "INSERT INTO usuarios (usuario, contrasena) VALUES (?, ?)"
);

$sql->bind_param("ss", $usuario, $contrasena);

if ($sql->execute()) {
    echo "Usuario creado correctamente.";
} else {
    echo "No se pudo crear el usuario. Puede que ya exista.";
}

$sql->close();
$conexion->close();
?>
