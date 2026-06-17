<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$modulo_id = (int)($_GET['modulo_id'] ?? 0);
$modulo = it_get_modulo($conn, $modulo_id);
if (!$modulo) it_redirect('it_modulos.php?err=Módulo no encontrado');

$stmt = $conn->prepare("SELECT * FROM it_modulo_campos WHERE modulo_id=? ORDER BY orden ASC, id_campo_modulo ASC");
$stmt->bind_param('i', $modulo_id);
$stmt->execute();
$campos = $stmt->get_result();

$title = 'Campos · ' . $modulo['nombre_modulo'];
$subtitle = 'Configuración de columnas para el formulario del módulo';
require_once 'layout_top.php';
?>

<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success py-2"><?php echo it_h($_GET['ok']); ?></div><?php endif; ?>
<?php if (!empty($_GET['err'])): ?><div class="alert alert-danger py-2"><?php echo it_h($_GET['err']); ?></div><?php endif; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Campos de <?php echo it_h($modulo['nombre_modulo']); ?></h5>
    <div class="hint">Estos campos aparecen en el formulario de nuevos registros.</div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-primary" href="it_campo_form.php?modulo_id=<?php echo $modulo_id; ?>">➕ Nuevo campo</a>
    <a class="btn btn-outline-primary" href="it_registros.php?modulo_id=<?php echo $modulo_id; ?>">Registros</a>
    <a class="btn btn-outline-secondary" href="it_modulos.php">Módulos</a>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-hover align-middle">
    <thead>
      <tr>
        <th style="width:80px;">Orden</th>
        <th>Campo</th>
        <th style="width:120px;">Tipo</th>
        <th style="width:120px;">Requerido</th>
        <th style="width:130px;">Sensible</th>
        <th style="width:120px;">Estado</th>
        <th style="width:180px;">Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php while($c = $campos->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$c['orden']; ?></td>
          <td class="fw-semibold"><?php echo it_h($c['nombre_campo']); ?></td>
          <td><?php echo it_h($c['tipo_dato']); ?></td>
          <td><?php echo (int)$c['requerido'] === 1 ? '<span class="badge bg-primary">Sí</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
          <td><?php echo (int)$c['es_sensible'] === 1 ? '<span class="badge bg-danger">Sí</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
          <td><?php echo $c['estado'] === 'ACTIVO' ? '<span class="badge bg-success">ACTIVO</span>' : '<span class="badge bg-secondary">INACTIVO</span>'; ?></td>
          <td class="d-flex gap-2 flex-wrap">
            <a class="btn btn-warning btn-sm" href="it_campo_form.php?modulo_id=<?php echo $modulo_id; ?>&id=<?php echo (int)$c['id_campo_modulo']; ?>">Editar</a>
            <a class="btn btn-outline-danger btn-sm" href="it_campo_toggle.php?modulo_id=<?php echo $modulo_id; ?>&id=<?php echo (int)$c['id_campo_modulo']; ?>" onclick="return confirm('¿Deseas activar/desactivar este campo?');">Estado</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="hint mt-3">Nota: si desactivas un campo, los valores históricos no se eliminan; solo deja de aparecer en nuevos formularios.</div>

<?php require_once 'layout_bottom.php'; ?>
