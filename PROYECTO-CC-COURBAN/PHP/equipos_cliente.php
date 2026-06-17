<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

if (!isset($_GET['id_cliente'])) die("Error: No se proporcionó el cliente.");
$id_cliente = (int)($_GET['id_cliente']);
if ($id_cliente <= 0) die("Error: Cliente inválido.");

$rol = trim($_SESSION['rol'] ?? '');
$can_edit = in_array($rol, ['Administrador','Técnico'], true);

$stmt = $conn->prepare("SELECT nombre, ubicacion, estado FROM clientes WHERE id_cliente = ? LIMIT 1");
if (!$stmt) die("Error SQL clientes: " . $conn->error);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$clienteRes = $stmt->get_result();
if ($clienteRes->num_rows === 0) die("Cliente no encontrado.");
$cliente = $clienteRes->fetch_assoc();

$stmt2 = $conn->prepare("
    SELECT 
      e.id_equipo,
      e.categoria_id,
      e.ficha_id,
      e.correlativo_excel,
      e.ip_equipo,
      e.tipo_equipo,
      e.marca,
      e.modelo,
      e.numero_serie,
      e.ubicacion,
      e.bitacora,
      e.fecha_bitacora,
      e.pass_equipo,
      e.estado_equipo,
      e.estado_registro,
      COALESCE(ce.nombre, 'Sin categoría') AS categoria_nombre,
      ft.titulo_ficha,
      ft.nombre_dispositivo_principal,
      ft.ip_principal,
      ft.marca_modelo_principal,
      ft.hoja_excel
    FROM equipos e
    LEFT JOIN categorias_equipos ce ON ce.id_categoria = e.categoria_id
    LEFT JOIN fichas_tecnicas ft ON ft.id_ficha = e.ficha_id AND COALESCE(ft.estado_ficha, 'ACTIVO') = 'ACTIVO'
    WHERE e.cliente_id = ? AND e.estado_registro = 'ACTIVO'
    ORDER BY categoria_nombre ASC, ft.id_ficha ASC, CAST(e.correlativo_excel AS UNSIGNED), e.tipo_equipo ASC, e.id_equipo DESC
");
if (!$stmt2) die("Error SQL equipos: " . $conn->error . "<br>Si acabas de copiar este archivo, ejecuta primero SQL/fichas_tecnicas_schema.sql");

$stmt2->bind_param("i", $id_cliente);
$stmt2->execute();
$equiposRes = $stmt2->get_result();

$grupos = [];
$ordenCats = [];
while ($row = $equiposRes->fetch_assoc()) {
    $catName = trim((string)$row['categoria_nombre']);
    if ($catName === '') $catName = 'Sin categoría';
    if (!isset($grupos[$catName])) { $grupos[$catName] = []; $ordenCats[] = $catName; }
    $fichaKey = $row['ficha_id'] ? ('ficha_' . (int)$row['ficha_id']) : 'sin_ficha';
    if (!isset($grupos[$catName][$fichaKey])) {
        $grupos[$catName][$fichaKey] = [
            'id_ficha' => (int)($row['ficha_id'] ?? 0),
            'titulo' => $row['titulo_ficha'] ?: 'Equipos sin ficha técnica',
            'nombre_dispositivo' => $row['nombre_dispositivo_principal'] ?? '',
            'ip_principal' => $row['ip_principal'] ?? '',
            'marca_modelo_principal' => $row['marca_modelo_principal'] ?? '',
            'hoja_excel' => $row['hoja_excel'] ?? '',
            'equipos' => []
        ];
    }
    $grupos[$catName][$fichaKey]['equipos'][] = $row;
}
$categorias = $ordenCats;

$title = "Equipos del cliente";
$subtitle = ($cliente['nombre'] ?? '') . " · " . ($cliente['ubicacion'] ?? '');
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="Dashboard.php">← Volver al Dashboard</a>
  <a class="btn btn-outline-secondary" href="ft_fichas_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">Ver fichas técnicas</a>
  <?php if ($can_edit): ?>
    <a class="btn btn-primary ms-auto" href="nuevo_equipo.php?id_cliente=<?php echo (int)$id_cliente; ?>">➕ Registrar nuevo equipo</a>
    <a class="btn btn-primary" href="ft_ficha_form.php?id_cliente=<?php echo (int)$id_cliente; ?>">➕ Nueva ficha</a>
    <a class="btn btn-success" href="ft_importar_fichas.php">📥 Importar fichas Excel</a>
    <a class="btn btn-outline-secondary" href="equipos_baja.php?id_cliente=<?php echo (int)$id_cliente; ?>">Ver equipos dados de baja</a>
  <?php endif; ?>
</div>

<div class="mb-2">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Equipos · <?php echo h($cliente['nombre']); ?></h5>
  <div class="hint">Ubicación: <strong><?php echo h($cliente['ubicacion']); ?></strong> · Estado cliente: <strong><?php echo h($cliente['estado']); ?></strong> · Rol: <strong><?php echo h($rol); ?></strong></div>
</div>

<div class="d-flex justify-content-end mb-2"><div style="max-width:360px;width:100%;"><input id="searchInput" class="form-control" placeholder="Buscar en la pestaña actual..." /></div></div>

<?php if (empty($categorias)): ?>
  <div class="alert alert-info py-2">No hay equipos activos registrados para este cliente.</div>
<?php else: ?>
  <ul class="nav nav-tabs" id="catTabs" role="tablist">
    <?php foreach ($categorias as $i => $cat): 
      $totalCat = 0; foreach ($grupos[$cat] as $g) $totalCat += count($g['equipos']); ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $i===0?'active':''; ?>" data-bs-toggle="tab" data-bs-target="#pane-<?php echo $i; ?>" type="button" role="tab">
          <?php echo h($cat); ?> <span class="badge bg-secondary ms-1"><?php echo $totalCat; ?></span>
        </button>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content pt-3" id="catTabContent">
    <?php foreach ($categorias as $i => $cat): ?>
      <div class="tab-pane fade <?php echo $i===0?'show active':''; ?>" id="pane-<?php echo $i; ?>" role="tabpanel">
        <?php foreach ($grupos[$cat] as $ficha): ?>
          <div class="card mb-3 border-0 shadow-sm" style="border-radius:16px;">
            <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <strong style="color:#0a4fa3;"><?php echo h(($ficha['nombre_dispositivo'] ?? '') ?: $ficha['titulo']); ?></strong>
                <span class="badge bg-primary ms-2">Equipo principal</span>
                <div class="hint">Título Excel: <?php echo h($ficha['titulo']); ?> · Hoja: <?php echo h($ficha['hoja_excel']); ?> · IP principal: <?php echo h($ficha['ip_principal']); ?> · Marca/Modelo: <?php echo h($ficha['marca_modelo_principal']); ?></div>
              </div>
              <?php if ($ficha['id_ficha']): ?>
                <div class="d-flex gap-2 flex-wrap">
                  <a class="btn btn-outline-primary btn-sm" href="ft_ver_ficha.php?id_ficha=<?php echo (int)$ficha['id_ficha']; ?>">Ver ficha</a>
                  <?php if ($can_edit): ?>
                    <a class="btn btn-warning btn-sm" href="ft_ficha_form.php?id_ficha=<?php echo (int)$ficha['id_ficha']; ?>">Editar ficha</a>
                    <a class="btn btn-primary btn-sm" href="ft_equipo_form.php?id_ficha=<?php echo (int)$ficha['id_ficha']; ?>">Agregar equipo</a>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover align-middle equiposTable mb-0">
                  <thead><tr><th style="width:90px;">Canal/Corr.</th><th style="width:160px;">Tipo</th><th style="width:120px;">Marca</th><th style="width:170px;">Modelo</th><th style="width:130px;">IP</th><th style="width:170px;">Serie</th><th>Ubicación</th><th style="width:110px;">Estado</th><th style="min-width:260px;">Bitácora</th><th style="width:140px;">Fecha Bitácora</th><th style="width:170px;">Contraseña</th><th style="width:270px;">Acciones</th></tr></thead>
                  <tbody>
                    <?php foreach ($ficha['equipos'] as $e): ?>
                      <tr>
                        <td><?php echo h($e['correlativo_excel']); ?></td>
                        <td><?php echo h($e['tipo_equipo']); ?></td>
                        <td><?php echo h($e['marca']); ?></td>
                        <td><?php echo h($e['modelo']); ?></td>
                        <td><?php echo h($e['ip_equipo']); ?></td>
                        <td><?php echo h($e['numero_serie']); ?></td>
                        <td><?php echo h($e['ubicacion']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo h($e['estado_equipo']); ?></span></td>
                        <td style="white-space:normal;min-width:260px;"><div class="small"><?php echo nl2br(h($e['bitacora'])); ?></div></td>
                        <td><?php echo h($e['fecha_bitacora']); ?></td>
                        <td>
                          <?php if (!empty($e['pass_equipo'])): ?>
                            <div class="input-group input-group-sm" style="min-width:155px;">
                              <input type="password" class="form-control pass-field" value="<?php echo h($e['pass_equipo']); ?>" readonly>
                              <button type="button" class="btn btn-outline-secondary toggle-pass">Ver</button>
                            </div>
                          <?php else: ?>
                            <span class="text-muted">—</span>
                          <?php endif; ?>
                        </td>
                        <td class="d-flex gap-2 flex-wrap">
                          <a class="btn btn-outline-primary btn-sm" href="mantenimientos_equipos.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>">Mantenimientos</a>
                          <?php if ($can_edit): ?>
                            <a class="btn btn-warning btn-sm" href="ft_equipo_form.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>">Editar</a>
                            <a class="btn btn-outline-secondary btn-sm" href="traspasar_equipo.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>">Traspasar</a>
                            <a class="btn btn-danger btn-sm" href="baja_equipo.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$id_cliente; ?>" onclick="return confirm('¿Dar de baja este equipo?');">Dar de baja</a>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
const search = document.getElementById("searchInput");
search.addEventListener("input", () => {
  const q = search.value.toLowerCase();
  const activePane = document.querySelector(".tab-pane.active");
  if (!activePane) return;
  activePane.querySelectorAll("tbody tr").forEach(tr => tr.style.display = tr.innerText.toLowerCase().includes(q) ? "" : "none");
});

// Mostrar/ocultar contraseña por fila
(document.querySelectorAll('.toggle-pass') || []).forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.closest('.input-group').querySelector('.pass-field');
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? 'Ver' : 'Ocultar';
  });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>
