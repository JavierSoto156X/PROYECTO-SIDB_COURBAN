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

if (!isset($_GET['id_cliente'])) {
    die("Error: No se proporcionó un cliente válido.");
}

$id_cliente = (int)$_GET['id_cliente'];
if ($id_cliente <= 0) {
    die("Error: ID inválido.");
}

$mensaje = "";

/**
 * Normaliza estado a 1/0 (Activo/Inactivo)
 * Soporta: Activo/INACTIVO/1/0/true/false, etc.
 */
function normalizar_estado($v): int {
    $s = strtolower(trim((string)$v));
    $activos = ['activo','activa','1','true','si','sí','yes','y','on'];
    return in_array($s, $activos, true) ? 1 : 0;
}

// Obtener datos actuales del cliente
$stmt = $conn->prepare("SELECT id_cliente, nombre, ubicacion, estado, imagen FROM clientes WHERE id_cliente = ? LIMIT 1");
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: Cliente no encontrado.");
}

$cliente = $result->fetch_assoc();

// ✅ Normalizamos estado apenas se carga (1/0)
$cliente['estado'] = normalizar_estado($cliente['estado'] ?? 1);

// Cuando se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre    = trim($_POST['nombre'] ?? '');
    $ubicacion = trim($_POST['ubicacion'] ?? '');

    // ✅ Estado (1/0)
    $estado = normalizar_estado($_POST['estado'] ?? '1');

    $imagen_actual = $cliente['imagen'] ?? 'default.jpg';

    if ($nombre === "" || $ubicacion === "") {
        $mensaje = "Todos los campos son obligatorios.";
    } else {

        // Manejo de nueva imagen
        $nuevo_nombre_imagen = $imagen_actual;

        if (!empty($_FILES['imagen']['name'])) {

            $archivo = $_FILES['imagen']['name'];
            $tmp     = $_FILES['imagen']['tmp_name'];
            $ext     = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));

            $permitidas = ['jpg','jpeg','png','gif'];

            if (!in_array($ext, $permitidas, true)) {
                $mensaje = "Formato de imagen no permitido.";
            } else {

                $nombre_img  = "cliente_" . time() . "." . $ext;
                $uploads_dir = __DIR__ . "/../uploads/";
                $destino_fs  = $uploads_dir . $nombre_img;

                if (!is_dir($uploads_dir)) {
                    mkdir($uploads_dir, 0775, true);
                }

                if (move_uploaded_file($tmp, $destino_fs)) {

                    // Eliminar imagen vieja si no es default
                    $vieja_fs = $uploads_dir . $imagen_actual;
                    if ($imagen_actual !== "default.jpg" && file_exists($vieja_fs)) {
                        @unlink($vieja_fs);
                    }

                    $nuevo_nombre_imagen = $nombre_img;

                } else {
                    $mensaje = "No se pudo subir la imagen.";
                }
            }
        }

        // Actualizar datos
        if ($mensaje === "") {
            $stmt_update = $conn->prepare("
                UPDATE clientes
                SET nombre = ?, ubicacion = ?, estado = ?, imagen = ?
                WHERE id_cliente = ?
                LIMIT 1
            ");
            // estado ahora es INT (i)
            $stmt_update->bind_param("ssisi", $nombre, $ubicacion, $estado, $nuevo_nombre_imagen, $id_cliente);

            if ($stmt_update->execute()) {
                header("Location: Dashboard.php?ok=cliente_editado");
                exit();
            } else {
                $mensaje = "Error al actualizar el cliente.";
            }
        }
    }
}

// Layout estándar
$title = "Editar cliente";
$subtitle = $cliente['nombre'] ?? 'SIDB_CC · Courban';
require_once __DIR__ . '/layout_top.php';

// Imagen para mostrar
$img_name = $cliente['imagen'] ?? 'default.jpg';
$img_web  = "../uploads/" . $img_name; // ruta web
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="Dashboard.php" class="btn btn-outline-primary">← Volver al Dashboard</a>
</div>

<div class="mb-3">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Editar cliente</h5>
  <div class="hint">Actualiza datos generales e imagen (opcional).</div>
</div>

<?php if ($mensaje): ?>
  <div class="alert alert-danger py-2"><?php echo h($mensaje); ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" autocomplete="off">
  <div class="row g-3">

    <div class="col-md-6">
      <label class="form-label fw-semibold">Nombre del cliente <span class="text-danger">*</span></label>
      <input type="text" name="nombre" class="form-control" required
             value="<?php echo h($cliente['nombre']); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Ubicación <span class="text-danger">*</span></label>
      <input type="text" name="ubicacion" class="form-control" required
             value="<?php echo h($cliente['ubicacion']); ?>">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Estado <span class="text-danger">*</span></label>
      <select name="estado" class="form-select" required>
        <option value="1" <?php echo ((int)$cliente['estado'] === 1) ? 'selected' : ''; ?>>Activo</option>
        <option value="0" <?php echo ((int)$cliente['estado'] === 0) ? 'selected' : ''; ?>>Inactivo</option>
      </select>
      <div class="hint mt-1">Se guarda como <strong>1 (Activo)</strong> / <strong>0 (Inactivo)</strong>.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Imagen actual</label>
      <div class="d-flex align-items-center gap-3">
        <img src="<?php echo h($img_web); ?>"
             onerror="this.onerror=null;this.src='assets/img/cliente_default.png';"
             style="width:84px;height:84px;object-fit:cover;border-radius:12px;border:1px solid #bcd0ff;background:#fff;box-shadow:0 3px 10px rgba(10,79,163,.08);">
        <div class="hint">
          Archivo: <strong><?php echo h($img_name); ?></strong><br>
          Si subes una nueva imagen, la anterior se reemplaza.
        </div>
      </div>
    </div>

    <div class="col-md-12">
      <label class="form-label fw-semibold">Subir nueva imagen (opcional)</label>
      <input type="file" name="imagen" class="form-control" accept=".jpg,.jpeg,.png,.gif">
      <div class="hint mt-1">Formatos permitidos: jpg, jpeg, png, gif.</div>
    </div>

  </div>

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a href="Dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary ms-auto px-4">Guardar cambios</button>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
