<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$id = (int)($_POST['id_registro'] ?? 0);
$modulo_id = (int)($_POST['modulo_id'] ?? 0);
$titulo = trim($_POST['titulo'] ?? '');
$cliente_id_raw = trim($_POST['cliente_id'] ?? '');
$cliente_id = $cliente_id_raw === '' ? null : (int)$cliente_id_raw;
$estado = $_POST['estado'] ?? 'ACTIVO';
$user_id = (int)($_SESSION['user_id'] ?? 0);

$modulo = it_get_modulo($conn, $modulo_id);
if (!$modulo) it_redirect('it_modulos.php?err=Módulo no encontrado');
if ($titulo === '') it_redirect('it_registros.php?modulo_id='.$modulo_id.'&err=El título es obligatorio');
if (!in_array($estado, ['ACTIVO','INACTIVO'], true)) $estado = 'ACTIVO';

$stmt = $conn->prepare("SELECT * FROM it_modulo_campos WHERE modulo_id=? AND estado='ACTIVO' ORDER BY orden ASC, id_campo_modulo ASC");
$stmt->bind_param('i', $modulo_id);
$stmt->execute();
$campos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach($campos as $c) {
    $name = 'campo_' . (int)$c['id_campo_modulo'];
    $value = trim($_POST[$name] ?? '');
    if ((int)$c['requerido'] === 1 && $value === '') {
        it_redirect('it_registro_form.php?modulo_id='.$modulo_id.($id>0?'&id='.$id:'').'&err=' . urlencode('El campo '.$c['nombre_campo'].' es obligatorio'));
    }
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE it_registros SET cliente_id=?, titulo=?, estado=?, actualizado_por=? WHERE id_registro=? AND modulo_id=?");
    $stmt->bind_param('issiii', $cliente_id, $titulo, $estado, $user_id, $id, $modulo_id);
    $stmt->execute();
    $stmt->close();
    $registro_id = $id;
    it_log($conn, 'ACTUALIZAR', "Actualizó registro IT #$registro_id del módulo {$modulo['nombre_modulo']}", 'it_registros');
} else {
    $stmt = $conn->prepare("INSERT INTO it_registros (modulo_id, cliente_id, titulo, estado, creado_por) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('iissi', $modulo_id, $cliente_id, $titulo, $estado, $user_id);
    $stmt->execute();
    $registro_id = $stmt->insert_id;
    $stmt->close();
    it_log($conn, 'CREAR', "Creó registro IT #$registro_id del módulo {$modulo['nombre_modulo']}", 'it_registros');
}

foreach($campos as $c) {
    $campo_id = (int)$c['id_campo_modulo'];
    $nombre = $c['nombre_campo'];
    $name = 'campo_' . $campo_id;
    $value = trim($_POST[$name] ?? '');
    $sensible = (int)$c['es_sensible'];

    // Si no tiene permiso para ver sensibles y está editando, no sobreescribir claves ocultas.
    if ($sensible === 1 && !it_can_view_sensitive() && $id > 0) {
        continue;
    }

    if ($sensible === 1) {
        $value = it_encrypt_value($value);
    }

    $stmt = $conn->prepare("INSERT INTO it_registro_campos (registro_id, campo_modulo_id, nombre_campo, valor_campo, es_sensible)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE campo_modulo_id=VALUES(campo_modulo_id), valor_campo=VALUES(valor_campo), es_sensible=VALUES(es_sensible)");
    $stmt->bind_param('iissi', $registro_id, $campo_id, $nombre, $value, $sensible);
    $stmt->execute();
    $stmt->close();
}

it_redirect('it_registros.php?modulo_id='.$modulo_id.'&ok=Registro guardado correctamente');
