<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) { http_response_code(403); die('Acceso denegado.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: Dashboard.php'); exit; }

$id_equipo = (int)($_POST['id_equipo'] ?? 0);
$id_ficha = (int)($_POST['id_ficha'] ?? 0);
if ($id_ficha <= 0) die('Ficha inválida.');

$stmt = $conn->prepare('SELECT cliente_id, categoria_id FROM fichas_tecnicas WHERE id_ficha=? LIMIT 1');
$stmt->bind_param('i', $id_ficha);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();
if (!$ficha) die('Ficha no encontrada.');

$cliente_id = (int)$ficha['cliente_id'];
$categoria_id = (int)$ficha['categoria_id'];
$correlativo = trim($_POST['correlativo_excel'] ?? '');
$tipo = trim($_POST['tipo_equipo'] ?? '');
$marca = trim($_POST['marca'] ?? '');
$modelo = trim($_POST['modelo'] ?? '');
$ip = trim($_POST['ip_equipo'] ?? '');
$serie = trim($_POST['numero_serie'] ?? '');
$ubicacion = trim($_POST['ubicacion'] ?? '');
$estado = trim($_POST['estado_equipo'] ?? 'ACTIVO');
$bitacora = trim($_POST['bitacora'] ?? '');
$fecha_bitacora = trim($_POST['fecha_bitacora'] ?? '');
$pass = trim($_POST['pass_equipo'] ?? '');
if ($tipo === '') die('El tipo de equipo es obligatorio.');
$serieParam = $serie === '' ? null : $serie;
$fechaParam = $fecha_bitacora === '' ? date('Y-m-d H:i:s') : date('Y-m-d H:i:s', strtotime($fecha_bitacora));
$fechaRegistro = date('Y-m-d');

try {
  if ($id_equipo > 0) {
    $stmtU = $conn->prepare("UPDATE equipos SET cliente_id=?, categoria_id=?, ficha_id=?, correlativo_excel=?, ip_equipo=?, tipo_equipo=?, marca=?, modelo=?, numero_serie=?, ubicacion=?, bitacora=?, fecha_bitacora=?, pass_equipo=?, estado_equipo=? WHERE id_equipo=? LIMIT 1");
    if (!$stmtU) die('Error SQL update: '.$conn->error.'<br>Ejecuta SQL/fichas_tecnicas_update_v4_crud.sql');
    $stmtU->bind_param('iiisssssssssssi', $cliente_id, $categoria_id, $id_ficha, $correlativo, $ip, $tipo, $marca, $modelo, $serieParam, $ubicacion, $bitacora, $fechaParam, $pass, $estado, $id_equipo);
    $stmtU->execute();
    header('Location: ft_ver_ficha.php?id_ficha='.$id_ficha.'&ok='.urlencode('Equipo actualizado correctamente.'));
    exit;
  }

  $estado_registro = 'ACTIVO';
  $stmtI = $conn->prepare("INSERT INTO equipos (cliente_id, categoria_id, ficha_id, correlativo_excel, ip_equipo, tipo_equipo, marca, modelo, numero_serie, fecha_registro, ubicacion, bitacora, fecha_bitacora, pass_equipo, estado_equipo, estado_registro) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
  if (!$stmtI) die('Error SQL insert: '.$conn->error.'<br>Ejecuta SQL/fichas_tecnicas_update_v4_crud.sql');
  $stmtI->bind_param('iiisssssssssssss', $cliente_id, $categoria_id, $id_ficha, $correlativo, $ip, $tipo, $marca, $modelo, $serieParam, $fechaRegistro, $ubicacion, $bitacora, $fechaParam, $pass, $estado, $estado_registro);
  $stmtI->execute();
  header('Location: ft_ver_ficha.php?id_ficha='.$id_ficha.'&ok='.urlencode('Equipo agregado correctamente.'));
  exit;
} catch (mysqli_sql_exception $e) {
  die('No se pudo guardar el equipo. Revisa si el número de serie ya existe. Detalle: '.htmlspecialchars($e->getMessage()));
}
