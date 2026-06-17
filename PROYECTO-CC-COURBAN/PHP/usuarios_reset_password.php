<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

function genPass($l=10){
  return substr(str_shuffle("ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789"),0,$l);
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die("ID inválido");

$temp = genPass();
$hash = password_hash($temp, PASSWORD_BCRYPT);

$stmt = $conn->prepare("UPDATE usuarios SET password=? WHERE id_usuario=?");
$stmt->bind_param("si", $hash, $id);
$stmt->execute();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reset Contraseña</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
  min-height:100vh;
  display:flex;
  align-items:center;
  justify-content:center;
  background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff, #fff);
}
.card{
  border-radius:18px;
  box-shadow:0 18px 45px rgba(10,79,163,.12);
}
</style>
</head>
<body>

<div class="card p-4 text-center">
  <h5>Nueva contraseña temporal</h5>
  <div class="alert alert-info fw-bold"><?=$temp?></div>
  <p class="small">Entrégala al usuario y pídale cambiarla.</p>
  <a href="usuarios_listado.php" class="btn btn-primary">Volver</a>
</div>

</body>
</html>
