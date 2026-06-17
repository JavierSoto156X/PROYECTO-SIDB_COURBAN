<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// Solo Admin/Técnico pueden editar
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) {
    http_response_code(403);
    die("Acceso denegado.");
}

// Verificar parámetros
if (!isset($_GET['id_equipo'], $_GET['id_cliente'])) {
    die("Error: Parámetros inválidos.");
}

$id_equipo  = (int)$_GET['id_equipo'];
$id_cliente = (int)$_GET['id_cliente'];

if ($id_equipo <= 0 || $id_cliente <= 0) {
    die("Error: Parámetros inválidos.");
}

// ✅ Cargar categorías para el select
$cats = $conn->query("SELECT id_categoria, nombre FROM categorias_equipos ORDER BY nombre ASC");
if (!$cats) die("Error SQL categorías: " . $conn->error);

// Obtener datos actuales del equipo (✅ incluye categoria_id)
$stmt = $conn->prepare("
    SELECT categoria_id, tipo_equipo, marca, modelo, numero_serie, ubicacion, 
           bitacora, fecha_bitacora, estado_equipo
    FROM equipos
    WHERE id_equipo = ?
    LIMIT 1
");
$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Error: equipo no encontrado.");
}

$equipo = $res->fetch_assoc();

// Layout estándar
$title = "Editar equipo #{$id_equipo}";
$subtitle = "SIDB_CC · Courban";
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
    ← Volver a equipos
  </a>
</div>

<div class="mb-3">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Editar equipo</h5>
  <div class="hint">
    ID equipo: <strong><?php echo (int)$id_equipo; ?></strong>
    <?php if (!empty($equipo['fecha_bitacora'])): ?>
      · Última bitácora: <strong><?php echo h($equipo['fecha_bitacora']); ?></strong>
    <?php endif; ?>
  </div>
</div>

<form action="actualizar_equipo.php" method="POST" autocomplete="off">
  <input type="hidden" name="id_equipo" value="<?php echo (int)$id_equipo; ?>">
  <input type="hidden" name="id_cliente" value="<?php echo (int)$id_cliente; ?>">

  <div class="row g-3">

    <!-- ✅ NUEVO: Categoría -->
    <div class="col-md-6">
      <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
      <select name="categoria_id" class="form-select" required>
        <option value="">Seleccione…</option>
        <?php while($c = $cats->fetch_assoc()): ?>
          <option value="<?php echo (int)$c['id_categoria']; ?>"
            <?php echo ((int)$equipo['categoria_id'] === (int)$c['id_categoria']) ? 'selected' : ''; ?>>
            <?php echo h($c['nombre']); ?>
          </option>
        <?php endwhile; ?>
      </select>
      <div class="hint mt-1">Define en qué pestaña aparecerá el equipo.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Tipo de equipo <span class="text-danger">*</span></label>
      <input type="text" name="tipo_equipo" class="form-control" required
             value="<?php echo h($equipo['tipo_equipo']); ?>">
      <div class="hint mt-1">Ej: Cámara, NVR, Switch, UPS…</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Marca <span class="text-danger">*</span></label>
      <input type="text" name="marca" class="form-control" required
             value="<?php echo h($equipo['marca']); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Modelo <span class="text-danger">*</span></label>
      <input type="text" name="modelo" class="form-control" required
             value="<?php echo h($equipo['modelo']); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Número de serie <span class="text-danger">*</span></label>
      <input type="text" name="numero_serie" class="form-control" required
             value="<?php echo h($equipo['numero_serie']); ?>">
      <div class="hint mt-1">Procura mantener el formato original.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Ubicación <span class="text-danger">*</span></label>
      <input type="text" name="ubicacion" class="form-control" required
             value="<?php echo h($equipo['ubicacion']); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Estado del equipo <span class="text-danger">*</span></label>
      <select name="estado_equipo" class="form-select" required>
        <?php
          $estados = ['Activo','En Revisión','Dañado','Fuera de Servicio'];
          foreach ($estados as $e):
            $sel = ($equipo['estado_equipo'] === $e) ? 'selected' : '';
        ?>
          <option value="<?php echo h($e); ?>" <?php echo $sel; ?>>
            <?php echo h($e); ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="hint mt-1">Esto se usa para priorizar y filtrar mantenimientos.</div>
    </div>

    <div class="col-md-12">
      <label class="form-label fw-semibold">Bitácora (opcional)</label>
      <textarea name="bitacora" class="form-control" rows="3"
                placeholder="Notas o cambios relevantes..."><?php echo h($equipo['bitacora']); ?></textarea>
      <div class="hint mt-1">Ej: “Se actualizó firmware / se cambió fuente / se reubicó a…”</div>
    </div>

  </div>

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>" class="btn btn-outline-secondary">
      Cancelar
    </a>

    <button type="submit" class="btn btn-primary ms-auto px-4">
      Guardar cambios
    </button>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
