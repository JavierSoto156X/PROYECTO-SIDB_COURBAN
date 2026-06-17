<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$modulo_id = (int)($_GET['modulo_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("UPDATE it_modulo_campos SET estado = IF(estado='ACTIVO','INACTIVO','ACTIVO') WHERE id_campo_modulo=? AND modulo_id=?");
$stmt->bind_param('ii', $id, $modulo_id);
$stmt->execute();
$stmt->close();
it_log($conn, 'ACTUALIZAR', "Activó/desactivó campo IT #$id", 'it_modulo_campos');
it_redirect('it_campos.php?modulo_id='.$modulo_id.'&ok=Estado del campo actualizado');
