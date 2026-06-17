<?php
require_once 'db_connection.php';

if (!isset($_GET['id_cliente'])) {
    die("Error: No se proporcionó un cliente válido.");
}

$id_cliente = intval($_GET['id_cliente']);

// Buscar cliente para obtener su imagen
$stmt = $conn->prepare("SELECT imagen FROM clientes WHERE id_cliente = ?");
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: Cliente no encontrado.");
}

$cliente = $result->fetch_assoc();
$imagen = $cliente['imagen'];



// Eliminar cliente de la base de datos
$stmtDel = $conn->prepare("DELETE FROM clientes WHERE id_cliente = ?");
$stmtDel->bind_param("i", $id_cliente);

if ($stmtDel->execute()) {

    // Borrar imagen del servidor si no es default
    if ($imagen !== "default.jpg" && file_exists("../uploads/" . $imagen)) {
        unlink("../uploads/" . $imagen);
    }

    // Redirigir al dashboard
    header("Location: Dashboard.php?msg=cliente_eliminado");
    exit();

} else {
    die("Error al eliminar el cliente.");
}
?>
