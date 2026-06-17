<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$id = (int)($_GET['id'] ?? 0);
$registro = it_get_registro($conn, $id);
if (!$registro) it_redirect('it_modulos.php?err=Registro no encontrado');

$stmt = $conn->prepare("SELECT c.nombre AS cliente_nombre FROM clientes c WHERE c.id_cliente=? LIMIT 1");
$cliente_nombre = 'General';
if (!empty($registro['cliente_id'])) {
    $stmt->bind_param('i', $registro['cliente_id']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) $cliente_nombre = $row['cliente_nombre'];
}
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM it_registro_campos WHERE registro_id=? ORDER BY id_valor ASC");
$stmt->bind_param('i', $id);
$stmt->execute();
$campos = $stmt->get_result();

if (it_can_view_sensitive()) {
    it_log($conn, 'VER', "Visualizó registro IT #$id del módulo {$registro['nombre_modulo']}", 'it_registros');
}

$title = 'Ver registro IT';
$subtitle = $registro['nombre_modulo'];
require_once 'layout_top.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;"><?php echo it_h($registro['titulo']); ?></h5>
    <div class="hint">Módulo: <?php echo it_h($registro['nombre_modulo']); ?> · Centro comercial: <?php echo it_h($cliente_nombre); ?></div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if (it_can_edit()): ?>
      <a class="btn btn-warning" href="it_registro_form.php?modulo_id=<?php echo (int)$registro['modulo_id']; ?>&id=<?php echo $id; ?>">Editar</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="it_registros.php?modulo_id=<?php echo (int)$registro['modulo_id']; ?>">Volver</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="border rounded-4 p-3 bg-light"><strong>Estado:</strong> <?php echo it_h($registro['estado']); ?></div></div>
  <div class="col-md-4"><div class="border rounded-4 p-3 bg-light"><strong>Creado:</strong> <?php echo it_h($registro['fecha_registro']); ?></div></div>
  <div class="col-md-4"><div class="border rounded-4 p-3 bg-light"><strong>Actualizado:</strong> <?php echo it_h($registro['fecha_actualizacion'] ?: 'Sin cambios'); ?></div></div>
</div>

<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th style="width:260px;">Campo</th>
        <th>Valor</th>
        <th style="width:130px;">Sensible</th>
      </tr>
    </thead>
    <tbody>
      <?php while($c = $campos->fetch_assoc()): ?>
        <?php $valor = it_display_value($c['valor_campo'], (int)$c['es_sensible']); ?>
        <tr>
          <td class="fw-semibold"><?php echo it_h($c['nombre_campo']); ?></td>
          <td>
            <?php if ((int)$c['es_sensible'] === 1 && it_can_view_sensitive()): ?>
              <input type="password" class="form-control form-control-sm campo-sensible" value="<?php echo it_h($valor); ?>" readonly>
              <button type="button" class="btn btn-outline-dark btn-sm mt-1" onclick="toggleSensitive(this)">Mostrar/Ocultar</button>
            <?php else: ?>
              <?php echo nl2br(it_h($valor)); ?>
            <?php endif; ?>
          </td>
          <td><?php echo (int)$c['es_sensible'] === 1 ? '<span class="badge bg-danger">Sí</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script>
function toggleSensitive(btn){
  const input = btn.parentElement.querySelector('input');
  input.type = input.type === 'password' ? 'text' : 'password';
}
</script>

<?php require_once 'layout_bottom.php'; ?>
