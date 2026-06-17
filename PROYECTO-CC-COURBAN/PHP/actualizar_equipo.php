<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// Solo Admin/Técnico pueden actualizar
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) {
    http_response_code(403);
    die("Acceso denegado.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: Dashboard.php");
    exit;
}

// ===== Leer POST =====
$id_equipo   = (int)($_POST['id_equipo'] ?? 0);
$id_cliente  = (int)($_POST['id_cliente'] ?? 0);

$categoria_id  = (int)($_POST['categoria_id'] ?? 0);
$tipo_equipo   = trim($_POST['tipo_equipo'] ?? '');
$marca         = trim($_POST['marca'] ?? '');
$modelo        = trim($_POST['modelo'] ?? '');
$numero_serie  = trim($_POST['numero_serie'] ?? '');
$ubicacion     = trim($_POST['ubicacion'] ?? '');
$estado_equipo = trim($_POST['estado_equipo'] ?? '');
$bitacora_new  = trim($_POST['bitacora'] ?? '');

if ($id_equipo <= 0 || $id_cliente <= 0) {
    die("Error: Parámetros inválidos.");
}

if ($categoria_id <= 0) {
    header("Location: editar_equipo.php?id_equipo={$id_equipo}&id_cliente={$id_cliente}&err=" . urlencode("Selecciona una categoría válida."));
    exit;
}

if ($tipo_equipo === '' || $marca === '' || $modelo === '' || $numero_serie === '' || $ubicacion === '' || $estado_equipo === '') {
    header("Location: editar_equipo.php?id_equipo={$id_equipo}&id_cliente={$id_cliente}&err=" . urlencode("Completa todos los campos obligatorios."));
    exit;
}

// ===== Validar que la categoría exista =====
$stmtCat = $conn->prepare("SELECT id_categoria FROM categorias_equipos WHERE id_categoria = ? LIMIT 1");
if (!$stmtCat) die("Error SQL categorías: " . $conn->error);
$stmtCat->bind_param("i", $categoria_id);
$stmtCat->execute();
$catOK = $stmtCat->get_result()->fetch_assoc();
if (!$catOK) {
    header("Location: editar_equipo.php?id_equipo={$id_equipo}&id_cliente={$id_cliente}&err=" . urlencode("La categoría seleccionada no existe."));
    exit;
}

// ===== Traer equipo actual (para validar pertenencia y manejar fecha_bitacora) =====
$stmt = $conn->prepare("
    SELECT cliente_id, bitacora
    FROM equipos
    WHERE id_equipo = ?
    LIMIT 1
");
if (!$stmt) die("Error SQL equipo: " . $conn->error);
$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$actual = $stmt->get_result()->fetch_assoc();

if (!$actual) {
    header("Location: equipos_cliente.php?id_cliente={$id_cliente}&err=" . urlencode("Equipo no encontrado."));
    exit;
}

// Validar que el equipo pertenece al cliente que viene en la URL/form
if ((int)$actual['cliente_id'] !== $id_cliente) {
    header("Location: equipos_cliente.php?id_cliente={$id_cliente}&err=" . urlencode("Acción no permitida (equipo no pertenece a este cliente)."));
    exit;
}

// ===== Manejo de fecha_bitacora =====
// Solo actualiza fecha_bitacora si la bitácora cambió realmente.
$bitacora_old = (string)($actual['bitacora'] ?? '');
$updateFechaBitacora = ($bitacora_new !== $bitacora_old);

date_default_timezone_set("America/Guatemala");
$now = date("Y-m-d H:i:s");

// ===== UPDATE =====
if ($updateFechaBitacora) {
    $stmtU = $conn->prepare("
        UPDATE equipos
        SET categoria_id = ?,
            tipo_equipo = ?,
            marca = ?,
            modelo = ?,
            numero_serie = ?,
            ubicacion = ?,
            estado_equipo = ?,
            bitacora = ?,
            fecha_bitacora = ?
        WHERE id_equipo = ? AND cliente_id = ?
        LIMIT 1
    ");
    if (!$stmtU) die("Error SQL update: " . $conn->error);

    $stmtU->bind_param(
        "issssssssii",
        $categoria_id,
        $tipo_equipo,
        $marca,
        $modelo,
        $numero_serie,
        $ubicacion,
        $estado_equipo,
        $bitacora_new,
        $now,
        $id_equipo,
        $id_cliente
    );
} else {
    $stmtU = $conn->prepare("
        UPDATE equipos
        SET categoria_id = ?,
            tipo_equipo = ?,
            marca = ?,
            modelo = ?,
            numero_serie = ?,
            ubicacion = ?,
            estado_equipo = ?,
            bitacora = ?
        WHERE id_equipo = ? AND cliente_id = ?
        LIMIT 1
    ");
    if (!$stmtU) die("Error SQL update: " . $conn->error);

    $stmtU->bind_param(
        "isssssssii",
        $categoria_id,
        $tipo_equipo,
        $marca,
        $modelo,
        $numero_serie,
        $ubicacion,
        $estado_equipo,
        $bitacora_new,
        $id_equipo,
        $id_cliente
    );
}

if (!$stmtU->execute()) {
    header("Location: editar_equipo.php?id_equipo={$id_equipo}&id_cliente={$id_cliente}&err=" . urlencode("No se pudo actualizar el equipo."));
    exit;
}

// Éxito
header("Location: equipos_cliente.php?id_cliente={$id_cliente}&ok=" . urlencode("Equipo actualizado correctamente."));
exit;
