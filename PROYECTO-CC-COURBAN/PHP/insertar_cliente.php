<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// Solo Admin / Técnico
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) {
    http_response_code(403);
    die("Acceso denegado.");
}

$mensaje = "";
$tipoMsg = "danger";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre    = trim($_POST['nombre'] ?? '');
    $ubicacion = trim($_POST['ubicacion'] ?? '');
    $estado    = trim($_POST['estado'] ?? '');

    if ($nombre === "" || $ubicacion === "" || $estado === "") {
        $mensaje = "Todos los campos son obligatorios.";
    } else {

        // Imagen por defecto
        $imagen_nombre = "default.jpg";

        if (!empty($_FILES['imagen']['name'])) {

            $archivo = $_FILES['imagen']['name'];
            $tmp     = $_FILES['imagen']['tmp_name'];
            $ext     = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));

            $ext_permitidas = ['jpg','jpeg','png','gif'];

            if (!in_array($ext, $ext_permitidas, true)) {
                $mensaje = "Formato de imagen no permitido.";
            } else {
                $nuevo_nombre = "cliente_" . time() . "." . $ext;
                $destino_dir  = __DIR__ . "/../uploads/";
                $destino      = $destino_dir . $nuevo_nombre;

                if (!is_dir($destino_dir)) {
                    mkdir($destino_dir, 0775, true);
                }

                if (move_uploaded_file($tmp, $destino)) {
                    $imagen_nombre = $nuevo_nombre;
                } else {
                    $mensaje = "No se pudo subir la imagen.";
                }
            }
        }

        if ($mensaje === "") {
            $stmt = $conn->prepare("
                INSERT INTO clientes (nombre, ubicacion, estado, imagen)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("ssss", $nombre, $ubicacion, $estado, $imagen_nombre);

            if ($stmt->execute()) {
                header("Location: Dashboard.php?ok=cliente");
                exit;
            } else {
                $mensaje = "Error al insertar cliente.";
            }
        }
    }
}

// Layout estándar
$title = "Registrar nuevo cliente";
$subtitle = "SIDB_CC · Courban";
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="Dashboard.php" class="btn btn-outline-primary">
    ← Volver al Dashboard
  </a>
</div>

<div class="mb-3">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Nuevo cliente</h5>
  <div class="hint">Registra un nuevo cliente en el sistema.</div>
</div>

<?php if ($mensaje): ?>
  <div class="alert alert-<?php echo $tipoMsg; ?> py-2">
    <?php echo h($mensaje); ?>
  </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" autocomplete="off">

  <div class="row g-3">

    <div class="col-md-6">
      <label class="form-label fw-semibold">Nombre del cliente <span class="text-danger">*</span></label>
      <input type="text" name="nombre" class="form-control"
             placeholder="Ej: Plaza Magdalena"
             value="<?php echo h($_POST['nombre'] ?? ''); ?>" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Ubicación <span class="text-danger">*</span></label>
      <input type="text" name="ubicacion" class="form-control"
             placeholder="Ej: 2a Avenida Zona 1"
             value="<?php echo h($_POST['ubicacion'] ?? ''); ?>" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Estado <span class="text-danger">*</span></label>
      <select name="estado" class="form-select" required>
        <option value="">Seleccione...</option>
        <option value="activo"   <?php echo (($_POST['estado'] ?? '')==='activo')?'selected':''; ?>>Activo</option>
        <option value="inactivo" <?php echo (($_POST['estado'] ?? '')==='inactivo')?'selected':''; ?>>Inactivo</option>
      </select>
      <div class="hint mt-1">Puedes desactivarlo sin eliminarlo.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Imagen del cliente</label>
      <input type="file" name="imagen" class="form-control"
             accept=".jpg,.jpeg,.png,.gif">
      <div class="hint mt-1">Opcional. Si no se sube, se usará una imagen por defecto.</div>
    </div>

  </div>

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a href="Dashboard.php" class="btn btn-outline-secondary">
      Cancelar
    </a>
    <button type="submit" class="btn btn-primary ms-auto px-4">
      Guardar cliente
    </button>
  </div>

</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
