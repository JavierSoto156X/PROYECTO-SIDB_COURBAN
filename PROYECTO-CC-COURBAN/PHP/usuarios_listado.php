<?php
require_once 'auth.php';
require_role(['Administrador']);
require_once 'db_connection.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$usuarios = $conn->query("
  SELECT u.id_usuario, u.usuario, u.estado, r.nombre_rol
  FROM usuarios u
  INNER JOIN roles r ON u.rol_id = r.id_rol
  ORDER BY u.usuario ASC
");
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Usuarios · SIDB_CC</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{
      min-height:100vh;
      background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff 0%, #f7fbff 40%, #ffffff 100%);
      padding:24px;
    }
    .cardx{
      max-width:1050px;margin:auto;
      border:0;border-radius:18px;
      box-shadow:0 18px 45px rgba(10,79,163,.12);
      overflow:hidden;
    }
    .topbar{
      padding:18px 22px;
      background:linear-gradient(90deg,#0a4fa3,#0d6efd);
      color:#fff;
    }
    .topbar h1{font-size:18px;margin:0;font-weight:700;}
    .topbar p{margin:4px 0 0;opacity:.92;font-size:13px;}
    .content{padding:22px;}
    .btn-primary{ background:#0a4fa3; border-color:#0a4fa3; }
    .btn-primary:hover{ background:#083f83; border-color:#083f83; }
    .table thead th{
      background:#e8f1ff;
      border-bottom:1px solid #bcd0ff !important;
      color:#0a4fa3;
      font-weight:800;
    }
    .hint{ font-size:12.5px; color:#5b6b80; }
    .badge-on{background:#198754;}
    .badge-off{background:#dc3545;}
  </style>
</head>
<body>

<div class="card cardx">
  <div class="topbar d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div>
      <h1>Usuarios</h1>
      <p>SIDB_CC · Courban</p>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-light" href="Dashboard.php">Volver</a>
    </div>
  </div>

  <div class="content">
    <?php if (!empty($_GET['ok'])): ?>
      <div class="alert alert-success py-2"><?php echo h($_GET['ok']); ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['err'])): ?>
      <div class="alert alert-danger py-2"><?php echo h($_GET['err']); ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <a href="usuarios_form.php" class="btn btn-primary">➕ Ingresar usuario</a>
      <input id="buscador" class="form-control" style="max-width:360px" placeholder="Buscar usuario o rol...">
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle" id="tablaUsuarios">
        <thead>
          <tr>
            <th style="width:90px;">ID</th>
            <th>Usuario</th>
            <th>Rol</th>
            <th style="width:120px;">Estado</th>
            <th style="width:310px;">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php while($u = $usuarios->fetch_assoc()): ?>
            <tr>
              <td><?php echo (int)$u['id_usuario']; ?></td>
              <td><?php echo h($u['usuario']); ?></td>
              <td><?php echo h($u['nombre_rol']); ?></td>
              <td>
                <?php if ((int)$u['estado'] === 1): ?>
                  <span class="badge badge-on">Activo</span>
                <?php else: ?>
                  <span class="badge badge-off">Inactivo</span>
                <?php endif; ?>
              </td>
              <td class="d-flex gap-2 flex-wrap">
                <a class="btn btn-outline-primary btn-sm"
                   href="usuarios_editar.php?id=<?php echo (int)$u['id_usuario']; ?>">
                  Editar
                </a>

                <a class="btn btn-warning btn-sm"
                   href="usuarios_toggle.php?id=<?php echo (int)$u['id_usuario']; ?>">
                  Activar/Desactivar
                </a>

                <a class="btn btn-danger btn-sm"
                   href="usuarios_delete.php?id=<?php echo (int)$u['id_usuario']; ?>"
                   onclick="return confirm('¿Seguro que deseas eliminar este usuario? Esta acción puede ser irreversible.');">
                  Eliminar
                </a>

                <a class="btn btn-dark btn-sm"
                   href="usuarios_reset_password.php?id=<?php echo (int)$u['id_usuario']; ?>">
                  Reset contraseña
                </a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <div class="hint mt-3">
      
    </div>
  </div>
</div>

<script>
  const buscador = document.getElementById('buscador');
  const tbody = document.querySelector('#tablaUsuarios tbody');

  buscador.addEventListener('input', () => {
    const q = buscador.value.toLowerCase();
    Array.from(tbody.rows).forEach(row => {
      row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
  });
</script>

</body>
</html>
