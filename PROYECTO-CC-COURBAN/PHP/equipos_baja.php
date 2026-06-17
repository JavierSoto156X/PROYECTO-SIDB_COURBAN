<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

if (!isset($_GET['id_cliente'])) {
    die("Error: No se proporcionó el cliente.");
}
$id_cliente = (int)($_GET['id_cliente'] ?? 0);
if ($id_cliente <= 0) {
    die("Error: Cliente inválido.");
}

$rol = trim($_SESSION['rol'] ?? '');
$can_edit = in_array($rol, ['Administrador','Técnico'], true);

// ✅ Cliente
$stmt = $conn->prepare("SELECT nombre, ubicacion, estado FROM clientes WHERE id_cliente = ? LIMIT 1");
if (!$stmt) die("Error SQL clientes: " . $conn->error);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$clienteRes = $stmt->get_result();
if ($clienteRes->num_rows === 0) die("Cliente no encontrado.");
$cliente = $clienteRes->fetch_assoc();

// ✅ Equipos NO activos (dados de baja / fuera de ACTIVO)
$stmt2 = $conn->prepare("
    SELECT 
      e.id_equipo,
      e.categoria_id,
      e.tipo_equipo,
      e.marca,
      e.modelo,
      e.numero_serie,
      e.ubicacion,
      e.bitacora,
      e.fecha_bitacora,
      e.estado_equipo,
      e.estado_registro,
      COALESCE(ce.nombre, 'Sin categoría') AS categoria_nombre
    FROM equipos e
    LEFT JOIN categorias_equipos ce ON ce.id_categoria = e.categoria_id
    WHERE e.cliente_id = ?
      AND e.estado_registro <> 'ACTIVO'
    ORDER BY categoria_nombre ASC, e.tipo_equipo ASC, e.id_equipo DESC
");
if (!$stmt2) die("Error SQL equipos baja: " . $conn->error);

$stmt2->bind_param("i", $id_cliente);
$stmt2->execute();
$equiposRes = $stmt2->get_result();

// ✅ Agrupar por pestañas (categoría real)
$grupos = [];
$ordenCats = [];
while ($row = $equiposRes->fetch_assoc()) {
    $catName = trim((string)$row['categoria_nombre']);
    if ($catName === '') $catName = 'Sin categoría';

    if (!isset($grupos[$catName])) {
        $grupos[$catName] = [];
        $ordenCats[] = $catName;
    }
    $grupos[$catName][] = $row;
}
$categorias = $ordenCats;

// Layout estándar
$title = "Equipos dados de baja";
$subtitle = ($cliente['nombre'] ?? '') . " · " . ($cliente['ubicacion'] ?? '');
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
    ← Volver a equipos activos
  </a>

  <?php if ($can_edit): ?>
    <a class="btn btn-primary ms-auto"
       href="nuevo_equipo.php?id_cliente=<?php echo (int)$id_cliente; ?>">
      ➕ Registrar nuevo equipo
    </a>
  <?php endif; ?>
</div>

<div class="mb-2">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">
    Equipos dados de baja · <?php echo h($cliente['nombre']); ?>
  </h5>
  <div class="hint">
    Ubicación: <strong><?php echo h($cliente['ubicacion']); ?></strong> ·
    Estado cliente: <strong><?php echo h($cliente['estado']); ?></strong> ·
    Rol: <strong><?php echo h($rol); ?></strong>
  </div>
</div>

<?php if (!empty($_GET['ok'])): ?>
  <div class="alert alert-success py-2"><?php echo h($_GET['ok']); ?></div>
<?php endif; ?>
<?php if (!empty($_GET['err'])): ?>
  <div class="alert alert-danger py-2"><?php echo h($_GET['err']); ?></div>
<?php endif; ?>

<div class="d-flex justify-content-end mb-2">
  <div style="max-width:360px;width:100%;">
    <input id="searchInput" class="form-control" placeholder="Buscar en la pestaña actual..." />
  </div>
</div>

<?php if (empty($categorias)): ?>
  <div class="alert alert-info py-2">No hay equipos dados de baja para este cliente.</div>
<?php else: ?>

  <!-- ✅ Tabs por Categoría -->
  <ul class="nav nav-tabs" id="catTabs" role="tablist">
    <?php foreach ($categorias as $i => $cat): ?>
      <?php $active = ($i === 0) ? 'active' : ''; ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $active; ?>"
                id="tab-<?php echo $i; ?>"
                data-bs-toggle="tab"
                data-bs-target="#pane-<?php echo $i; ?>"
                type="button" role="tab"
                aria-controls="pane-<?php echo $i; ?>"
                aria-selected="<?php echo ($i===0)?'true':'false'; ?>">
          <?php echo h($cat); ?>
          <span class="badge bg-secondary ms-1"><?php echo count($grupos[$cat]); ?></span>
        </button>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content pt-3" id="catTabContent">
    <?php foreach ($categorias as $i => $cat): ?>
      <?php $active = ($i === 0) ? 'show active' : ''; ?>
      <div class="tab-pane fade <?php echo $active; ?>" id="pane-<?php echo $i; ?>" role="tabpanel"
           aria-labelledby="tab-<?php echo $i; ?>">

        <div class="table-responsive">
          <table class="table table-hover align-middle equiposTable">
            <thead>
              <tr>
                <th style="width:90px;">ID</th>
                <th style="width:170px;">Tipo</th>
                <th style="width:140px;">Marca</th>
                <th style="width:160px;">Modelo</th>
                <th style="width:170px;">Serie</th>
                <th>Ubicación</th>
                <th style="width:140px;">Estado</th>
                <th style="width:160px;">Registro</th>
                <th style="width:310px;">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($grupos[$cat] as $e): ?>
                <tr>
                  <td><?php echo (int)$e['id_equipo']; ?></td>
                  <td><?php echo h($e['tipo_equipo']); ?></td>
                  <td><?php echo h($e['marca']); ?></td>
                  <td><?php echo h($e['modelo']); ?></td>
                  <td><?php echo h($e['numero_serie']); ?></td>
                  <td><?php echo h($e['ubicacion']); ?></td>
                  <td><span class="badge bg-secondary"><?php echo h($e['estado_equipo']); ?></span></td>
                  <td>
                    <span class="badge bg-danger"><?php echo h($e['estado_registro']); ?></span>
                  </td>

                  <td class="d-flex gap-2 flex-wrap">
                    <a class="btn btn-outline-primary btn-sm"
                       href="mantenimientos_equipos.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>">
                      Mantenimientos
                    </a>

                    <?php if ($can_edit): ?>
                      <!-- Reactivar (usa tu baja_equipo.php como toggle) -->
                      <a class="btn btn-success btn-sm"
                         href="baja_equipo.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>"
                         onclick="return confirm('¿Deseas reactivar este equipo?');">
                        Reactivar
                      </a>

                      <a class="btn btn-outline-danger btn-sm"
                         href="eliminar_equipo.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>"
                         onclick="return confirm('¿Eliminar este equipo definitivamente?');">
                        Eliminar
                      </a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      </div>
    <?php endforeach; ?>
  </div>

<?php endif; ?>

<script>
// ✅ Filtro SOLO para tabla de pestaña activa
const search = document.getElementById("searchInput");
search.addEventListener("input", () => {
  const q = search.value.toLowerCase();
  const activePane = document.querySelector(".tab-pane.active");
  if (!activePane) return;
  const rows = activePane.querySelectorAll("tbody tr");
  rows.forEach(tr => {
    tr.style.display = tr.innerText.toLowerCase().includes(q) ? "" : "none";
  });
});
</script>

<!-- ✅ Bootstrap JS necesario para que funcionen las pestañas -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ✅ Bonus: al cambiar de pestaña, reinicia el buscador y muestra filas otra vez
document.getElementById('catTabs')?.addEventListener('shown.bs.tab', () => {
  const input = document.getElementById('searchInput');
  if (!input) return;
  input.value = '';
  const activePane = document.querySelector(".tab-pane.active");
  if (!activePane) return;
  activePane.querySelectorAll("tbody tr").forEach(tr => tr.style.display = "");
});
</script>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
