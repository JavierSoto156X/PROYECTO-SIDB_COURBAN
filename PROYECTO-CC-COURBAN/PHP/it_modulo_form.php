<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

$id = (int)($_GET['id'] ?? 0);
$modulo = ['id_modulo'=>0, 'nombre_modulo'=>'', 'descripcion'=>'', 'estado'=>'ACTIVO'];
if ($id > 0) {
    $modulo = it_get_modulo($conn, $id);
    if (!$modulo) it_redirect('it_modulos.php?err=Módulo no encontrado');
}

$title = $id > 0 ? 'Editar módulo IT' : 'Nuevo módulo IT';
$subtitle = 'Configuración de secciones para Listados IT';
require_once 'layout_top.php';
?>

<form action="it_modulo_guardar.php" method="POST" autocomplete="off">
  <input type="hidden" name="id_modulo" value="<?php echo (int)$modulo['id_modulo']; ?>">

  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label fw-semibold">Nombre del módulo</label>
      <input class="form-control" name="nombre_modulo" value="<?php echo it_h($modulo['nombre_modulo']); ?>" placeholder="Ej: SERVIDORES" required>
      <div class="hint mt-1">Puede coincidir con el nombre de una pestaña de Excel.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label fw-semibold">Estado</label>
      <select class="form-select" name="estado">
        <option value="ACTIVO" <?php echo $modulo['estado']==='ACTIVO'?'selected':''; ?>>ACTIVO</option>
        <option value="INACTIVO" <?php echo $modulo['estado']==='INACTIVO'?'selected':''; ?>>INACTIVO</option>
      </select>
    </div>
    <div class="col-12">
      <label class="form-label fw-semibold">Descripción</label>
      <textarea class="form-control" name="descripcion" rows="4" placeholder="Describe para qué se usa este módulo"><?php echo it_h($modulo['descripcion']); ?></textarea>
    </div>
  </div>

  <div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary px-4">Guardar</button>
    <a class="btn btn-outline-secondary" href="it_modulos.php">Volver</a>
  </div>
</form>

<?php require_once 'layout_bottom.php'; ?>
