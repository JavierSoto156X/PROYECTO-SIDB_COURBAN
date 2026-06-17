<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: usuarios_listado.php?err=" . urlencode("Solicitud inválida"));
  exit;
}

$id_usuario = (int)($_POST['id_usuario'] ?? 0);
$usuario    = trim($_POST['usuario'] ?? '');
$rol_id     = (int)($_POST['rol_id'] ?? 0);
$estado     = (int)($_POST['estado'] ?? 0);

if ($id_usuario <= 0) {
  header("Location: usuarios_listado.php?err=" . urlencode("ID inválido"));
  exit;
}

if ($usuario === '') {
  header("Location: usuarios_editar.php?id={$id_usuario}&err=" . urlencode("El usuario es obligatorio"));
  exit;
}

if (!in_array($estado, [0, 1], true)) {
  header("Location: usuarios_editar.php?id={$id_usuario}&err=" . urlencode("Estado inválido"));
  exit;
}

if ($rol_id <= 0) {
  header("Location: usuarios_editar.php?id={$id_usuario}&err=" . urlencode("Rol inválido"));
  exit;
}

/* ✅ Verificar que el usuario exista */
$stmt = $conn->prepare("SELECT id_usuario, usuario FROM usuarios WHERE id_usuario = ? LIMIT 1");
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u) {
  header("Location: usuarios_listado.php?err=" . urlencode("Usuario no encontrado"));
  exit;
}

/* ✅ Verificar que el rol exista */
$stmtR = $conn->prepare("SELECT id_rol FROM roles WHERE id_rol = ? LIMIT 1");
$stmtR->bind_param("i", $rol_id);
$stmtR->execute();
$r = $stmtR->get_result()->fetch_assoc();
if (!$r) {
  header("Location: usuarios_editar.php?id={$id_usuario}&err=" . urlencode("El rol seleccionado no existe"));
  exit;
}

/* ✅ Validar que el nombre de usuario no esté repetido */
$stmtDup = $conn->prepare("SELECT id_usuario FROM usuarios WHERE usuario = ? AND id_usuario <> ? LIMIT 1");
$stmtDup->bind_param("si", $usuario, $id_usuario);
$stmtDup->execute();
$dup = $stmtDup->get_result()->fetch_assoc();
if ($dup) {
  header("Location: usuarios_editar.php?id={$id_usuario}&err=" . urlencode("Ese usuario ya existe. Usa otro nombre."));
  exit;
}

/* ✅ Actualizar */
$stmtU = $conn->prepare("
  UPDATE usuarios
  SET usuario = ?, rol_id = ?, estado = ?
  WHERE id_usuario = ?
  LIMIT 1
");
$stmtU->bind_param("siii", $usuario, $rol_id, $estado, $id_usuario);

if (!$stmtU->execute()) {
  header("Location: usuarios_editar.php?id={$id_usuario}&err=" . urlencode("No se pudo actualizar el usuario"));
  exit;
}

header("Location: usuarios_listado.php?ok=" . urlencode("Usuario actualizado correctamente"));
exit;
