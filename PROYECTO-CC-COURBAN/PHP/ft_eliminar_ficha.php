<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';
$rol = trim($_SESSION['rol'] ?? '');
if (!in_array($rol, ['Administrador','Técnico'], true)) { http_response_code(403); die('Acceso denegado.'); }

$id_ficha = (int)($_GET['id_ficha'] ?? $_POST['id_ficha'] ?? 0);
if ($id_ficha <= 0) die('Ficha inválida.');

$stmt = $conn->prepare("SELECT ft.*, c.nombre AS cliente_nombre, ce.nombre AS categoria_nombre FROM fichas_tecnicas ft INNER JOIN clientes c ON c.id_cliente=ft.cliente_id LEFT JOIN categorias_equipos ce ON ce.id_categoria=ft.categoria_id WHERE ft.id_ficha=? LIMIT 1");
$stmt->bind_param('i', $id_ficha);
$stmt->execute();
$ficha = $stmt->get_result()->fetch_assoc();
if (!$ficha) die('Ficha no encontrada.');

$stmtC = $conn->prepare("SELECT COUNT(*) AS total FROM equipos WHERE ficha_id=? AND estado_registro='ACTIVO'");
$stmtC->bind_param('i', $id_ficha);
$stmtC->execute();
$totalActivos = (int)$stmtC->get_result()->fetch_assoc()['total'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $modo = $_POST['modo'] ?? '';
  $conn->begin_transaction();
  try {
    if ($modo === 'desvincular') {
      $stmt = $conn->prepare('UPDATE equipos SET ficha_id = NULL WHERE ficha_id = ?');
      $stmt->bind_param('i', $id_ficha);
      $stmt->execute();
      $stmt = $conn->prepare('DELETE FROM fichas_tecnicas WHERE id_ficha = ? LIMIT 1');
      $stmt->bind_param('i', $id_ficha);
      $stmt->execute();
    } elseif ($modo === 'baja') {
      $nota = '\n['.date('Y-m-d H:i:s').'] Equipo dado de baja desde eliminación/inactivación de ficha técnica: '.(($ficha['nombre_dispositivo_principal'] ?? '') ?: $ficha['titulo_ficha']);
      $estadoRegistro = 'INACTIVO';
      $estadoEquipo = 'Dado de baja';
      $stmt = $conn->prepare("UPDATE equipos SET estado_registro=?, estado_equipo=?, bitacora=CONCAT(COALESCE(bitacora,''), ?) WHERE ficha_id=?");
      $stmt->bind_param('sssi', $estadoRegistro, $estadoEquipo, $nota, $id_ficha);
      $stmt->execute();
      $stmt = $conn->prepare("UPDATE fichas_tecnicas SET estado_ficha='INACTIVO', actualizado_en=NOW() WHERE id_ficha=? LIMIT 1");
      $stmt->bind_param('i', $id_ficha);
      $stmt->execute();
    } elseif ($modo === 'eliminar_todo') {
      $stmt = $conn->prepare('DELETE fec FROM ficha_equipo_campos fec INNER JOIN equipos e ON e.id_equipo=fec.equipo_id WHERE e.ficha_id=?');
      $stmt->bind_param('i', $id_ficha);
      $stmt->execute();
      $stmt = $conn->prepare('DELETE FROM equipos WHERE ficha_id=?');
      $stmt->bind_param('i', $id_ficha);
      $stmt->execute();
      $stmt = $conn->prepare('DELETE FROM fichas_tecnicas WHERE id_ficha=? LIMIT 1');
      $stmt->bind_param('i', $id_ficha);
      $stmt->execute();
    } else {
      throw new Exception('Selecciona una opción válida.');
    }
    $conn->commit();
    header('Location: ft_fichas_cliente.php?id_cliente='.(int)$ficha['cliente_id'].'&ok='.urlencode('Proceso aplicado correctamente.'));
    exit;
  } catch (Throwable $e) {
    $conn->rollback();
    $err = $e->getMessage();
  }
}

$title = 'Eliminar o inactivar ficha técnica';
$subtitle = $ficha['cliente_nombre'].' · '.(($ficha['nombre_dispositivo_principal'] ?? '') ?: $ficha['titulo_ficha']);
require_once __DIR__ . '/layout_top.php';
?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="ft_ver_ficha.php?id_ficha=<?php echo (int)$id_ficha; ?>">← Volver a ficha</a>
</div>

<?php if (!empty($err)): ?><div class="alert alert-danger">No se pudo completar la acción: <?php echo h($err); ?><br>Si la ficha tiene mantenimientos asociados, usa mejor la opción <strong>Dar de baja</strong> o <strong>Desvincular</strong>.</div><?php endif; ?>

<div class="alert alert-warning">
  Vas a modificar la ficha <strong><?php echo h(($ficha['nombre_dispositivo_principal'] ?? '') ?: $ficha['titulo_ficha']); ?></strong>.
  Tiene <strong><?php echo (int)$totalActivos; ?></strong> equipos activos asociados.
</div>

<form method="POST">
  <input type="hidden" name="id_ficha" value="<?php echo (int)$id_ficha; ?>">
  <div class="card border-0 shadow-sm" style="border-radius:16px;">
    <div class="card-body">
      <h5 class="fw-bold text-primary">Selecciona qué quieres hacer</h5>
      <div class="form-check my-3">
        <input class="form-check-input" type="radio" name="modo" id="modo_baja" value="baja" checked>
        <label class="form-check-label" for="modo_baja"><strong>Dar de baja la ficha y sus equipos</strong><br><span class="hint">Recomendado. No borra historial; solo marca los equipos como inactivos.</span></label>
      </div>
      <div class="form-check my-3">
        <input class="form-check-input" type="radio" name="modo" id="modo_desvincular" value="desvincular">
        <label class="form-check-label" for="modo_desvincular"><strong>Eliminar solo la ficha y dejar los equipos en inventario</strong><br><span class="hint">Los equipos quedan activos, pero ya no estarán agrupados bajo esta ficha.</span></label>
      </div>
      <div class="form-check my-3">
        <input class="form-check-input" type="radio" name="modo" id="modo_eliminar" value="eliminar_todo">
        <label class="form-check-label text-danger" for="modo_eliminar"><strong>Eliminar ficha y equipos de forma definitiva</strong><br><span class="hint">Usar solo si fue una importación de prueba. Puede fallar si hay mantenimientos o registros relacionados.</span></label>
      </div>
      <div class="d-flex gap-2 mt-4">
        <a class="btn btn-outline-secondary" href="ft_ver_ficha.php?id_ficha=<?php echo (int)$id_ficha; ?>">Cancelar</a>
        <button class="btn btn-danger ms-auto" onclick="return confirm('¿Confirmas aplicar esta acción sobre la ficha?');">Aplicar acción</button>
      </div>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/layout_bottom.php'; ?>
