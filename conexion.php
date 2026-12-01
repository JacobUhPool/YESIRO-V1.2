<?php
$host = "127.0.0.1";
$usuario = getenv('YESIRO_DB_USER');
$clave = getenv('YESIRO_DB_PASSWORD');

if ($usuario === false || $usuario === '' || $clave === false || $clave === '') {
    die('Falta configurar el usuario o la contraseña de MySQL.');
}
$base = "panaderia";
$puerto = 3307;

$conn = new mysqli($host, $usuario, $clave, $base, $puerto);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
