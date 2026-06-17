<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$id = (int)($_POST['id_campo_modulo'] ?? 0);
$modulo_id = (int)($_POST['modulo_id'] ?? 0);
$nombre = trim($_POST['nombre_campo'] ?? '');
$tipo = $_POST['tipo_dato'] ?? 'texto';
$orden = max(1, (int)($_POST['orden'] ?? 1));
$requerido = (int)($_POST['requerido'] ?? 0) === 1 ? 1 : 0;
$es_sensible = (int)($_POST['es_sensible'] ?? 0) === 1 ? 1 : 0;
$estado = $_POST['estado'] ?? 'ACTIVO';

if (!it_get_modulo($conn, $modulo_id)) it_redirect('it_modulos.php?err=Módulo no encontrado');
if ($nombre === '') it_redirect('it_campos.php?modulo_id='.$modulo_id.'&err=El nombre del campo es obligatorio');
if (!in_array($tipo, ['texto','numero','fecha','area','password'], true)) $tipo = 'texto';
if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) $estado = 'ACTIVO';
if ($tipo === 'password') $es_sensible = 1;

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE it_modulo_campos SET nombre_campo=?, tipo_dato=?, orden=?, requerido=?, es_sensible=?, estado=? WHERE id_campo_modulo=? AND modulo_id=?");
    $stmt->bind_param('ssiiisii', $nombre, $tipo, $orden, $requerido, $es_sensible, $estado, $id, $modulo_id);
    $stmt->execute();
    $stmt->close();
    it_log($conn, 'ACTUALIZAR', "Actualizó campo IT: $nombre", 'it_modulo_campos');
    it_redirect('it_campos.php?modulo_id='.$modulo_id.'&ok=Campo actualizado correctamente');
}

$stmt = $conn->prepare("INSERT INTO it_modulo_campos (modulo_id, nombre_campo, tipo_dato, orden, requerido, es_sensible, estado) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param('issiiis', $modulo_id, $nombre, $tipo, $orden, $requerido, $es_sensible, $estado);
if (!$stmt->execute()) {
    $err = $conn->errno === 1062 ? 'Ya existe un campo con ese nombre en este módulo' : 'No se pudo guardar el campo';
    $stmt->close();
    it_redirect('it_campos.php?modulo_id='.$modulo_id.'&err=' . urlencode($err));
}
$stmt->close();
it_log($conn, 'CREAR', "Creó campo IT: $nombre", 'it_modulo_campos');
it_redirect('it_campos.php?modulo_id='.$modulo_id.'&ok=Campo creado correctamente');
