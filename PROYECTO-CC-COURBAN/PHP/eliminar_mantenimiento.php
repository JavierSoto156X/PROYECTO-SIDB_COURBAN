<?php
require_once 'db_connection.php';

if (!isset($_GET['id_mantenimiento']) || !isset($_GET['id_equipo'])) {
    die("Error: Faltan datos.");
}

$id_mantenimiento = $_GET['id_mantenimiento'];
$id_equipo = $_GET['id_equipo'];

$stmt = $conn->prepare("DELETE FROM mantenimientos WHERE id_mantenimiento = ?");
$stmt->bind_param("i", $id_mantenimiento);

if ($stmt->execute()) {
    header("Location: mantenimientos_equipo.php?id_equipo=$id_equipo");
    exit();
} else {
    echo "Error al eliminar el mantenimiento.";
}
?>
