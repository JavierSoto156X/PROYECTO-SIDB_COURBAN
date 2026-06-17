<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die("ID inválido");

$conn->query("
  UPDATE usuarios 
  SET estado = IF(estado=1,0,1)
  WHERE id_usuario = $id
");

header("Location: usuarios_listado.php");
exit;
