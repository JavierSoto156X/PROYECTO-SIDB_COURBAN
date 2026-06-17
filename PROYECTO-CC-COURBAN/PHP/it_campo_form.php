<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$modulo_id = (int)($_GET['modulo_id'] ?? 0);
$modulo = it_get_modulo($conn, $modulo_id);
if (!$modulo) it_redirect('it_modulos.php?err=Módulo no encontrado');

$id = (int)($_GET['id'] ?? 0);
$campo = ['id_campo_modulo'=>0, 'nombre_campo'=>'', 'tipo_dato'=>'texto', 'orden'=>1, 'requerido'=>0, 'es_sensible'=>0, 'estado'=>'ACTIVO'];
if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM it_modulo_campos WHERE id_campo_modulo=? AND modulo_id=? LIMIT 1");
    $stmt->bind_param('ii', $id, $modulo_id);
    $stmt->execute();
    $campo = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$campo) it_redirect('it_campos.php?modulo_id='.$modulo_id.'&err=Campo no encontrado');
}

$title = $id > 0 ? 'Editar campo IT' : 'Nuevo campo IT';
$subtitle = 'Módulo: ' . $modulo['nombre_modulo'];
require_once 'layout_top.php';
?>

<form action="it_campo_guardar.php" method="POST" autocomplete="off">
  <input type="hidden" name="id_campo_modulo" value="<?php echo (int)$campo['id_campo_modulo']; ?>">
  <input type="hidden" name="modulo_id" value="<?php echo $modulo_id; ?>">

  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label fw-semibold">Nombre del campo</label>
      <input class="form-control" name="nombre_campo" value="<?php echo it_h($campo['nombre_campo']); ?>" placeholder="Ej: DIRECCION IP" required>
    </div>
    <div class="col-md-3">
      <label class="form-label fw-semibold">Tipo</label>
      <select class="form-select" name="tipo_dato">
        <?php foreach(['texto','numero','fecha','area','password'] as $tipo): ?>
          <option value="<?php echo $tipo; ?>" <?php echo $campo['tipo_dato']===$tipo?'selected':''; ?>><?php echo $tipo; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label fw-semibold">Orden</label>
      <input type="number" class="form-control" name="orden" value="<?php echo (int)$campo['orden']; ?>" min="1">
    </div>
    <div class="col-md-4">
      <label class="form-label fw-semibold">¿Requerido?</label>
      <select class="form-select" name="requerido">
        <option value="0" <?php echo (int)$campo['requerido']===0?'selected':''; ?>>No</option>
        <option value="1" <?php echo (int)$campo['requerido']===1?'selected':''; ?>>Sí</option>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label fw-semibold">¿Dato sensible?</label>
      <select class="form-select" name="es_sensible">
        <option value="0" <?php echo (int)$campo['es_sensible']===0?'selected':''; ?>>No</option>
        <option value="1" <?php echo (int)$campo['es_sensible']===1?'selected':''; ?>>Sí, cifrar/ocultar</option>
      </select>
      <div class="hint mt-1">Usar en claves, pass, contraseñas, tokens o usuarios críticos.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label fw-semibold">Estado</label>
      <select class="form-select" name="estado">
        <option value="ACTIVO" <?php echo $campo['estado']==='ACTIVO'?'selected':''; ?>>ACTIVO</option>
        <option value="INACTIVO" <?php echo $campo['estado']==='INACTIVO'?'selected':''; ?>>INACTIVO</option>
      </select>
    </div>
  </div>

  <div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary px-4">Guardar campo</button>
    <a class="btn btn-outline-secondary" href="it_campos.php?modulo_id=<?php echo $modulo_id; ?>">Volver</a>
  </div>
</form>

<?php require_once 'layout_bottom.php'; ?>
