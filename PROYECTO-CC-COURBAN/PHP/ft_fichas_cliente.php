<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

$rol = trim($_SESSION['rol'] ?? '');
$can_edit = in_array($rol, ['Administrador','Técnico'], true);
$id_cliente = isset($_GET['id_cliente']) ? (int)$_GET['id_cliente'] : 0;

$clientes = $conn->query("SELECT id_cliente, nombre FROM clientes ORDER BY nombre ASC");
if ($id_cliente <= 0) {
    $first = $conn->query("SELECT id_cliente FROM clientes ORDER BY id_cliente ASC LIMIT 1");
    if ($r = $first->fetch_assoc()) $id_cliente = (int)$r['id_cliente'];
}

$stmt = $conn->prepare("SELECT nombre, ubicacion FROM clientes WHERE id_cliente = ? LIMIT 1");
$stmt->bind_param('i', $id_cliente);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();

$sql = "
SELECT ft.*, ce.nombre AS categoria_nombre,
       COUNT(e.id_equipo) AS total_equipos
FROM fichas_tecnicas ft
LEFT JOIN categorias_equipos ce ON ce.id_categoria = ft.categoria_id
LEFT JOIN equipos e ON e.ficha_id = ft.id_ficha AND e.estado_registro = 'ACTIVO'
WHERE ft.cliente_id = ? AND COALESCE(ft.estado_ficha, 'ACTIVO') = 'ACTIVO'
GROUP BY ft.id_ficha
ORDER BY categoria_nombre ASC, ft.id_ficha ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id_cliente);
$stmt->execute();
$res = $stmt->get_result();
$grupos = [];
while ($row = $res->fetch_assoc()) {
    $cat = $row['categoria_nombre'] ?: 'Sin categoría';
    if (!isset($grupos[$cat])) $grupos[$cat] = [];
    $grupos[$cat][] = $row;
}
$categorias = array_keys($grupos);

$title = 'Fichas técnicas importadas';
$subtitle = ($cliente['nombre'] ?? 'Centro comercial') . ' · equipos agrupados por categoría y ficha';
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="Dashboard.php">← Dashboard</a>
  <?php if ($can_edit): ?><a class="btn btn-success" href="ft_ficha_form.php?id_cliente=<?php echo (int)$id_cliente; ?>">➕ Nueva ficha manual</a><a class="btn btn-primary" href="ft_importar_fichas.php">📥 Importar fichas Excel</a><?php endif; ?>
  <a class="btn btn-outline-secondary" href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">Ver inventario normal</a>
</div>

<form class="row g-2 mb-3" method="get">
  <div class="col-md-6">
    <select class="form-select" name="id_cliente" onchange="this.form.submit()">
      <?php mysqli_data_seek($clientes, 0); while ($c = $clientes->fetch_assoc()): ?>
        <option value="<?php echo (int)$c['id_cliente']; ?>" <?php echo ((int)$c['id_cliente']===$id_cliente)?'selected':''; ?>><?php echo h($c['nombre']); ?></option>
      <?php endwhile; ?>
    </select>
  </div>
</form>

<?php if (!$cliente): ?>
  <div class="alert alert-warning">Cliente no encontrado.</div>
<?php elseif (empty($categorias)): ?>
  <div class="alert alert-info">Todavía no hay fichas técnicas importadas para este centro comercial.</div>
<?php else: ?>
  <ul class="nav nav-tabs" id="fichaTabs" role="tablist">
    <?php foreach ($categorias as $i => $cat): ?>
      <li class="nav-item" role="presentation">
        <button class="nav-link <?php echo $i===0?'active':''; ?>" data-bs-toggle="tab" data-bs-target="#fc<?php echo $i; ?>" type="button">
          <?php echo h($cat); ?> <span class="badge bg-secondary ms-1"><?php echo count($grupos[$cat]); ?></span>
        </button>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="tab-content pt-3">
    <?php foreach ($categorias as $i => $cat): ?>
      <div class="tab-pane fade <?php echo $i===0?'show active':''; ?>" id="fc<?php echo $i; ?>">
        <div class="row g-3">
          <?php foreach ($grupos[$cat] as $f): ?>
            <div class="col-lg-6">
              <div class="card h-100 border-0 shadow-sm" style="border-radius:16px;">
                <div class="card-body">
                  <h5 class="fw-bold text-primary mb-1"><?php echo h(($f['nombre_dispositivo_principal'] ?? '') ?: $f['titulo_ficha']); ?></h5>
                  <div class="hint">Título Excel: <?php echo h($f['titulo_ficha']); ?></div>
                  <div class="hint mb-2">Hoja: <?php echo h($f['hoja_excel']); ?> · Archivo: <?php echo h($f['archivo_origen']); ?></div>
                  <div class="row g-2 small mb-3">
                    <div class="col-md-6"><strong>IP principal:</strong> <?php echo h($f['ip_principal']); ?></div>
                    <div class="col-md-6"><strong>Fecha:</strong> <?php echo h($f['fecha_ficha']); ?></div>
                    <div class="col-md-6"><strong>Encargado:</strong> <?php echo h($f['encargado']); ?></div>
                    <div class="col-md-6"><strong>Equipos:</strong> <span class="badge bg-primary"><?php echo (int)$f['total_equipos']; ?></span></div>
                    <div class="col-12"><strong>Marca/Modelo principal:</strong> <?php echo h($f['marca_modelo_principal']); ?></div>
                  </div>
                  <div class="d-flex gap-2 flex-wrap">
                    <a class="btn btn-outline-primary btn-sm" href="ft_ver_ficha.php?id_ficha=<?php echo (int)$f['id_ficha']; ?>">Ver equipos</a>
                    <?php if ($can_edit): ?>
                      <a class="btn btn-warning btn-sm" href="ft_ficha_form.php?id_ficha=<?php echo (int)$f['id_ficha']; ?>">Editar ficha</a>
                      <a class="btn btn-outline-danger btn-sm" href="ft_eliminar_ficha.php?id_ficha=<?php echo (int)$f['id_ficha']; ?>">Eliminar / baja</a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>
