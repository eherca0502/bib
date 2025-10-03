<?php
$host = "localhost";
$user = "root";
$pass = ""; 
$db = "BibliotecaBd";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}


date_default_timezone_set("America/Mexico_City");
?>
