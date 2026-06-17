<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) { http_response_code(403); die('Acceso denegado.'); }

$id_ficha = (int)($_GET['id_ficha'] ?? 0);
$id_cliente = (int)($_GET['id_cliente'] ?? 0);
$ficha = [
  'id_ficha'=>0,'cliente_id'=>$id_cliente,'categoria_id'=>'','titulo_ficha'=>'','nombre_dispositivo_principal'=>'',
  'hoja_excel'=>'Manual','ip_principal'=>'','marca_modelo_principal'=>'','fecha_ficha'=>'','encargado'=>'','archivo_origen'=>'Registro manual','origen'=>'MANUAL'
];

if ($id_ficha > 0) {
  $stmt = $conn->prepare('SELECT * FROM fichas_tecnicas WHERE id_ficha = ? LIMIT 1');
  $stmt->bind_param('i', $id_ficha);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res->num_rows === 0) die('Ficha no encontrada.');
  $ficha = $res->fetch_assoc();
  $id_cliente = (int)$ficha['cliente_id'];
}

$clientes = $conn->query('SELECT id_cliente, nombre FROM clientes ORDER BY nombre ASC');
$categorias = $conn->query('SELECT id_categoria, nombre FROM categorias_equipos WHERE activo = 1 ORDER BY nombre ASC');

$title = $id_ficha > 0 ? 'Editar ficha técnica' : 'Nueva ficha técnica';
$subtitle = 'Registro manual o ajuste de ficha importada';
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="<?php echo $id_cliente > 0 ? 'ft_fichas_cliente.php?id_cliente='.(int)$id_cliente : 'Dashboard.php'; ?>">← Volver</a>
</div>

<form action="ft_ficha_guardar.php" method="POST" autocomplete="off">
  <input type="hidden" name="id_ficha" value="<?php echo (int)($ficha['id_ficha'] ?? 0); ?>">
  <div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body">
      <h5 class="fw-bold text-primary mb-3"><?php echo $id_ficha > 0 ? 'Datos de la ficha' : 'Crear ficha manual'; ?></h5>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Centro comercial <span class="text-danger">*</span></label>
          <select name="cliente_id" class="form-select" required>
            <option value="">Seleccione…</option>
            <?php while ($c = $clientes->fetch_assoc()): ?>
              <option value="<?php echo (int)$c['id_cliente']; ?>" <?php echo ((int)$ficha['cliente_id']===(int)$c['id_cliente'])?'selected':''; ?>><?php echo h($c['nombre']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
          <select name="categoria_id" class="form-select" required>
            <option value="">Seleccione…</option>
            <?php while ($cat = $categorias->fetch_assoc()): ?>
              <option value="<?php echo (int)$cat['id_categoria']; ?>" <?php echo ((int)$ficha['categoria_id']===(int)$cat['id_categoria'])?'selected':''; ?>><?php echo h($cat['nombre']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Nombre del NVR/DVR o equipo principal <span class="text-danger">*</span></label>
          <input type="text" name="nombre_dispositivo_principal" class="form-control" required value="<?php echo h($ficha['nombre_dispositivo_principal']); ?>" placeholder="Ej: NVR INTERIOR F1-F3">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Título completo de ficha</label>
          <input type="text" name="titulo_ficha" class="form-control" value="<?php echo h($ficha['titulo_ficha']); ?>" placeholder="Ej: FICHA TÉCNICA NVR INTERIOR F1-F3">
          <div class="hint mt-1">Si lo dejas vacío, se genera con el nombre del equipo principal.</div>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">IP principal</label>
          <input type="text" name="ip_principal" class="form-control" value="<?php echo h($ficha['ip_principal']); ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label fw-semibold">Marca / Modelo principal</label>
          <input type="text" name="marca_modelo_principal" class="form-control" value="<?php echo h($ficha['marca_modelo_principal']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Fecha de ficha</label>
          <input type="date" name="fecha_ficha" class="form-control" value="<?php echo h($ficha['fecha_ficha']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Encargado</label>
          <input type="text" name="encargado" class="form-control" value="<?php echo h($ficha['encargado']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Hoja / sección</label>
          <input type="text" name="hoja_excel" class="form-control" value="<?php echo h($ficha['hoja_excel'] ?: 'Manual'); ?>">
        </div>
      </div>
      <div class="d-flex gap-2 mt-4">
        <a class="btn btn-outline-secondary" href="<?php echo $id_cliente > 0 ? 'ft_fichas_cliente.php?id_cliente='.(int)$id_cliente : 'Dashboard.php'; ?>">Cancelar</a>
        <button class="btn btn-primary ms-auto" type="submit">Guardar ficha</button>
      </div>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
