<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// Solo Admin/Técnico
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) {
    http_response_code(403);
    die("Acceso denegado.");
}

// Params
$id_equipo  = (int)($_GET['id_equipo'] ?? ($_POST['id_equipo'] ?? 0));
$id_cliente = (int)($_GET['id_cliente'] ?? ($_POST['id_cliente'] ?? 0));

if ($id_equipo <= 0 || $id_cliente <= 0) {
    die("Error: Parámetros inválidos.");
}


$stmt = $conn->prepare("
    SELECT 
        e.id_equipo,
        e.tipo_equipo,
        e.marca,
        e.modelo,
        e.numero_serie,
        e.ubicacion,
        e.estado_equipo,
        e.estado_registro,
        COALESCE(c.nombre, '') AS cliente_nombre
    FROM equipos e
    LEFT JOIN clientes c ON c.id_cliente = e.cliente_id
    WHERE e.id_equipo = ?
    LIMIT 1
");
if (!$stmt) die("Error SQL: " . $conn->error);

$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$equipo = $stmt->get_result()->fetch_assoc();

if (!$equipo) {
    header("Location: equipos_cliente.php?id_cliente={$id_cliente}&err=" . urlencode("Equipo no encontrado"));
    exit;
}

// Si ya está en BAJA, no repetir
if (strtoupper(trim((string)$equipo['estado_registro'])) === 'BAJA') {
    header("Location: equipos_baja.php?id_cliente={$id_cliente}&ok=" . urlencode("Este equipo ya está dado de baja"));
    exit;
}

$err = "";

// Procesar confirmación (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'confirmar_baja') {

    // (Opcional) motivo
    $motivo = trim($_POST['motivo'] ?? '');

    // Detectar si existen columnas fecha_baja / motivo_baja
    $hasFechaBaja = false;
    $hasMotivoBaja = false;

    $colsRes = $conn->query("SHOW COLUMNS FROM equipos");
    if ($colsRes) {
        while ($c = $colsRes->fetch_assoc()) {
            $col = strtolower($c['Field']);
            if ($col === 'fecha_baja') $hasFechaBaja = true;
            if ($col === 'motivo_baja') $hasMotivoBaja = true;
        }
    }

    if ($hasFechaBaja && $hasMotivoBaja) {
        $stmtU = $conn->prepare("
            UPDATE equipos
            SET estado_registro = 'BAJA', fecha_baja = NOW(), motivo_baja = ?
            WHERE id_equipo = ?
            LIMIT 1
        ");
        if (!$stmtU) die("Error SQL update: " . $conn->error);
        $stmtU->bind_param("si", $motivo, $id_equipo);

    } elseif ($hasFechaBaja) {
        $stmtU = $conn->prepare("
            UPDATE equipos
            SET estado_registro = 'BAJA', fecha_baja = NOW()
            WHERE id_equipo = ?
            LIMIT 1
        ");
        if (!$stmtU) die("Error SQL update: " . $conn->error);
        $stmtU->bind_param("i", $id_equipo);

    } else {
        $stmtU = $conn->prepare("
            UPDATE equipos
            SET estado_registro = 'BAJA'
            WHERE id_equipo = ?
            LIMIT 1
        ");
        if (!$stmtU) die("Error SQL update: " . $conn->error);
        $stmtU->bind_param("i", $id_equipo);
    }

    if (!$stmtU->execute()) {
        $err = "No se pudo dar de baja el equipo. Intenta de nuevo.";
    } else {
        header("Location: equipos_cliente.php?id_cliente={$id_cliente}&ok=" . urlencode("Equipo dado de baja correctamente"));
        exit;
    }
}

// Layout estándar
$title = "Dar de baja equipo #{$id_equipo}";
$subtitle = "SIDB_CC · Courban";
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
    ← Volver a equipos
  </a>
</div>

<div class="mb-3">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Confirmar baja de equipo</h5>
  <div class="hint">
    Cliente: <strong><?php echo h($equipo['cliente_nombre']); ?></strong> ·
    Rol: <strong><?php echo h($rol); ?></strong>
  </div>
</div>

<?php if ($err): ?>
  <div class="alert alert-danger py-2"><?php echo h($err); ?></div>
<?php endif; ?>

<div class="alert alert-warning">
  <strong>Atención:</strong> Dar de baja ocultará este equipo del listado principal (activos).
  Podrás verlo en <em>“equipos dados de baja”</em>.
</div>

<div class="card" style="border-radius:14px; box-shadow:0 10px 30px rgba(10,79,163,.08);">
  <div class="card-body">
    <div class="row g-2">
      <div class="col-md-6">
        <div class="hint">Equipo</div>
        <div class="fw-semibold"><?php echo h($equipo['tipo_equipo']); ?></div>
      </div>
      <div class="col-md-6">
        <div class="hint">Marca / Modelo</div>
        <div class="fw-semibold"><?php echo h($equipo['marca'] . " · " . $equipo['modelo']); ?></div>
      </div>
      <div class="col-md-6">
        <div class="hint">Serie</div>
        <div class="fw-semibold"><?php echo h($equipo['numero_serie']); ?></div>
      </div>
      <div class="col-md-6">
        <div class="hint">Ubicación</div>
        <div class="fw-semibold"><?php echo h($equipo['ubicacion']); ?></div>
      </div>
      <div class="col-md-6">
        <div class="hint">Estado del equipo</div>
        <span class="badge bg-secondary"><?php echo h($equipo['estado_equipo']); ?></span>
      </div>
      <div class="col-md-6">
        <div class="hint">Registro</div>
        <span class="badge bg-success"><?php echo h($equipo['estado_registro']); ?></span>
      </div>
    </div>

    <hr class="my-3">

    <form method="POST" autocomplete="off">
      <input type="hidden" name="id_equipo" value="<?php echo (int)$id_equipo; ?>">
      <input type="hidden" name="id_cliente" value="<?php echo (int)$id_cliente; ?>">
      <input type="hidden" name="accion" value="confirmar_baja">

      <div class="mb-3">
        <label class="form-label fw-semibold">Motivo (opcional)</label>
        <textarea name="motivo" class="form-control" rows="3"
          placeholder="Ej: Equipo sustituido, obsoleto, se trasladó a bodega..."></textarea>
        <div class="hint mt-1">Si tu tabla tiene columnas de baja, se guardará; si no, no afecta.</div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary"
           href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
          Cancelar
        </a>

        <button class="btn btn-danger ms-auto px-4"
                onclick="return confirm('¿Confirmas dar de baja este equipo?');">
          Dar de baja
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
