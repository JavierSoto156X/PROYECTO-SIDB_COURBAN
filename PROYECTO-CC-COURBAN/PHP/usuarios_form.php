<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

// Roles permitidos según tu necesidad (Consulta = Auditor)
$roles = $conn->query("
  SELECT id_rol, nombre_rol
  FROM roles
  WHERE nombre_rol IN ('Administrador','Técnico','Auditor')
  ORDER BY id_rol ASC
");

$preguntas = $conn->query("
  SELECT id, texto_pregunta
  FROM preguntas_seguridad
  ORDER BY id ASC
");

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Nuevo Usuario</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body{
      min-height:100vh;
      background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff 0%, #f7fbff 40%, #ffffff 100%);
      display:flex; align-items:center; justify-content:center;
      padding:24px;
    }
    .cardx{
      width:100%;
      max-width:760px;
      border:0; border-radius:18px;
      box-shadow: 0 18px 45px rgba(10,79,163,.12);
      overflow:hidden;
    }
    .topbar{
      padding:18px 22px;
      background: linear-gradient(90deg, #0a4fa3 0%, #0d6efd 100%);
      color:#fff;
    }
    .topbar h1{ font-size:18px; margin:0; font-weight:700; }
    .topbar p{ margin:4px 0 0; opacity:.92; font-size:13px; }
    .content{ padding:22px; }
    .btn-primary{ background:#0a4fa3; border-color:#0a4fa3; }
    .btn-primary:hover{ background:#083f83; border-color:#083f83; }
    .hint{ font-size:12.5px; color:#5b6b80; }
    .section-title{
      font-weight:800; color:#0a4fa3;
      margin:14px 0 8px;
    }
  </style>
</head>
<body>

<div class="card cardx">
  <div class="topbar">
    <h1>Crear nuevo usuario</h1>
    <p>Administrador · Gestión de usuarios · SIDB_CC</p>
  </div>

  <div class="content">
    <?php if (!empty($_GET['ok'])): ?>
      <div class="alert alert-success py-2">Usuario creado correctamente.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['err'])): ?>
      <div class="alert alert-danger py-2"><?php echo h($_GET['err']); ?></div>
    <?php endif; ?>

    <form action="insertar_usuario.php" method="POST" autocomplete="off">
      <div class="section-title">Datos del usuario</div>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Usuario</label>
          <input type="text" name="usuario" class="form-control" placeholder="Ej: j.soto" required>
          <div class="hint mt-1">Debe ser único.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Rol</label>
          <select name="rol_id" class="form-select" required>
            <?php while($r = $roles->fetch_assoc()): ?>
              <option value="<?php echo (int)$r['id_rol']; ?>"><?php echo h($r['nombre_rol']); ?></option>
            <?php endwhile; ?>
          </select>
          <div class="hint mt-1">Consulta = Auditor (solo lectura).</div>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Contraseña</label>
          <input type="password" name="password" class="form-control" placeholder="Mínimo 8 caracteres" required>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Confirmar contraseña</label>
          <input type="password" name="password2" class="form-control" placeholder="Repite la contraseña" required>
        </div>
      </div>

      <div class="section-title">Seguridad (recuperación de contraseña)</div>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Pregunta de seguridad</label>
          <select name="pregunta_id" class="form-select" required>
            <?php while($p = $preguntas->fetch_assoc()): ?>
              <option value="<?php echo (int)$p['id']; ?>"><?php echo h($p['texto_pregunta']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label fw-semibold">Respuesta</label>
          <input type="text" name="respuesta" class="form-control" placeholder="Ej: Firulais" required>
          <div class="hint mt-1">Se guarda en hash (no se puede leer).</div>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary px-4">Guardar usuario</button>
        <a class="btn btn-outline-secondary" href="Dashboard.php">Volver</a>
      </div>
    </form>
  </div>
</div>

</body>
</html>
