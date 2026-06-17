<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

// ⚠️ NO declarar h() aquí porque ya existe en layout_top.php

// Verificar id_cliente
if (!isset($_GET['id_cliente'])) {
    die("Error: No se proporcionó el ID del cliente.");
}
$id_cliente = (int)$_GET['id_cliente'];
if ($id_cliente <= 0) die("Cliente inválido.");

// Datos del cliente
$stmt = $conn->prepare("SELECT nombre, ubicacion, estado FROM clientes WHERE id_cliente = ? LIMIT 1");
if (!$stmt) die("Error SQL cliente: " . $conn->error);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) die("Cliente no encontrado.");
$cliente = $res->fetch_assoc();

$mensaje = "";

// Procesar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tipo_equipo   = trim($_POST['tipo_equipo'] ?? '');
    $marca         = trim($_POST['marca'] ?? '');
    $modelo        = trim($_POST['modelo'] ?? '');
    $numero_serie  = trim($_POST['numero_serie'] ?? '');
    $ubicacion     = trim($_POST['ubicacion'] ?? '');
    $estado_equipo = trim($_POST['estado_equipo'] ?? '');
    $bitacora      = trim($_POST['bitacora'] ?? '');

    $categoria_id  = (int)($_POST['categoria_id'] ?? 0);
    $nueva_cat     = trim($_POST['nueva_categoria'] ?? '');

    // Validaciones mínimas
    if ($categoria_id === 0) {
        $mensaje = "Debes seleccionar una categoría.";
    } elseif ($marca === '' || $modelo === '' || $numero_serie === '' || $ubicacion === '' || $estado_equipo === '') {
        $mensaje = "Por favor completa todos los campos obligatorios.";
    } else {

        // Si eligió "crear nueva"
        if ($categoria_id === -1) {
            if ($nueva_cat === '') {
                $mensaje = "Escribe el nombre de la nueva categoría.";
            } else {

                // 1) Intentar insertar (si ya existe por UNIQUE, no pasa nada)
                $stmtCat = $conn->prepare("INSERT INTO categorias_equipos (nombre) VALUES (?)");
                if ($stmtCat) {
                    $stmtCat->bind_param("s", $nueva_cat);
                    @ $stmtCat->execute(); // si falla por duplicado, ignoramos
                }

                // 2) Obtener id de la categoría (creada o ya existente)
                $stmtGet = $conn->prepare("SELECT id_categoria FROM categorias_equipos WHERE nombre = ? LIMIT 1");
                if (!$stmtGet) die("Error SQL categoria: " . $conn->error);
                $stmtGet->bind_param("s", $nueva_cat);
                $stmtGet->execute();
                $r = $stmtGet->get_result()->fetch_assoc();

                $categoria_id = (int)($r['id_categoria'] ?? 0);
                if ($categoria_id <= 0) {
                    $mensaje = "No se pudo crear/obtener la categoría.";
                }
            }
        }

        // Insertar equipo
        if ($mensaje === "") {

            $stmtIns = $conn->prepare("
                INSERT INTO equipos
                  (cliente_id, categoria_id, tipo_equipo, marca, modelo, numero_serie, ubicacion, bitacora, estado_equipo, estado_registro)
                VALUES
                  (?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVO')
            ");
            if (!$stmtIns) die("Error SQL insertar equipo: " . $conn->error);

            $stmtIns->bind_param(
                "iisssssss",
                $id_cliente,
                $categoria_id,
                $tipo_equipo,
                $marca,
                $modelo,
                $numero_serie,
                $ubicacion,
                $bitacora,
                $estado_equipo
            );

            if ($stmtIns->execute()) {
                header("Location: equipos_cliente.php?id_cliente=" . $id_cliente . "&ok=equipo_creado");
                exit;
            } else {
                $mensaje = "Error al guardar equipo: " . $conn->error;
            }
        }
    }
}

// ✅ Cargar categorías (DESPUÉS del POST, para que se refresque si se creó una nueva)
$cats = $conn->query("SELECT id_categoria, nombre FROM categorias_equipos ORDER BY nombre ASC");
if (!$cats) die("Error cargando categorías: " . $conn->error);

// Layout estándar
$title = "Registrar nuevo equipo";
$subtitle = ($cliente['nombre'] ?? '') . " · " . ($cliente['ubicacion'] ?? '');
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">← Volver a equipos</a>
</div>

<div class="mb-2">
  <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Registrar nuevo equipo</h5>
  <div class="hint">Cliente: <strong><?php echo h($cliente['nombre']); ?></strong></div>
</div>

<?php if ($mensaje): ?>
  <div class="alert alert-danger py-2"><?php echo h($mensaje); ?></div>
<?php endif; ?>

<form method="POST" autocomplete="off">
  <div class="row g-3">

    <!-- ✅ Categoría (Combo) -->
    <div class="col-md-6">
      <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
      <select name="categoria_id" id="categoria_id" class="form-select" required>
        <option value="" selected disabled>Seleccione...</option>
        <?php while($c = $cats->fetch_assoc()): ?>
          <option value="<?php echo (int)$c['id_categoria']; ?>">
            <?php echo h($c['nombre']); ?>
          </option>
        <?php endwhile; ?>
        <option value="-1">➕ Crear nueva categoría...</option>
      </select>
      <div class="hint mt-1">Ej: CCTV, Red, Sistemas de Acceso, etc.</div>
    </div>

    <!-- ✅ Input nueva categoría (oculto) -->
    <div class="col-md-6" id="boxNuevaCat" style="display:none;">
      <label class="form-label fw-semibold">Nueva categoría</label>
      <input type="text" name="nueva_categoria" id="nueva_categoria" class="form-control" placeholder="Ej: Energía / UPS">
      <div class="hint mt-1">Se guardará para futuros registros.</div>
    </div>

    <!-- Tipo equipo (texto opcional) -->
    <div class="col-md-6">
      <label class="form-label fw-semibold">Tipo / Subtipo (opcional)</label>
      <input type="text" name="tipo_equipo" class="form-control" placeholder="Ej: Cámara IP, NVR, Switch PoE">
      <div class="hint mt-1">Detalle del equipo (no la categoría).</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Marca <span class="text-danger">*</span></label>
      <input type="text" name="marca" class="form-control" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Modelo <span class="text-danger">*</span></label>
      <input type="text" name="modelo" class="form-control" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Número de serie <span class="text-danger">*</span></label>
      <input type="text" name="numero_serie" class="form-control" required>
      <div class="hint mt-1">Debe ser único.</div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Ubicación <span class="text-danger">*</span></label>
      <input type="text" name="ubicacion" class="form-control" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-semibold">Estado del equipo <span class="text-danger">*</span></label>
      <select name="estado_equipo" class="form-select" required>
        <option value="" selected disabled>Seleccione...</option>
        <option value="Activo">Activo</option>
        <option value="En Revisión">En Revisión</option>
        <option value="Dañado">Dañado</option>
        <option value="Fuera de Servicio">Fuera de Servicio</option>
      </select>
    </div>

    <div class="col-md-12">
      <label class="form-label fw-semibold">Bitácora (opcional)</label>
      <textarea name="bitacora" class="form-control" rows="3" placeholder="Notas iniciales del equipo..."></textarea>
    </div>

  </div>

  <div class="d-flex flex-wrap gap-2 mt-4">
    <a class="btn btn-outline-secondary" href="equipos_cliente.php?id_cliente=<?php echo (int)$id_cliente; ?>">Cancelar</a>
    <button class="btn btn-primary ms-auto px-4" type="submit">Guardar equipo</button>
  </div>
</form>

<script>
const sel = document.getElementById('categoria_id');
const box = document.getElementById('boxNuevaCat');
const input = document.getElementById('nueva_categoria');

function toggleNuevaCat(){
  if (parseInt(sel.value, 10) === -1) {
    box.style.display = '';
    input.required = true;
    input.focus();
  } else {
    box.style.display = 'none';
    input.required = false;
    input.value = '';
  }
}
sel.addEventListener('change', toggleNuevaCat);
</script>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
