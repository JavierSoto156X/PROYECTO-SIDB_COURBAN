<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';
$rol = trim($_SESSION['rol'] ?? '');
$can_edit = in_array($rol, ['Administrador','Técnico'], true);
$id_ficha = (int)($_GET['id_ficha'] ?? 0);
if ($id_ficha <= 0) die('Ficha inválida.');

$stmt = $conn->prepare("SELECT ft.*, c.nombre AS cliente_nombre, ce.nombre AS categoria_nombre FROM fichas_tecnicas ft INNER JOIN clientes c ON c.id_cliente = ft.cliente_id LEFT JOIN categorias_equipos ce ON ce.id_categoria = ft.categoria_id WHERE ft.id_ficha = ? LIMIT 1");
$stmt->bind_param('i', $id_ficha);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();
if (!$ficha) die('Ficha no encontrada.');

$stmt = $conn->prepare("SELECT * FROM equipos WHERE ficha_id = ? AND estado_registro = 'ACTIVO' ORDER BY CAST(correlativo_excel AS UNSIGNED), id_equipo ASC");
$stmt->bind_param('i', $id_ficha);
$stmt->execute();
$equipos = $stmt->get_result();

$title = 'Detalle de ficha técnica';
$subtitle = $ficha['cliente_nombre'] . ' · ' . $ficha['categoria_nombre'];
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="ft_fichas_cliente.php?id_cliente=<?php echo (int)$ficha['cliente_id']; ?>">← Volver a fichas</a>
  <a class="btn btn-outline-secondary" href="equipos_cliente.php?id_cliente=<?php echo (int)$ficha['cliente_id']; ?>">Inventario normal</a>
  <?php if ($can_edit): ?>
    <a class="btn btn-primary ms-auto" href="ft_equipo_form.php?id_ficha=<?php echo (int)$id_ficha; ?>">➕ Agregar equipo</a>
    <a class="btn btn-warning" href="ft_ficha_form.php?id_ficha=<?php echo (int)$id_ficha; ?>">Editar ficha</a>
    <a class="btn btn-outline-danger" href="ft_eliminar_ficha.php?id_ficha=<?php echo (int)$id_ficha; ?>">Eliminar / Dar baja ficha</a>
  <?php endif; ?>
</div>

<div class="p-3 bg-light border rounded-4 mb-3">
  <h4 class="fw-bold text-primary mb-1"><?php echo h(($ficha['nombre_dispositivo_principal'] ?? '') ?: $ficha['titulo_ficha']); ?></h4>
  <div class="hint">Título Excel: <?php echo h($ficha['titulo_ficha']); ?></div>
  <div class="hint mb-2">Hoja: <?php echo h($ficha['hoja_excel']); ?> · Archivo: <?php echo h($ficha['archivo_origen']); ?></div>
  <div class="row g-2 small">
    <div class="col-md-3"><strong>Equipo principal:</strong> <?php echo h($ficha['nombre_dispositivo_principal'] ?? ''); ?></div>
    <div class="col-md-3"><strong>IP principal:</strong> <?php echo h($ficha['ip_principal']); ?></div>
    <div class="col-md-3"><strong>Fecha:</strong> <?php echo h($ficha['fecha_ficha']); ?></div>
    <div class="col-md-3"><strong>Encargado:</strong> <?php echo h($ficha['encargado']); ?></div>
    <div class="col-md-3"><strong>Categoría:</strong> <?php echo h($ficha['categoria_nombre']); ?></div>
    <div class="col-12"><strong>Marca/Modelo principal:</strong> <?php echo h($ficha['marca_modelo_principal']); ?></div>
  </div>
</div>

<div class="mb-2"><input id="searchInput" class="form-control" placeholder="Buscar dentro de esta ficha..."></div>
<div class="table-responsive">
  <table class="table table-hover align-middle" id="equiposTable">
    <thead><tr><th>Canal/Corr.</th><th>Tipo</th><th>Marca</th><th>Modelo</th><th>IP</th><th>Serie</th><th>Ubicación</th><th>Estado</th><th>Bitácora</th><th>Fecha Bitácora</th><th>Contraseña</th><?php if ($can_edit): ?><th>Acciones</th><?php endif; ?></tr></thead>
    <tbody>
      <?php while ($e = $equipos->fetch_assoc()): ?>
        <tr>
          <td><?php echo h($e['correlativo_excel']); ?></td>
          <td><?php echo h($e['tipo_equipo']); ?></td>
          <td><?php echo h($e['marca']); ?></td>
          <td><?php echo h($e['modelo']); ?></td>
          <td><?php echo h($e['ip_equipo']); ?></td>
          <td><?php echo h($e['numero_serie']); ?></td>
          <td><?php echo h($e['ubicacion']); ?></td>
          <td><span class="badge bg-secondary"><?php echo h($e['estado_equipo']); ?></span></td>
          <td style="white-space:normal;min-width:260px;"><?php echo nl2br(h($e['bitacora'])); ?></td>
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
          <?php if ($can_edit): ?>
            <td class="d-flex gap-2 flex-wrap">
              <a class="btn btn-warning btn-sm" href="ft_equipo_form.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>">Editar</a>
              <a class="btn btn-outline-secondary btn-sm" href="traspasar_equipo.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$ficha['cliente_id']; ?>">Traspasar</a>
              <a class="btn btn-danger btn-sm" href="baja_equipo.php?id_equipo=<?php echo (int)$e['id_equipo']; ?>&id_cliente=<?php echo (int)$ficha['cliente_id']; ?>" onclick="return confirm('¿Dar de baja este equipo?');">Dar de baja</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script>
const search = document.getElementById('searchInput');
search.addEventListener('input', () => {
  const q = search.value.toLowerCase();
  document.querySelectorAll('#equiposTable tbody tr').forEach(tr => tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none');
});

(document.querySelectorAll('.toggle-pass') || []).forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.closest('.input-group').querySelector('.pass-field');
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? 'Ver' : 'Ocultar';
  });
});
</script>
<?php require_once __DIR__ . '/layout_bottom.php'; ?>
