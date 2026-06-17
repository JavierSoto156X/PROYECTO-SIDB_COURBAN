<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// Solo Admin/Técnico pueden registrar
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) {
    http_response_code(403);
    die("Acceso denegado.");
}

if (!isset($_GET['id_equipo'])) {
    die("Error: No se proporcionó el ID del equipo.");
}

$id_equipo  = (int)$_GET['id_equipo'];
$id_cliente = isset($_GET['id_cliente']) ? (int)$_GET['id_cliente'] : 0;

if ($id_equipo <= 0) {
    die("Error: ID de equipo inválido.");
}

// Obtener datos del equipo
$stmt = $conn->prepare("
    SELECT tipo_equipo, marca, modelo, numero_serie, cliente_id
    FROM equipos
    WHERE id_equipo = ?
    LIMIT 1
");
$stmt->bind_param("i", $id_equipo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Equipo no encontrado.");
}

$equipo = $result->fetch_assoc();

// Si no vino id_cliente, usar el del equipo
if ($id_cliente <= 0 && !empty($equipo['cliente_id'])) {
    $id_cliente = (int)$equipo['cliente_id'];
}

// Procesar el formulario al enviar
$err = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tipo_mantenimiento  = trim($_POST['tipo_mantenimiento'] ?? '');
    $descripcion         = trim($_POST['descripcion'] ?? '');
    $fecha_mantenimiento = trim($_POST['fecha_mantenimiento'] ?? '');
    $tecnico             = trim($_POST['tecnico'] ?? '');
    $observaciones       = trim($_POST['observaciones'] ?? '');

    if ($tipo_mantenimiento === '' || $descripcion === '' || $fecha_mantenimiento === '' || $tecnico === '') {
        $err = "Completa los campos obligatorios.";
    } else {
        $stmtInsert = $conn->prepare("
            INSERT INTO mantenimiento (id_equipo, tipo_mantenimiento, descripcion, fecha_mantenimiento, tecnico, observaciones)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtInsert->bind_param(
            "isssss",
            $id_equipo,
            $tipo_mantenimiento,
            $descripcion,
            $fecha_mantenimiento,
            $tecnico,
            $observaciones
        );

        if ($stmtInsert->execute()) {
            // ✅ Redirigir al listado correcto (plural) y manteniendo id_cliente
            header("Location: mantenimientos_equipos.php?id_equipo=".(int)$id_equipo."&id_cliente=".(int)$id_cliente."&ok=1");
            exit;
        } else {
            $err = "Error al guardar el mantenimiento.";
        }
    }
}

// Layout estándar
$title = "Registrar mantenimiento";
$subtitle = ($equipo['tipo_equipo'] . " · " . $equipo['marca'] . " " . $equipo['modelo']);
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary"
     href="mantenimientos_equipos.php?id_equipo=<?php echo (int)$id_equipo; ?>&id_cliente=<?php echo (int)$id_cliente; ?>">
    ← Volver a mantenimientos
  </a>
</div>

<div class="mb-3">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Nuevo mantenimiento</h5>
  <div class="hint">
    Equipo: <strong><?php echo h($equipo['tipo_equipo']); ?></strong> ·
    <strong><?php echo h($equipo['marca'] . " " . $equipo['modelo']); ?></strong> ·
    Serie: <strong><?php echo h($equipo['numero_serie']); ?></strong>
  </div>
</div>

<?php if (!empty($err)): ?>
  <div class="alert alert-danger py-2"><?php echo h($err); ?></div>
<?php endif; ?>

<form method="POST" action="" autocomplete="off">
  <div class="row g-3">

    <div class="col-md-6">
      <label class="form-label fw-semibold">Tipo de mantenimiento <span class="text-danger">*</span></label>
      <select name="tipo_mantenimiento" class="form-select" required>
        <option value="">Seleccione...</option>
        <?php
          $tipos = ['Preventivo','Correctivo','Instalación','Otro'];
          $selTipo = $_POST['tipo_mantenimiento'] ?? '';
          foreach ($tipos as $t):
            $sel = ($selTipo === $t) ? 'selected' : '';
        ?>
          <option value="<?php echo h($t); ?>" <?php echo $sel; ?>><?php echo h($t); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="hint mt-1">Selecciona el tipo para estandarizar reportes.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Fecha de mantenimiento <span class="text-danger">*</span></label>
      <input type="date" name="fecha_mantenimiento" class="form-control" required
             value="<?php echo h($_POST['fecha_mantenimiento'] ?? ''); ?>">
      <div class="hint mt-1">Fecha en la que se realizó el trabajo.</div>
    </div>

    <div class="col-md-12">
      <label class="form-label fw-semibold">Descripción del trabajo realizado <span class="text-danger">*</span></label>
      <textarea name="descripcion" class="form-control" rows="4" required
                placeholder="Describe las tareas realizadas..."><?php echo h($_POST['descripcion'] ?? ''); ?></textarea>
      <div class="hint mt-1">Mientras más claro, mejor para auditoría y reportes.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Técnico responsable <span class="text-danger">*</span></label>
      <input type="text" name="tecnico" class="form-control" required
             placeholder="Nombre del técnico"
             value="<?php echo h($_POST['tecnico'] ?? ''); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Observaciones (opcional)</label>
      <input type="text" name="observaciones" class="form-control"
             placeholder="Notas u observaciones"
             value="<?php echo h($_POST['observaciones'] ?? ''); ?>">
      <div class="hint mt-1">Ej: “Se recomienda reemplazar cableado / revisión en 30 días”.</div>
    </div>

  </div>

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a class="btn btn-outline-secondary"
       href="mantenimientos_equipos.php?id_equipo=<?php echo (int)$id_equipo; ?>&id_cliente=<?php echo (int)$id_cliente; ?>">
      Cancelar
    </a>

    <button type="submit" class="btn btn-primary ms-auto px-4">
      Guardar mantenimiento
    </button>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
