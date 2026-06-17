<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$modulo_id = (int)($_GET['modulo_id'] ?? 0);
$modulo = it_get_modulo($conn, $modulo_id);
if (!$modulo) it_redirect('it_modulos.php?err=Módulo no encontrado');

$stmt = $conn->prepare("SELECT id_campo_modulo, nombre_campo, es_sensible FROM it_modulo_campos WHERE modulo_id=? AND estado='ACTIVO' ORDER BY orden ASC, id_campo_modulo ASC LIMIT 4");
$stmt->bind_param('i', $modulo_id);
$stmt->execute();
$campos_preview = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT r.*, c.nombre AS cliente_nombre FROM it_registros r LEFT JOIN clientes c ON c.id_cliente=r.cliente_id WHERE r.modulo_id=? ORDER BY r.id_registro DESC");
$stmt->bind_param('i', $modulo_id);
$stmt->execute();
$registros = $stmt->get_result();

$ids = [];
$rows = [];
while($r = $registros->fetch_assoc()) { $rows[] = $r; $ids[] = (int)$r['id_registro']; }
$stmt->close();

$valores = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $sql = "SELECT registro_id, nombre_campo, valor_campo, es_sensible FROM it_registro_campos WHERE registro_id IN ($in)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while($v = $res->fetch_assoc()) {
        $valores[(int)$v['registro_id']][$v['nombre_campo']] = $v;
    }
    $stmt->close();
}

$title = 'Registros · ' . $modulo['nombre_modulo'];
$subtitle = 'Listado de registros guardados en el módulo IT';
require_once 'layout_top.php';
?>

<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success py-2"><?php echo it_h($_GET['ok']); ?></div><?php endif; ?>
<?php if (!empty($_GET['err'])): ?><div class="alert alert-danger py-2"><?php echo it_h($_GET['err']); ?></div><?php endif; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;"><?php echo it_h($modulo['nombre_modulo']); ?></h5>
    <div class="hint"><?php echo it_h($modulo['descripcion']); ?></div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if (it_can_edit()): ?>
      <a class="btn btn-primary" href="it_registro_form.php?modulo_id=<?php echo $modulo_id; ?>">➕ Nuevo registro</a>
    <?php endif; ?>
    <a class="btn btn-outline-dark" href="it_campos.php?modulo_id=<?php echo $modulo_id; ?>">Campos</a>
    <a class="btn btn-outline-secondary" href="it_modulos.php">Módulos</a>
  </div>
</div>

<div class="mb-3" style="max-width:420px;">
  <input id="buscador" class="form-control" placeholder="Buscar dentro del listado...">
</div>

<div class="table-responsive">
  <table class="table table-hover align-middle" id="tablaRegistros">
    <thead>
      <tr>
        <th style="width:80px;">ID</th>
        <th>Título</th>
        <th>Centro comercial</th>
        <?php foreach($campos_preview as $c): ?>
          <th><?php echo it_h($c['nombre_campo']); ?></th>
        <?php endforeach; ?>
        <th style="width:120px;">Estado</th>
        <th style="width:260px;">Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id_registro']; ?></td>
          <td class="fw-semibold"><?php echo it_h($r['titulo'] ?: 'Sin título'); ?></td>
          <td><?php echo it_h($r['cliente_nombre'] ?: 'General'); ?></td>
          <?php foreach($campos_preview as $c): ?>
            <?php $v = $valores[(int)$r['id_registro']][$c['nombre_campo']] ?? null; ?>
            <td><?php echo it_h($v ? it_display_value($v['valor_campo'], (int)$v['es_sensible']) : ''); ?></td>
          <?php endforeach; ?>
          <td><?php echo $r['estado']==='ACTIVO' ? '<span class="badge bg-success">ACTIVO</span>' : '<span class="badge bg-secondary">INACTIVO</span>'; ?></td>
          <td class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-primary btn-sm" href="it_ver_registro.php?id=<?php echo (int)$r['id_registro']; ?>">Ver</a>
            <?php if (it_can_edit()): ?>
              <a class="btn btn-warning btn-sm" href="it_registro_form.php?modulo_id=<?php echo $modulo_id; ?>&id=<?php echo (int)$r['id_registro']; ?>">Editar</a>
              <a class="btn btn-danger btn-sm" href="it_eliminar_registro.php?id=<?php echo (int)$r['id_registro']; ?>" onclick="return confirm('¿Seguro que deseas eliminar este registro?');">Eliminar</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
const buscador = document.getElementById('buscador');
const tbody = document.querySelector('#tablaRegistros tbody');
buscador.addEventListener('input', () => {
  const q = buscador.value.toLowerCase();
  Array.from(tbody.rows).forEach(row => row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none');
});
</script>

<?php require_once 'layout_bottom.php'; ?>
