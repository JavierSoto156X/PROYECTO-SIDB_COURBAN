<?php
require_once "db_connection.php";

// Validar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Acceso no permitido.");
}

// Validar que exista el id del cliente
if (!isset($_POST['cliente_id']) || empty($_POST['cliente_id'])) {
    die("Error: No se recibió el cliente.");
}

$cliente_id     = intval($_POST['cliente_id']);
$tipo_equipo    = trim($_POST['tipo_equipo']);
$marca          = trim($_POST['marca']);
$modelo         = trim($_POST['modelo']);
$numero_serie   = trim($_POST['numero_serie']);
$ubicacion      = trim($_POST['ubicacion']);
$estado_equipo  = trim($_POST['estado_equipo']);
$bitacora       = isset($_POST['bitacora']) ? trim($_POST['bitacora']) : "";

// Validación obligatoria
if (
    empty($tipo_equipo) ||
    empty($marca) ||
    empty($modelo) ||
    empty($numero_serie) ||
    empty($ubicacion) ||
    empty($estado_equipo)
) {
    die("Error: Todos los campos obligatorios deben completarse.");
}

// Crear fecha_bitacora actual con hora local
date_default_timezone_set("America/Guatemala");
$fecha_bitacora = date("Y-m-d H:i:s");

// Preparar inserción
$stmt = $conn->prepare("
    INSERT INTO equipos (
        cliente_id, tipo_equipo, marca, modelo, numero_serie,
        ubicacion, bitacora, fecha_bitacora, estado_equipo
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "issssssss",
    $cliente_id,
    $tipo_equipo,
    $marca,
    $modelo,
    $numero_serie,
    $ubicacion,
    $bitacora,
    $fecha_bitacora,
    $estado_equipo
);

// Ejecutar
if ($stmt->execute()) {
    header("Location: equipos_cliente.php?id_cliente=" . $cliente_id . "&msg=equipo_creado");
    exit();
} else {
    die("Error al insertar el equipo: " . $conn->error);
}
?>
