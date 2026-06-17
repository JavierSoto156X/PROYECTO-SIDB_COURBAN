<?php
require_once 'auth.php';
require_login();
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';

$clientes = $conn->query("SELECT id_cliente, nombre FROM clientes WHERE estado = 1 ORDER BY nombre ASC");
$title = 'Importar fichas técnicas desde Excel';
$subtitle = 'Carga de archivos PM, PP o PC con varias fichas dentro de una misma pestaña';
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="Dashboard.php" class="btn btn-outline-primary">← Dashboard</a>
  <a href="ft_fichas_cliente.php" class="btn btn-outline-secondary">Ver fichas importadas</a>
</div>

<div class="alert alert-info">
  Este módulo sí puede leer <strong>varias tablas dentro de una misma pestaña</strong>. Por ejemplo: hoja CCTV con bloques como NVR INTERIOR, NVR EXTERIOR, DVR FASE V, etc.
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="p-3 border rounded-4 bg-light h-100"><h5 class="fw-bold text-primary">1. Seleccionar cliente</h5><p class="hint mb-0">El archivo se asignará a Plaza Magdalena, Plaza del Parque o Plaza Candelaria.</p></div></div>
  <div class="col-md-4"><div class="p-3 border rounded-4 bg-light h-100"><h5 class="fw-bold text-primary">2. Revisar vista previa</h5><p class="hint mb-0">Se detectan hojas, fichas internas y filas de equipos antes de guardar.</p></div></div>
  <div class="col-md-4"><div class="p-3 border rounded-4 bg-light h-100"><h5 class="fw-bold text-primary">3. Guardar en SQL</h5><p class="hint mb-0">Crea fichas técnicas y relaciona cada cámara/equipo con su ficha.</p></div></div>
</div>

<form method="post" action="ft_procesar_fichas.php" enctype="multipart/form-data" class="p-3 border rounded-4 bg-white shadow-sm">
  <input type="hidden" name="action" value="preview">

  <div class="mb-3">
    <label class="form-label fw-bold">Centro comercial</label>
    <select name="cliente_id" class="form-select" required>
      <option value="">Seleccione un cliente...</option>
      <?php while ($c = $clientes->fetch_assoc()): ?>
        <option value="<?php echo (int)$c['id_cliente']; ?>"><?php echo h($c['nombre']); ?></option>
      <?php endwhile; ?>
    </select>
  </div>

  <div class="mb-3">
    <label class="form-label fw-bold">Archivo Excel de fichas técnicas</label>
    <input type="file" name="archivo_excel" class="form-control" accept=".xlsx,.xls" required>
    <div class="hint mt-1">Ejemplo: FICHAS TÉCNICAS PM 2026.xlsx, FICHAS TÉCNICAS PP 2026 ACT.xlsx o FICHAS TÉCNICAS PC 2026.xlsx.</div>
  </div>

  <div class="alert alert-warning py-2">
    <strong>Importante:</strong> esto guarda datos en <code>fichas_tecnicas</code>, <code>equipos</code> y <code>ficha_equipo_campos</code>. No afecta el módulo de Listados IT.
  </div>

  <button class="btn btn-primary">Revisar archivo</button>
  <a href="Dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
