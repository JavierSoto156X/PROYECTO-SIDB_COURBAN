<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) { http_response_code(403); die('Acceso denegado.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: Dashboard.php'); exit; }

$id_ficha = (int)($_POST['id_ficha'] ?? 0);
$cliente_id = (int)($_POST['cliente_id'] ?? 0);
$categoria_id = (int)($_POST['categoria_id'] ?? 0);
$nombre = trim($_POST['nombre_dispositivo_principal'] ?? '');
$titulo = trim($_POST['titulo_ficha'] ?? '');
$ip = trim($_POST['ip_principal'] ?? '');
$marca_modelo = trim($_POST['marca_modelo_principal'] ?? '');
$fecha = trim($_POST['fecha_ficha'] ?? '');
$encargado = trim($_POST['encargado'] ?? '');
$hoja = trim($_POST['hoja_excel'] ?? 'Manual');
if ($titulo === '' && $nombre !== '') $titulo = 'FICHA TÉCNICA ' . $nombre;
if ($fecha === '') $fecha = null;

if ($cliente_id <= 0 || $categoria_id <= 0 || $nombre === '') die('Completa centro comercial, categoría y nombre del equipo principal.');

if ($id_ficha > 0) {
  $stmt = $conn->prepare("UPDATE fichas_tecnicas SET cliente_id=?, categoria_id=?, titulo_ficha=?, nombre_dispositivo_principal=?, hoja_excel=?, ip_principal=?, marca_modelo_principal=?, fecha_ficha=?, encargado=?, actualizado_en=NOW() WHERE id_ficha=? LIMIT 1");
  if (!$stmt) die('Error SQL: '.$conn->error);
  $stmt->bind_param('iisssssssi', $cliente_id, $categoria_id, $titulo, $nombre, $hoja, $ip, $marca_modelo, $fecha, $encargado, $id_ficha);
  $stmt->execute();
  header('Location: ft_ver_ficha.php?id_ficha='.$id_ficha.'&ok='.urlencode('Ficha actualizada correctamente.'));
  exit;
}

$archivo = 'Registro manual';
$origen = 'MANUAL';
$stmt = $conn->prepare("INSERT INTO fichas_tecnicas (cliente_id, categoria_id, titulo_ficha, nombre_dispositivo_principal, hoja_excel, ip_principal, marca_modelo_principal, fecha_ficha, encargado, archivo_origen, estado_ficha, origen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVO', ?)");
if (!$stmt) die('Error SQL: '.$conn->error.'<br>Ejecuta SQL/fichas_tecnicas_update_v4_crud.sql');
$stmt->bind_param('iisssssssss', $cliente_id, $categoria_id, $titulo, $nombre, $hoja, $ip, $marca_modelo, $fecha, $encargado, $archivo, $origen);
$stmt->execute();
$new_id = $conn->insert_id;
header('Location: ft_ver_ficha.php?id_ficha='.$new_id.'&ok='.urlencode('Ficha creada correctamente. Ahora puedes agregar equipos.'));
exit;
