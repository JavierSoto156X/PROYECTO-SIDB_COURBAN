<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

$usuario    = trim($_POST['usuario'] ?? '');
$rol_id     = (int)($_POST['rol_id'] ?? 0);
$password   = $_POST['password'] ?? '';
$password2  = $_POST['password2'] ?? '';

$pregunta_id = (int)($_POST['pregunta_id'] ?? 0);
$respuesta   = trim($_POST['respuesta'] ?? '');

function go_err($msg){
  header("Location: usuarios_form.php?err=" . urlencode($msg));
  exit;
}

if ($usuario === '' || $rol_id <= 0 || $pregunta_id <= 0 || $respuesta === '') {
  go_err("Datos incompletos.");
}

if ($password === '' || $password2 === '') {
  go_err("Debes ingresar y confirmar la contraseña.");
}
if ($password !== $password2) {
  go_err("Las contraseñas no coinciden.");
}
if (strlen($password) < 8) {
  go_err("La contraseña debe tener al menos 8 caracteres.");
}

// Validar que el rol sea uno de los permitidos
$stmtRole = $conn->prepare("SELECT 1 FROM roles WHERE id_rol = ? AND nombre_rol IN ('Administrador','Técnico','Auditor') LIMIT 1");
$stmtRole->bind_param("i", $rol_id);
$stmtRole->execute();
if (!$stmtRole->get_result()->fetch_row()) {
  go_err("Rol inválido.");
}

// Validar que la pregunta exista
$stmtQ = $conn->prepare("SELECT 1 FROM preguntas_seguridad WHERE id = ? LIMIT 1");
$stmtQ->bind_param("i", $pregunta_id);
$stmtQ->execute();
if (!$stmtQ->get_result()->fetch_row()) {
  go_err("Pregunta inválida.");
}

// Verificar duplicado de usuario
$check = $conn->prepare("SELECT 1 FROM usuarios WHERE usuario = ? LIMIT 1");
$check->bind_param("s", $usuario);
$check->execute();
if ($check->get_result()->fetch_row()) {
  go_err("Ese usuario ya existe.");
}

$password_hash  = password_hash($password, PASSWORD_BCRYPT);
$respuesta_hash = password_hash($respuesta, PASSWORD_BCRYPT);

$conn->begin_transaction();

try {
  // Insertar usuario (columna password)
  $stmt = $conn->prepare("INSERT INTO usuarios (usuario, password, rol_id, estado) VALUES (?, ?, ?, 1)");
  $stmt->bind_param("ssi", $usuario, $password_hash, $rol_id);

  if (!$stmt->execute()) {
    throw new Exception("Error al crear usuario.");
  }

  $new_user_id = (int)$conn->insert_id;

  // Insertar respuesta de seguridad (hash)
  $stmt2 = $conn->prepare("
    INSERT INTO respuestas_seguridad (usuario_id, pregunta_id, respuesta_hash)
    VALUES (?, ?, ?)
  ");
  $stmt2->bind_param("iis", $new_user_id, $pregunta_id, $respuesta_hash);

  if (!$stmt2->execute()) {
    throw new Exception("Error al guardar la respuesta de seguridad.");
  }

  $conn->commit();

  header("Location: usuarios_form.php?ok=1");
  exit;

} catch (Exception $e) {
  $conn->rollback();
  go_err($e->getMessage());
}
