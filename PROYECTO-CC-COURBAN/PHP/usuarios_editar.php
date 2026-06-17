<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: usuarios_listado.php?err=" . urlencode("ID inválido")); exit; }

$stmt = $conn->prepare("
  SELECT id_usuario, usuario, rol_id, estado
  FROM usuarios
  WHERE id_usuario = ?
  LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u) { header("Location: usuarios_listado.php?err=" . urlencode("Usuario no encontrado")); exit; }

$roles = $conn->query("SELECT id_rol, nombre_rol FROM roles ORDER BY id_rol ASC");
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Editar usuario</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{
      min-height:100vh;
      background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff 0%, #f7fbff 40%, #ffffff 100%);
      display:flex; align-items:center; justify-content:center;
      padding:24px;
    }
    .cardx{
      width:100%; max-width:760px;
      border:0; border-radius:18px;
      box-shadow:0 18px 45px rgba(10,79,163,.12);
      overflow:hidden;
    }
    .topbar{
      padding:18px 22px;
      background:linear-gradient(90deg,#0a4fa3,#0d6efd);
      color:#fff;
    }
    .content{padding:22px;}
    .btn-primary{ background:#0a4fa3; border-color:#0a4fa3; }
    .btn-primary:hover{ background:#083f83; border-color:#083f83; }
    .section-title{font-weight:800;color:#0a4fa3;margin:14px 0 8px;}
  </style>
</head>
<body>

<div class="card cardx">
  <div class="topbar">
    <h5 class="mb-0">Editar usuario</h5>
    <small>Administrador · SIDB_CC</small>
  </div>

  <div class="content">

    <?php if (!empty($_GET['err'])): ?>
      <div class="alert alert-danger py-2"><?php echo h($_GET['err']); ?></div>
    <?php endif; ?>

    <form method="POST" action="usuarios_update.php" autocomplete="off">
      <input type="hidden" name="id_usuario" value="<?php echo (int)$u['id_usuario']; ?>">

      <div class="section-title">Datos</div>

      <div class="row g-3">

        <!-- ✅ ID visible (solo lectura) -->
        <div class="col-md-3">
          <label class="form-label fw-semibold">ID</label>
          <input class="form-control" value="<?php echo (int)$u['id_usuario']; ?>" readonly>
        </div>

        <div class="col-md-9">
          <label class="form-label fw-semibold">Usuario</label>
          <input name="usuario" class="form-control" value="<?php echo h($u['usuario']); ?>" required>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Rol</label>
          <select name="rol_id" class="form-select" required>
            <?php while($r = $roles->fetch_assoc()): ?>
              <option value="<?php echo (int)$r['id_rol']; ?>"
                <?php echo ((int)$u['rol_id'] === (int)$r['id_rol']) ? 'selected' : ''; ?>>
                <?php echo h($r['nombre_rol']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Estado</label>
          <select name="estado" class="form-select" required>
            <option value="1" <?php echo ((int)$u['estado'] === 1) ? 'selected' : ''; ?>>Activo</option>
            <option value="0" <?php echo ((int)$u['estado'] === 0) ? 'selected' : ''; ?>>Inactivo</option>
          </select>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary px-4">Guardar cambios</button>
        <a class="btn btn-outline-secondary" href="usuarios_listado.php">Volver</a>
      </div>
    </form>
  </div>
</div>

</body>
</html>
