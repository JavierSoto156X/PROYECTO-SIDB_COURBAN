<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

if (!isset($_GET['id_equipo'], $_GET['id_cliente'])) {
    die("Error: Datos insuficientes.");
}

$id_equipo  = (int)$_GET['id_equipo'];
$id_cliente = (int)$_GET['id_cliente'];

if ($id_equipo <= 0 || $id_cliente <= 0) {
    die("Error: Parámetros inválidos.");
}

$rol = trim($_SESSION['rol'] ?? '');
$can_edit = in_array($rol, ['Administrador','Técnico'], true);

// Obtener información del equipo
$stmt = $conn->prepare("
    SELECT e.id_equipo, e.tipo_equipo, e.marca, e.modelo, e.numero_serie,
           c.nombre AS cliente_nombre
    FROM equipos e
    INNER JOIN clientes c ON e.cliente_id = c.id_cliente
    WHERE e.id_equipo = ?
    LIMIT 1
");
$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$equipo = $stmt->get_result()->fetch_assoc();

if (!$equipo) {
    die("Error: Equipo no encontrado.");
}

// Obtener lista de mantenimientos
$stmt2 = $conn->prepare("
    SELECT id_mantenimiento, tipo_mantenimiento, descripcion,
           fecha_mantenimiento, tecnico, estado, observaciones
    FROM mantenimiento
    WHERE id_equipo = ?
    ORDER BY fecha_mantenimiento DESC
");
$stmt2->bind_param("i", $id_equipo);
$stmt2->execute();
$mantenimientos = $stmt2->get_result();

// Layout estándar
$title = "Mantenimientos del equipo";
$subtitle = $equipo['cliente_nombre'] . " · " . ($equipo['tipo_equipo'] . " - " . $equipo['marca'] . " " . $equipo['modelo']);
require_once __DIR__ . '/layout_top.php';

// Badge simple para estado mantenimiento
function badge_mant($estado){
    $e = strtolower(trim((string)$estado));
    $ok = ['completado','finalizado','terminado','activo','realizado','ok'];
    $pend = ['pendiente','en proceso','en revisión','en revision'];
    if (in_array($e, $ok, true)) return '<span class="badge bg-success">'.h($estado).'</span>';
    if (in_array($e, $pend, true)) return '<span class="badge bg-warning text-dark">'.h($estado).'</span>';
    return '<span class="badge bg-secondary">'.h($estado).'</span>';
}
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary"
     href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
    ← Volver a equipos
  </a>

  <?php if ($can_edit): ?>
    <a class="btn btn-primary ms-auto"
       href="mantenimiento_form.php?id_equipo=<?php echo (int)$id_equipo; ?>&id_cliente=<?php echo (int)$id_cliente; ?>">
      ➕ Nuevo mantenimiento
    </a>
  <?php endif; ?>
</div>

<div class="mb-2">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Historial de mantenimientos</h5>
  <div class="hint">
    Cliente: <strong><?php echo h($equipo['cliente_nombre']); ?></strong> ·
    Equipo: <strong><?php echo h($equipo['tipo_equipo'] . " - " . $equipo['marca'] . " " . $equipo['modelo']); ?></strong> ·
    Serie: <strong><?php echo h($equipo['numero_serie']); ?></strong>
  </div>
</div>

<div class="d-flex justify-content-end mb-2">
  <div style="max-width:360px;width:100%;">
    <input id="searchInput" class="form-control" placeholder="Buscar (tipo, técnico, estado, fecha...)">
  </div>
</div>

<div class="table-responsive mt-2">
  <table class="table table-hover align-middle" id="tablaMant">
    <thead>
      <tr>
        <th style="width:90px;">ID</th>
        <th style="width:160px;">Tipo</th>
        <th>Descripción</th>
        <th style="width:160px;">Fecha</th>
        <th style="width:170px;">Técnico</th>
        <th style="width:130px;">Estado</th>
        <th>Observaciones</th>
        <th style="width:90px;">PDF</th>
      </tr>
    </thead>

    <tbody>
      <?php while ($row = $mantenimientos->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$row['id_mantenimiento']; ?></td>
          <td><?php echo h($row['tipo_mantenimiento']); ?></td>
          <td><?php echo h($row['descripcion']); ?></td>
          <td><?php echo h($row['fecha_mantenimiento']); ?></td>
          <td><?php echo h($row['tecnico']); ?></td>
          <td><?php echo badge_mant($row['estado']); ?></td>
          <td style="max-width:260px;"><span class="hint"><?php echo h($row['observaciones']); ?></span></td>
          <td>
            <a class="btn btn-outline-secondary btn-sm"
               href="generar_pdf.php?id_mantenimiento=<?php echo (int)$row['id_mantenimiento']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>"
               target="_blank">
              PDF
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script>
document.getElementById("searchInput").addEventListener("keyup", function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll("#tablaMant tbody tr").forEach(tr => {
    tr.style.display = tr.innerText.toLowerCase().includes(q) ? "" : "none";
  });
});
</script>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
