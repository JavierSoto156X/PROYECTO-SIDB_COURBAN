<?php


$host = "localhost";
$user = "root";       
$password = "";       //SOLO CAMBIAR ENTRE COMPUTADORAS: "" SI ES PERSONAL, "PlazaPM2025@#" SI ES DE PM
$database = "SIDB_CC"; 

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}


$conn->set_charset("utf8");
?>
