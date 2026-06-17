<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$title = 'Importar Listados IT desde Excel';
$subtitle = 'Carga automática de pestañas como ACCESOS_IT, SWITCHES_R, ROUTER\'S, ALARMAS, REDES y RADIOS';

require_once 'layout_top.php';
?>

<?php if (!empty($_GET['ok'])): ?>
  <div class="alert alert-success py-2"><?php echo it_h($_GET['ok']); ?></div>
<?php endif; ?>
<?php if (!empty($_GET['err'])): ?>
  <div class="alert alert-danger py-2"><?php echo it_h($_GET['err']); ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Importar archivo LISTADOS IT</h5>
    <div class="hint">El sistema leerá cada pestaña del Excel y creará módulos/campos automáticamente si no existen.</div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="it_modulos.php">Volver a Listados IT</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="border rounded-4 p-3 bg-light h-100">
      <div class="fw-bold" style="color:#0a4fa3;">1. Subir Excel</div>
      <div class="hint mt-1">Selecciona el archivo <strong>LISTADOS IT 2026.xlsx</strong> o un archivo con pestañas similares.</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="border rounded-4 p-3 bg-light h-100">
      <div class="fw-bold" style="color:#0a4fa3;">2. Vista previa</div>
      <div class="hint mt-1">Antes de guardar, se mostrará un resumen de pestañas, columnas y filas detectadas.</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="border rounded-4 p-3 bg-light h-100">
      <div class="fw-bold" style="color:#0a4fa3;">3. Guardar</div>
      <div class="hint mt-1">Los campos sensibles como clave, pass o contraseña se guardan cifrados.</div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
  <div class="card-body">
    <form action="it_procesar_importacion.php" method="post" enctype="multipart/form-data">
      <input type="hidden" name="accion" value="preview">
      <div class="mb-3">
        <label class="form-label fw-semibold">Archivo Excel</label>
        <input type="file" name="archivo_excel" class="form-control" accept=".xlsx,.xls" required>
        <div class="hint mt-1">Formato recomendado: .xlsx. El importador usa los nombres de pestañas como módulos.</div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Centro comercial</label>
        <select name="cliente_id" class="form-select">
          <option value="0">General / No asignar centro comercial</option>
          <?php
            $clientes = $conn->query("SELECT id_cliente, nombre FROM clientes ORDER BY nombre ASC");
            while($c = $clientes->fetch_assoc()):
          ?>
            <option value="<?php echo (int)$c['id_cliente']; ?>"><?php echo it_h($c['nombre']); ?></option>
          <?php endwhile; ?>
        </select>
        <div class="hint mt-1">Para LISTADOS IT normalmente puede quedar como General. Si después separan datos por centro comercial, puedes seleccionarlo aquí.</div>
      </div>

      <div class="alert alert-warning py-2">
        <strong>Importante:</strong> este módulo no sube datos a la tabla <code>equipos</code>. Guarda la información en las tablas dinámicas de Listados IT.
      </div>

      <button type="submit" class="btn btn-primary">Revisar archivo</button>
      <a href="it_modulos.php" class="btn btn-outline-secondary">Cancelar</a>
    </form>
  </div>
</div>

<?php require_once 'layout_bottom.php'; ?>
