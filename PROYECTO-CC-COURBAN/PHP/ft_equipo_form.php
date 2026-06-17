<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) { http_response_code(403); die('Acceso denegado.'); }

$id_ficha = (int)($_GET['id_ficha'] ?? 0);
$id_equipo = (int)($_GET['id_equipo'] ?? 0);
if ($id_ficha <= 0 && $id_equipo <= 0) die('Parámetros inválidos.');

$equipo = [
  'id_equipo'=>0,'ficha_id'=>$id_ficha,'correlativo_excel'=>'','tipo_equipo'=>'','marca'=>'','modelo'=>'',
  'ip_equipo'=>'','numero_serie'=>'','ubicacion'=>'','estado_equipo'=>'ACTIVO','bitacora'=>'','fecha_bitacora'=>'','pass_equipo'=>''
];

if ($id_equipo > 0) {
  $stmt = $conn->prepare('SELECT * FROM equipos WHERE id_equipo = ? LIMIT 1');
  $stmt->bind_param('i', $id_equipo);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res->num_rows === 0) die('Equipo no encontrado.');
  $equipo = $res->fetch_assoc();
  $id_ficha = (int)($equipo['ficha_id'] ?? 0);
}

$stmt = $conn->prepare("SELECT ft.*, c.nombre AS cliente_nombre, ce.nombre AS categoria_nombre FROM fichas_tecnicas ft INNER JOIN clientes c ON c.id_cliente=ft.cliente_id LEFT JOIN categorias_equipos ce ON ce.id_categoria=ft.categoria_id WHERE ft.id_ficha=? LIMIT 1");
$stmt->bind_param('i', $id_ficha);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();
if (!$ficha) die('Ficha no encontrada.');

$title = $id_equipo > 0 ? 'Editar equipo de ficha' : 'Agregar equipo a ficha';
$subtitle = $ficha['cliente_nombre'].' · '.(($ficha['nombre_dispositivo_principal'] ?? '') ?: $ficha['titulo_ficha']);
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="ft_ver_ficha.php?id_ficha=<?php echo (int)$id_ficha; ?>">← Volver a ficha</a>
</div>

<div class="alert alert-info py-2">
  Ficha: <strong><?php echo h(($ficha['nombre_dispositivo_principal'] ?? '') ?: $ficha['titulo_ficha']); ?></strong> · Categoría: <strong><?php echo h($ficha['categoria_nombre']); ?></strong>
</div>

<form action="ft_equipo_guardar.php" method="POST" autocomplete="off">
  <input type="hidden" name="id_equipo" value="<?php echo (int)($equipo['id_equipo'] ?? 0); ?>">
  <input type="hidden" name="id_ficha" value="<?php echo (int)$id_ficha; ?>">
  <div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label fw-semibold">Canal / correlativo</label>
          <input type="text" name="correlativo_excel" class="form-control" value="<?php echo h($equipo['correlativo_excel']); ?>">
        </div>
        <div class="col-md-5">
          <label class="form-label fw-semibold">Tipo de equipo <span class="text-danger">*</span></label>
          <input type="text" name="tipo_equipo" class="form-control" required value="<?php echo h($equipo['tipo_equipo']); ?>" placeholder="Ej: Domo, Bala, NVR, DVR, Switch">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Estado</label>
          <select name="estado_equipo" class="form-select">
            <?php foreach (['ACTIVO','En revisión','Dañado','Fuera de servicio','Inactivo'] as $e): ?>
              <option value="<?php echo h($e); ?>" <?php echo ((string)$equipo['estado_equipo']===$e)?'selected':''; ?>><?php echo h($e); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Marca</label>
          <input type="text" name="marca" class="form-control" value="<?php echo h($equipo['marca']); ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label fw-semibold">Modelo / Especificaciones</label>
          <input type="text" name="modelo" class="form-control" value="<?php echo h($equipo['modelo']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">IP del equipo</label>
          <input type="text" name="ip_equipo" class="form-control" value="<?php echo h($equipo['ip_equipo']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">No. Serie</label>
          <input type="text" name="numero_serie" class="form-control" value="<?php echo h($equipo['numero_serie']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Contraseña / PASS</label>
          <input type="text" name="pass_equipo" class="form-control" value="<?php echo h($equipo['pass_equipo']); ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label fw-semibold">Ubicación</label>
          <input type="text" name="ubicacion" class="form-control" value="<?php echo h($equipo['ubicacion']); ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Fecha bitácora</label>
          <input type="datetime-local" name="fecha_bitacora" class="form-control" value="<?php echo !empty($equipo['fecha_bitacora']) ? h(date('Y-m-d\TH:i', strtotime($equipo['fecha_bitacora']))) : ''; ?>">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Bitácora</label>
          <textarea name="bitacora" rows="4" class="form-control" placeholder="Notas, cambios o detalles del equipo..."><?php echo h($equipo['bitacora']); ?></textarea>
        </div>
      </div>
      <div class="d-flex gap-2 mt-4">
        <a class="btn btn-outline-secondary" href="ft_ver_ficha.php?id_ficha=<?php echo (int)$id_ficha; ?>">Cancelar</a>
        <button class="btn btn-primary ms-auto" type="submit">Guardar equipo</button>
      </div>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
