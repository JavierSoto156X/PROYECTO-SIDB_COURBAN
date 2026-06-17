<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$id = (int)($_POST['id_modulo'] ?? 0);
$nombre = trim($_POST['nombre_modulo'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$estado = $_POST['estado'] ?? 'ACTIVO';

if ($nombre === '') it_redirect('it_modulos.php?err=El nombre del módulo es obligatorio');
if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) $estado = 'ACTIVO';

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE it_modulos SET nombre_modulo=?, descripcion=?, estado=? WHERE id_modulo=?");
    $stmt->bind_param('sssi', $nombre, $descripcion, $estado, $id);
    $stmt->execute();
    $stmt->close();
    it_log($conn, 'ACTUALIZAR', "Actualizó módulo IT: $nombre", 'it_modulos');
    it_redirect('it_modulos.php?ok=Módulo actualizado correctamente');
}

$stmt = $conn->prepare("INSERT INTO it_modulos (nombre_modulo, descripcion, estado) VALUES (?, ?, ?)");
$stmt->bind_param('sss', $nombre, $descripcion, $estado);
if (!$stmt->execute()) {
    $err = $conn->errno === 1062 ? 'Ya existe un módulo con ese nombre' : 'No se pudo guardar el módulo';
    $stmt->close();
    it_redirect('it_modulos.php?err=' . urlencode($err));
}
$stmt->close();
it_log($conn, 'CREAR', "Creó módulo IT: $nombre", 'it_modulos');
it_redirect('it_modulos.php?ok=Módulo creado correctamente');
