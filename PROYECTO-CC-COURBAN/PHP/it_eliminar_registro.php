<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$id = (int)($_GET['id'] ?? 0);
$registro = it_get_registro($conn, $id);
if (!$registro) it_redirect('it_modulos.php?err=Registro no encontrado');
$modulo_id = (int)$registro['modulo_id'];

$stmt = $conn->prepare("DELETE FROM it_registros WHERE id_registro=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
it_log($conn, 'ELIMINAR', "Eliminó registro IT #$id del módulo {$registro['nombre_modulo']}", 'it_registros');
it_redirect('it_registros.php?modulo_id='.$modulo_id.'&ok=Registro eliminado correctamente');
