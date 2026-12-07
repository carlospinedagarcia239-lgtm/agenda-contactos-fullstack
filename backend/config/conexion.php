
<?php

$host = "localhost";
$puerto = "3306";
$basedatos = "agenda_contactos";
$usuario = "agenda_app";
$password = "Pepebajo12";

try {
    $conexion = new PDO(
        "mysql:host=$host;port=$puerto;dbname=$basedatos;charset=utf8mb4",
        $usuario,
        $password
    );

    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

?>
