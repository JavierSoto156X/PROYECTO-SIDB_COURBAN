<?php
require_once 'auth.php';
require_login();
require_once 'db_connection.php';

$rol = $_SESSION['rol'] ?? '';
$username = $_SESSION['username'] ?? '';


$defaultImg = 'assets/img/cliente_default.png';


$clientes = $conn->query("
    SELECT id_cliente, nombre, ubicacion, estado, imagen
    FROM clientes
    ORDER BY nombre ASC
");

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


function cliente_img_src($imgFromDb, $defaultImg){
    $img = trim((string)$imgFromDb);

    if ($img === '') {
        return $defaultImg;
    }

    
    if (str_contains($img, '/') || str_contains($img, '\\')) {
        
        $img = str_replace('\\', '/', $img);
        return $img;
    }

    
    return '../uploads/' . $img;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard · SIDB_CC</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body{
      min-height:100vh;
      background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff 0%, #f7fbff 40%, #ffffff 100%);
      padding:24px;
    }
    .cardx{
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

    .btn-outline-primary{ border-color:#0a4fa3; color:#0a4fa3; }
    .btn-outline-primary:hover{ background:#0a4fa3; border-color:#0a4fa3; color:#fff; }

    .pill{
      display:inline-block;
      padding:6px 12px;
      border-radius:999px;
      background: rgba(255,255,255,.18);
      border: 1px solid rgba(255,255,255,.25);
      font-weight:600;
      font-size:12px;
      white-space: nowrap;
    }

    .table thead th{
      background:#e8f1ff;
      border-bottom: 1px solid #bcd0ff !important;
      color:#0a4fa3;
      font-weight:800;
    }
    .table td, .table th{ vertical-align: middle; }
    .hint{ font-size:12.5px; color:#5b6b80; }

    .img-client{
      width:52px;
      height:52px;
      object-fit:cover;
      border-radius:12px;
      border:1px solid #bcd0ff;
      background:#fff;
      box-shadow: 0 3px 10px rgba(10,79,163,.08);
    }

    .badge-activo{ background:#198754; }
    .badge-inactivo{ background:#6c757d; }
  </style>
</head>
<body>

<div class="container-fluid" style="max-width:1100px;">
  <div class="card cardx">
    <div class="topbar d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h1>Dashboard</h1>
        <p>SIDB_CC · Courban</p>
      </div>
      <div class="text-end">
        <div class="pill">Usuario: <?php echo h($username); ?> · Rol: <?php echo h($rol); ?></div>
      </div>
    </div>

    <div class="content">

      <!-- BOTONES -->
      <div class="d-flex flex-wrap gap-2 mb-3">

        <?php if ($rol === 'Administrador'): ?>
          <a href="usuarios_listado.php" class="btn btn-primary">
            Ver usuarios
          </a>
        <?php endif; ?>

        <?php if (in_array($rol, ['Administrador','Técnico'], true)): ?>
          <a href="insertar_cliente.php" class="btn btn-primary">
            Ingresar Proyecto
          </a>
        <?php endif; ?>
      
        <?php if (in_array($rol, ['Administrador','Técnico'], true)): ?>
          <a href="it_modulos.php" class="btn btn-primary">
            Listados IT
          </a>
        <?php endif; ?>
         

        <a href="logout.php" class="btn btn-outline-danger ms-auto">
          Cerrar sesión
        </a>
      </div>

      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div>
          <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Proyecto</h5>
          <div class="hint">Listado general de proyectos registrados.</div>
        </div>

        <div style="max-width:360px;width:100%;">
          <input id="buscador" class="form-control" placeholder="Buscar Proyecto..." />
        </div>
      </div>

      <!-- TABLA CLIENTES -->
      <div class="table-responsive mt-2">
        <table class="table table-hover align-middle" id="tablaClientes">
          <thead>
            <tr>
              <th style="width:90px;">ID</th>
              <th style="width:100px;">Imagen</th>
              <th>Nombre</th>
              <th>Ubicación</th>
              <th style="width:120px;">Estado</th>
              <th style="width:270px;">Acciones</th>
            </tr>
          </thead>

          <tbody>
            <?php while($c = $clientes->fetch_assoc()): ?>
              <?php
                $src = cliente_img_src($c['imagen'] ?? '', $defaultImg);
                $estado = strtolower(trim((string)($c['estado'] ?? '')));
                $badge = ($estado === 'activo' || $estado === '1')
                  ? '<span class="badge badge-activo">Activo</span>'
                  : '<span class="badge badge-inactivo">Inactivo</span>';
              ?>
              <tr>
                <td><?php echo (int)$c['id_cliente']; ?></td>

                <td>
                  <img
                    src="<?php echo h($src); ?>"
                    alt="Cliente"
                    class="img-client"
                    onerror="this.onerror=null;this.src='<?php echo h($defaultImg); ?>';"
                  >
                </td>

                <td><?php echo h($c['nombre']); ?></td>
                <td><?php echo h($c['ubicacion']); ?></td>
                <td><?php echo $badge; ?></td>

                <td class="d-flex gap-2 flex-wrap">
                  <a class="btn btn-outline-primary btn-sm"
                     href="equipos_cliente.php?id_cliente=<?php echo (int)$c['id_cliente']; ?>">
                    Ver equipos
                  </a>

                  <?php if (in_array($rol, ['Administrador','Técnico'], true)): ?>
                    <a class="btn btn-warning btn-sm"
                       href="editar_cliente.php?id_cliente=<?php echo (int)$c['id_cliente']; ?>">
                      Editar
                    </a>

                    <a class="btn btn-danger btn-sm"
                       href="eliminar_cliente.php?id_cliente=<?php echo (int)$c['id_cliente']; ?>"
                       onclick="return confirm('¿Seguro que deseas eliminar este cliente?');">
                      Eliminar
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>

      <div class="hint mt-3">
        Nota: las imágenes se cargan desde <strong>../uploads/</strong> (si la BD guarda solo el nombre del archivo).
      </div>

    </div>
  </div>
</div>

<script>
  // Buscador simple (front-end)
  const buscador = document.getElementById('buscador');
  const tbody = document.querySelector('#tablaClientes tbody');

  buscador.addEventListener('input', () => {
    const q = buscador.value.toLowerCase();
    Array.from(tbody.rows).forEach(row => {
      const texto = row.innerText.toLowerCase();
      row.style.display = texto.includes(q) ? '' : 'none';
    });
  });
</script>

</body>
</html>
