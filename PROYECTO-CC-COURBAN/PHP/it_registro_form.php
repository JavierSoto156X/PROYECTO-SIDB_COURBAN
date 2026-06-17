<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$modulo_id = (int)($_GET['modulo_id'] ?? 0);
$modulo = it_get_modulo($conn, $modulo_id);
if (!$modulo) it_redirect('it_modulos.php?err=Módulo no encontrado');

$id = (int)($_GET['id'] ?? 0);
$registro = ['id_registro'=>0, 'modulo_id'=>$modulo_id, 'cliente_id'=>null, 'titulo'=>'', 'estado'=>'ACTIVO'];
if ($id > 0) {
    $registro = it_get_registro($conn, $id);
    if (!$registro || (int)$registro['modulo_id'] !== $modulo_id) it_redirect('it_registros.php?modulo_id='.$modulo_id.'&err=Registro no encontrado');
}

$clientes = $conn->query("SELECT id_cliente, nombre FROM clientes ORDER BY nombre ASC");

$stmt = $conn->prepare("SELECT * FROM it_modulo_campos WHERE modulo_id=? AND estado='ACTIVO' ORDER BY orden ASC, id_campo_modulo ASC");
$stmt->bind_param('i', $modulo_id);
$stmt->execute();
$campos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$valores = [];
if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM it_registro_campos WHERE registro_id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    while($v = $res->fetch_assoc()) $valores[$v['nombre_campo']] = $v;
    $stmt->close();
}

$title = $id > 0 ? 'Editar registro IT' : 'Nuevo registro IT';
$subtitle = 'Módulo: ' . $modulo['nombre_modulo'];
require_once 'layout_top.php';
?>

<?php if (count($campos) === 0): ?>
  <div class="alert alert-warning">Este módulo todavía no tiene campos configurados. Primero agrega campos para poder guardar registros.</div>
  <a class="btn btn-primary" href="it_campos.php?modulo_id=<?php echo $modulo_id; ?>">Configurar campos</a>
  <a class="btn btn-outline-secondary" href="it_registros.php?modulo_id=<?php echo $modulo_id; ?>">Volver</a>
<?php else: ?>

<form action="it_registro_guardar.php" method="POST" autocomplete="off">
  <input type="hidden" name="id_registro" value="<?php echo (int)$registro['id_registro']; ?>">
  <input type="hidden" name="modulo_id" value="<?php echo $modulo_id; ?>">

  <div class="row g-3 mb-3">
    <div class="col-md-5">
      <label class="form-label fw-semibold">Título / descripción corta</label>
      <input class="form-control" name="titulo" value="<?php echo it_h($registro['titulo']); ?>" placeholder="Ej: Router principal PM" required>
    </div>
    <div class="col-md-4">
      <label class="form-label fw-semibold">Centro comercial</label>
      <select class="form-select" name="cliente_id">
        <option value="">General / sin centro comercial</option>
        <?php while($cl = $clientes->fetch_assoc()): ?>
          <option value="<?php echo (int)$cl['id_cliente']; ?>" <?php echo (int)($registro['cliente_id'] ?? 0)===(int)$cl['id_cliente']?'selected':''; ?>><?php echo it_h($cl['nombre']); ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label fw-semibold">Estado</label>
      <select class="form-select" name="estado">
        <option value="ACTIVO" <?php echo $registro['estado']==='ACTIVO'?'selected':''; ?>>ACTIVO</option>
        <option value="INACTIVO" <?php echo $registro['estado']==='INACTIVO'?'selected':''; ?>>INACTIVO</option>
      </select>
    </div>
  </div>

  <div class="border rounded-4 p-3 bg-light mb-3">
    <div class="fw-bold mb-2" style="color:#0a4fa3;">Datos del listado</div>
    <div class="row g-3">
      <?php foreach($campos as $c): ?>
        <?php
          $nombre = $c['nombre_campo'];
          $v = $valores[$nombre]['valor_campo'] ?? '';
          $valor = (int)$c['es_sensible'] === 1 ? it_decrypt_value($v) : $v;
          $required = (int)$c['requerido'] === 1 ? 'required' : '';
          $inputName = 'campo_' . (int)$c['id_campo_modulo'];
        ?>
        <div class="col-md-6">
          <label class="form-label fw-semibold">
            <?php echo it_h($nombre); ?>
            <?php if ((int)$c['es_sensible'] === 1): ?><span class="badge bg-danger">Sensible</span><?php endif; ?>
          </label>

          <?php if ($c['tipo_dato'] === 'area'): ?>
            <textarea class="form-control" name="<?php echo $inputName; ?>" rows="3" <?php echo $required; ?>><?php echo it_h($valor); ?></textarea>
          <?php else: ?>
            <?php
              $type = 'text';
              if ($c['tipo_dato'] === 'numero') $type = 'number';
              if ($c['tipo_dato'] === 'fecha') $type = 'date';
              if ($c['tipo_dato'] === 'password') $type = it_can_view_sensitive() ? 'password' : 'text';
            ?>
            <input class="form-control" type="<?php echo $type; ?>" name="<?php echo $inputName; ?>" value="<?php echo it_h($valor); ?>" <?php echo $required; ?> <?php echo ((int)$c['es_sensible']===1 && !it_can_view_sensitive()) ? 'readonly placeholder="Dato sensible oculto"' : ''; ?>>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary px-4">Guardar registro</button>
    <a class="btn btn-outline-secondary" href="it_registros.php?modulo_id=<?php echo $modulo_id; ?>">Volver</a>
  </div>
</form>

<?php endif; ?>

<?php require_once 'layout_bottom.php'; ?>
