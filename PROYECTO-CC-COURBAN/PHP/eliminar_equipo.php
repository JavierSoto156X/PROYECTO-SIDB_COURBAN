<?php
require_once 'db_connection.php';

if (!isset($_GET['id_equipo'])) {
    die("Error: No se proporcionó el ID del equipo.");
}

$id_equipo = $_GET['id_equipo'];


$stmt = $conn->prepare("SELECT cliente_id FROM equipos WHERE id_equipo = ?");
$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Error: Equipo no encontrado.");
}

$row = $result->fetch_assoc();
$cliente_id = $row['cliente_id'];


$stmt2 = $conn->prepare("DELETE FROM equipos WHERE id_equipo = ?");
$stmt2->bind_param("i", $id_equipo);

if ($stmt2->execute()) {
    header("Location: equipos_cliente.php?id_cliente=" . $cliente_id);
    exit;
} else {
    echo "Error al eliminar el equipo.";
}
?>
