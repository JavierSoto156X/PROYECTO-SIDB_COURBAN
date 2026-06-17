<?php
// PHP/Login.php
session_start();
require_once 'db_connection.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$error = "";
$usuario = "";

// Si ya hay sesión válida, ir al Dashboard
if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
    header("Location: Dashboard.php");
    exit;
}

// Detectar columna de password en BD (password vs contraseña)
$password_column = 'password';
$chk = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'password'");
if ($chk && $chk->num_rows === 0) {
    $chk2 = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'contraseña'");
    if ($chk2 && $chk2->num_rows > 0) $password_column = 'contraseña';
}

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $error = "Debe ingresar usuario y contraseña.";
    } else {

        // Nota: se inyecta el nombre de la columna detectada
        $sql = "
            SELECT 
                u.id_usuario,
                u.usuario,
                u.$password_column AS password_hash,
                u.estado,
                r.nombre_rol
            FROM usuarios u
            INNER JOIN roles r ON u.rol_id = r.id_rol
            WHERE u.usuario = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            $error = "Usuario o contraseña incorrectos.";
        } elseif ((int)$row['estado'] !== 1) {
            $error = "Usuario inactivo. Contacte al administrador.";
        } elseif (!password_verify($password, (string)$row['password_hash'])) {
            $error = "Usuario o contraseña incorrectos.";
        } else {
            // Login exitoso
            session_regenerate_id(true);

            $_SESSION['logged_in'] = true;
            $_SESSION['user_id']   = (int)$row['id_usuario'];
            $_SESSION['username']  = $row['usuario'];
            $_SESSION['rol']       = $row['nombre_rol']; // Administrador / Técnico / Auditor / Cliente

            header("Location: Dashboard.php");
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Iniciar sesión · SIDB_CC</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body{
      min-height:100vh;
      background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff 0%, #f7fbff 40%, #ffffff 100%);
      display:flex;
      align-items:center;
      justify-content:center;
      padding:24px;
    }
    .card-login{
      width:100%;
      max-width:520px;
      border:0;
      border-radius:18px;
      box-shadow: 0 18px 45px rgba(10,79,163,.12);
      overflow:hidden;
    }
    .topbar{
      padding:18px 22px;
      background: linear-gradient(90deg, #0a4fa3 0%, #0d6efd 100%);
      color:#fff;
    }
    .topbar h1{
      font-size:18px;
      margin:0;
      font-weight:700;
    }
    .topbar p{
      margin:4px 0 0;
      opacity:.92;
      font-size:13px;
    }
    .content{ padding:22px; }
    .btn-primary{
      background:#0a4fa3;
      border-color:#0a4fa3;
    }
    .btn-primary:hover{
      background:#083f83;
      border-color:#083f83;
    }
    .link-soft{
      color:#0a4fa3;
      text-decoration:none;
      font-weight:600;
    }
    .link-soft:hover{ text-decoration:underline; }
    .hint{
      font-size:12.5px;
      color:#5b6b80;
    }
  </style>
</head>
<body>

<div class="card card-login">
  <div class="topbar">
    <h1>Iniciar sesión</h1>
    <p>SIDB_CC · Courban</p>
  </div>

  <div class="content">
    <?php if ($error): ?>
      <div class="alert alert-danger py-2"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="mb-3">
        <label class="form-label fw-semibold">Usuario</label>
        <input type="text" name="usuario" class="form-control" required
               value="<?php echo h($usuario); ?>">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Contraseña</label>

        <!-- Input con ojo (sin alterar diseño general) -->
        <div class="input-group">
          <input type="password" id="login_password" name="password" class="form-control" required>
          <button class="btn btn-outline-secondary" type="button" onclick="toggleLoginPassword(this)">
            👁
          </button>
        </div>

        <div class="hint mt-2">
          ¿Olvidaste tu contraseña?
          <a class="link-soft" href="RecoverPass.php">Recupérala aquí</a>
        </div>
      </div>

      <button class="btn btn-primary w-100">Entrar</button>
    </form>
  </div>
</div>

<script>
function toggleLoginPassword(btn){
  const input = document.getElementById('login_password');
  if (!input) return;

  if (input.type === 'password') {
    input.type = 'text';
    btn.textContent = '🙈';
  } else {
    input.type = 'password';
    btn.textContent = '👁';
  }
}
</script>

</body>
</html>
