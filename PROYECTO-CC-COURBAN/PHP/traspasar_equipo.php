<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// Validar rol (solo Admin y Técnico)
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) {
    http_response_code(403);
    die("Acceso denegado.");
}

// Parámetros requeridos
$id_equipo  = (int)($_GET['id_equipo'] ?? 0);
$id_cliente = (int)($_GET['id_cliente'] ?? 0);

if ($id_equipo <= 0 || $id_cliente <= 0) {
    die("Parámetros inválidos.");
}

// =========================
// Cargar equipo + cliente origen
// =========================
$stmt = $conn->prepare("
    SELECT 
      e.id_equipo,
      e.cliente_id,
      e.tipo_equipo,
      e.marca,
      e.modelo,
      e.numero_serie,
      e.ubicacion,
      e.bitacora,
      e.estado_registro,
      c.nombre AS cliente_nombre,
      c.ubicacion AS cliente_ubicacion
    FROM equipos e
    INNER JOIN clientes c ON e.cliente_id = c.id_cliente
    WHERE e.id_equipo = ?
    LIMIT 1
");
$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$equipo = $stmt->get_result()->fetch_assoc();

if (!$equipo) {
    die("Equipo no encontrado.");
}

// Validar pertenencia
if ((int)$equipo['cliente_id'] !== $id_cliente) {
    die("El equipo no pertenece al cliente indicado.");
}

// Validar estado del registro del equipo
if (isset($equipo['estado_registro']) && strtoupper(trim($equipo['estado_registro'])) !== 'ACTIVO') {
    die("Solo se pueden traspasar equipos activos.");
}

// =========================
// Listar clientes destino (ACTIVOS)
// =========================
// ✅ Ahora estado es 1 (activo)
$clientes = $conn->prepare("
    SELECT id_cliente, nombre, ubicacion, estado
    FROM clientes
    WHERE estado = 1
      AND id_cliente <> ?
    ORDER BY nombre ASC
");
if (!$clientes) {
    die("Error SQL clientes: " . $conn->error);
}
$clientes->bind_param("i", $id_cliente);
$clientes->execute();
$clientesRes = $clientes->get_result();

$err = '';

// =========================
// PROCESAR TRASPASO
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_equipo_post  = (int)($_POST['id_equipo'] ?? 0);
    $id_origen_post  = (int)($_POST['id_cliente_origen'] ?? 0);
    $id_destino_post = (int)($_POST['id_cliente_destino'] ?? 0);
    $nueva_ubicacion = trim($_POST['nueva_ubicacion'] ?? '');

    if ($id_equipo_post <= 0 || $id_origen_post <= 0 || $id_destino_post <= 0) {
        $err = "Datos incompletos.";
    } elseif ($id_destino_post === $id_origen_post) {
        $err = "El cliente destino debe ser diferente.";
    } else {

        // Validar cliente destino (debe estar activo = 1)
        $stmtC = $conn->prepare("SELECT nombre, ubicacion, estado FROM clientes WHERE id_cliente = ? LIMIT 1");
        $stmtC->bind_param("i", $id_destino_post);
        $stmtC->execute();
        $dest = $stmtC->get_result()->fetch_assoc();

        if (!$dest) {
            $err = "Cliente destino no encontrado.";
        } elseif ((int)$dest['estado'] !== 1) {
            $err = "Cliente destino inactivo.";
        } else {

            // Bitácora
            date_default_timezone_set("America/Guatemala");
            $now = date("Y-m-d H:i:s");
            $usuarioSesion = $_SESSION['username'] ?? 'sistema';

            $nota = "[{$now}] Traspaso: {$equipo['cliente_nombre']} (#{$id_origen_post}) → {$dest['nombre']} (#{$id_destino_post}) por {$usuarioSesion}.";
            $bitacoraNueva = trim(($equipo['bitacora'] ?? '') . "\n" . $nota);

            $ubicacionFinal = ($nueva_ubicacion !== '') ? $nueva_ubicacion : ($equipo['ubicacion'] ?? '');

            // UPDATE
            $stmtU = $conn->prepare("
                UPDATE equipos
                SET cliente_id = ?, ubicacion = ?, bitacora = ?, fecha_bitacora = ?
                WHERE id_equipo = ? AND cliente_id = ?
                LIMIT 1
            ");
            $stmtU->bind_param(
                "isssii",
                $id_destino_post,
                $ubicacionFinal,
                $bitacoraNueva,
                $now,
                $id_equipo_post,
                $id_origen_post
            );

            if (!$stmtU->execute()) {
                $err = "Error al traspasar el equipo.";
            } elseif ($stmtU->affected_rows <= 0) {
                $err = "No se realizó el traspaso.";
            } else {
                header("Location: equipos_cliente.php?id_cliente=" . $id_destino_post . "&ok=" . urlencode("Equipo traspasado correctamente"));
                exit;
            }
        }
    }
}

// =========================
// Layout
// =========================
$title = "Traspasar equipo";
$subtitle = $equipo['cliente_nombre'] . " · " . $equipo['cliente_ubicacion'];
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex mb-3">
  <a class="btn btn-outline-primary"
     href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
    ← Volver a equipos
  </a>
</div>

<h5 style="color:#0a4fa3;font-weight:800;">Traspasar equipo</h5>

<div class="hint mb-3">
  Equipo <strong>#<?php echo (int)$equipo['id_equipo']; ?></strong> ·
  Serie <strong><?php echo h($equipo['numero_serie']); ?></strong> ·
  Cliente actual <strong><?php echo h($equipo['cliente_nombre']); ?></strong>
</div>

<?php if ($err): ?>
  <div class="alert alert-danger py-2"><?php echo h($err); ?></div>
<?php endif; ?>

<form method="POST" autocomplete="off">
  <input type="hidden" name="id_equipo" value="<?php echo (int)$id_equipo; ?>">
  <input type="hidden" name="id_cliente_origen" value="<?php echo (int)$id_cliente; ?>">

  <div class="row g-3">

    <div class="col-md-6">
      <label class="form-label fw-semibold">Cliente origen</label>
      <input class="form-control" value="<?php echo h($equipo['cliente_nombre']); ?>" readonly>
      <div class="hint mt-1"><?php echo h($equipo['cliente_ubicacion']); ?></div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Cliente destino</label>
      <select name="id_cliente_destino" class="form-select" required>
        <option value="">Seleccione…</option>
        <?php while($c = $clientesRes->fetch_assoc()): ?>
          <option value="<?php echo (int)$c['id_cliente']; ?>">
            <?php echo h($c['nombre']); ?> — <?php echo h($c['ubicacion']); ?>
          </option>
        <?php endwhile; ?>
      </select>
      <div class="hint mt-1">Solo aparecen clientes <strong>activos</strong>.</div>
    </div>

    <div class="col-md-12">
      <label class="form-label fw-semibold">Nueva ubicación (opcional)</label>
      <input type="text" name="nueva_ubicacion" class="form-control"
             placeholder="Si se deja vacío, se conserva la actual">
      <div class="hint mt-1">
        Ubicación actual: <strong><?php echo h($equipo['ubicacion']); ?></strong>
      </div>
    </div>

    <div class="col-md-12">
      <div class="p-3 rounded-3" style="background:#fff3cd;border:1px solid #ffe69c;">
        Este movimiento quedará registrado en la bitácora del equipo.
      </div>
    </div>

  </div>

  <div class="d-flex gap-2 mt-4">
    <a class="btn btn-outline-secondary"
       href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">
      Cancelar
    </a>

    <button class="btn btn-primary ms-auto px-4"
            onclick="return confirm('¿Confirmas el traspaso del equipo?');">
      Confirmar traspaso
    </button>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
