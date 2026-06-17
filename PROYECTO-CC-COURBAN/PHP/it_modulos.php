<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$title = 'Listados IT';
$subtitle = 'Módulos dinámicos para accesos, redes, routers, switches, radios y futuras secciones';

$sql = "
SELECT m.*,
       COUNT(DISTINCT r.id_registro) AS total_registros,
       COUNT(DISTINCT c.id_campo_modulo) AS total_campos
FROM it_modulos m
LEFT JOIN it_registros r ON r.modulo_id = m.id_modulo
LEFT JOIN it_modulo_campos c ON c.modulo_id = m.id_modulo AND c.estado = 'ACTIVO'
GROUP BY m.id_modulo
ORDER BY m.nombre_modulo ASC
";
$modulos = $conn->query($sql);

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
    <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Panel de Listados IT</h5>
    <div class="hint">Cada módulo representa una pestaña o sección del archivo de listados.</div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <?php if (it_can_edit()): ?>
      <a class="btn btn-primary" href="it_modulo_form.php">➕ Nuevo módulo</a>
    <?php endif; ?>
    <a class="btn btn-success" href="it_importar_excel.php">📥 Importar Excel</a>
    <a class="btn btn-outline-secondary" href="Dashboard.php">Volver</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="border rounded-4 p-3 bg-light h-100">
      <div class="fw-bold" style="color:#0a4fa3;">Uso del módulo</div>
      <div class="hint mt-1">Sirve para guardar listados IT diferentes sin crear una tabla nueva por cada pestaña.</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="border rounded-4 p-3 bg-light h-100">
      <div class="fw-bold" style="color:#0a4fa3;">Campos configurables</div>
      <div class="hint mt-1">Cada módulo puede tener columnas propias: IP, usuario, clave, MAC, ubicación, SIM, serial, etc.</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="border rounded-4 p-3 bg-light h-100">
      <div class="fw-bold" style="color:#0a4fa3;">Datos sensibles</div>
      <div class="hint mt-1">Los campos marcados como sensibles se guardan cifrados y se muestran ocultos por defecto.</div>
    </div>
  </div>
</div>

<div class="mb-3" style="max-width:380px;">
  <input id="buscador" class="form-control" placeholder="Buscar módulo...">
</div>

<div class="table-responsive">
  <table class="table table-hover align-middle" id="tablaModulos">
    <thead>
      <tr>
        <th style="width:70px;">ID</th>
        <th>Módulo</th>
        <th>Descripción</th>
        <th style="width:110px;">Campos</th>
        <th style="width:120px;">Registros</th>
        <th style="width:120px;">Estado</th>
        <th style="width:330px;">Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php while($m = $modulos->fetch_assoc()): ?>
        <tr>
          <td><?php echo (int)$m['id_modulo']; ?></td>
          <td class="fw-semibold"><?php echo it_h($m['nombre_modulo']); ?></td>
          <td><?php echo it_h($m['descripcion']); ?></td>
          <td><?php echo (int)$m['total_campos']; ?></td>
          <td><?php echo (int)$m['total_registros']; ?></td>
          <td>
            <?php if ($m['estado'] === 'ACTIVO'): ?>
              <span class="badge bg-success">ACTIVO</span>
            <?php else: ?>
              <span class="badge bg-secondary">INACTIVO</span>
            <?php endif; ?>
          </td>
          <td class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-primary btn-sm" href="it_registros.php?modulo_id=<?php echo (int)$m['id_modulo']; ?>">Ver registros</a>
            <a class="btn btn-outline-dark btn-sm" href="it_campos.php?modulo_id=<?php echo (int)$m['id_modulo']; ?>">Campos</a>
            <?php if (it_can_edit()): ?>
              <a class="btn btn-warning btn-sm" href="it_modulo_form.php?id=<?php echo (int)$m['id_modulo']; ?>">Editar</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="hint mt-3">
  Desde este panel puedes crear módulos manualmente o importar el archivo LISTADOS IT desde Excel.
</div>

<script>
const buscador = document.getElementById('buscador');
const tbody = document.querySelector('#tablaModulos tbody');
buscador.addEventListener('input', () => {
  const q = buscador.value.toLowerCase();
  Array.from(tbody.rows).forEach(row => row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none');
});
</script>

<?php require_once 'layout_bottom.php'; ?>
