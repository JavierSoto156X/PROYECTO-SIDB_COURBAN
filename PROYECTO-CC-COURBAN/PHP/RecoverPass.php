<?php
session_start();
require_once 'db_connection.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function make_csrf(){
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}
function check_csrf(){
    $t = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $t)) {
        http_response_code(403);
        die("Solicitud inválida.");
    }
}

// Reiniciar flujo
if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    unset(
        $_SESSION['rec_user_id'],
        $_SESSION['rec_username'],
        $_SESSION['rec_question_id'],
        $_SESSION['rec_question_text'],
        $_SESSION['rec_verified']
    );
    header("Location: RecoverPass.php");
    exit;
}

// Paso actual
$step = 1;
if (!empty($_SESSION['rec_user_id']) && !empty($_SESSION['rec_question_id'])) $step = 2;
if (!empty($_SESSION['rec_verified']) && $_SESSION['rec_verified'] === true) $step = 3;

$msg = '';
$err = '';

// ======================
// PASO 1: buscar usuario
// ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'find_user') {
    check_csrf();
    $username = trim($_POST['usuario'] ?? '');

    if ($username === '') {
        $err = "Ingresa tu usuario.";
    } else {
        $stmt = $conn->prepare("SELECT id_usuario, usuario, estado FROM usuarios WHERE usuario = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();

        if (!$u) {
            $err = "Usuario no encontrado.";
        } elseif (isset($u['estado']) && (int)$u['estado'] !== 1) {
            $err = "Usuario inactivo. Contacta al administrador.";
        } else {
            $uid = (int)$u['id_usuario'];

            // Traer pregunta asociada usando respuestas_seguridad + preguntas_seguridad
            $stmt2 = $conn->prepare("
                SELECT p.id AS pregunta_id, p.texto_pregunta
                FROM respuestas_seguridad r
                INNER JOIN preguntas_seguridad p ON r.pregunta_id = p.id
                WHERE r.usuario_id = ?
                LIMIT 1
            ");
            $stmt2->bind_param("i", $uid);
            $stmt2->execute();
            $q = $stmt2->get_result()->fetch_assoc();

            if (!$q) {
                $err = "Este usuario no tiene pregunta de seguridad configurada. Contacta al administrador.";
            } else {
                $_SESSION['rec_user_id'] = $uid;
                $_SESSION['rec_username'] = $u['usuario'];
                $_SESSION['rec_question_id'] = (int)$q['pregunta_id'];
                $_SESSION['rec_question_text'] = $q['texto_pregunta'];
                unset($_SESSION['rec_verified']);
                $step = 2;
                $msg = "Responde tu pregunta de seguridad.";
            }
        }
    }
}

// =============================
// PASO 2: verificar respuesta
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_answer') {
    check_csrf();
    $answer = trim($_POST['respuesta'] ?? '');

    if (empty($_SESSION['rec_user_id']) || empty($_SESSION['rec_question_id'])) {
        $err = "Flujo inválido. Intenta de nuevo.";
        $step = 1;
    } elseif ($answer === '') {
        $err = "Ingresa tu respuesta.";
        $step = 2;
    } else {
        $uid = (int)$_SESSION['rec_user_id'];
        $qid = (int)$_SESSION['rec_question_id'];

        $stmt = $conn->prepare("
            SELECT respuesta_hash
            FROM respuestas_seguridad
            WHERE usuario_id = ? AND pregunta_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("ii", $uid, $qid);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();

        if (!$r) {
            $err = "No se encontró respuesta configurada. Contacta al administrador.";
            $step = 2;
        } else {
            if (!password_verify($answer, $r['respuesta_hash'])) {
                $err = "Respuesta incorrecta.";
                $step = 2;
            } else {
                $_SESSION['rec_verified'] = true;
                $step = 3;
                $msg = "Correcto. Ahora crea una nueva contraseña.";
            }
        }
    }
}

// =============================
// PASO 3: actualizar password
// =============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    check_csrf();

    if (empty($_SESSION['rec_verified']) || $_SESSION['rec_verified'] !== true) {
        $err = "Primero debes verificar tu identidad.";
        $step = 1;
    } else {
        $p1 = $_POST['password1'] ?? '';
        $p2 = $_POST['password2'] ?? '';

        if ($p1 === '' || $p2 === '') {
            $err = "Completa ambos campos.";
            $step = 3;
        } elseif ($p1 !== $p2) {
            $err = "Las contraseñas no coinciden.";
            $step = 3;
        } elseif (strlen($p1) < 8) {
            $err = "La contraseña debe tener al menos 8 caracteres.";
            $step = 3;
        } else {
            $uid = (int)$_SESSION['rec_user_id'];
            $hash = password_hash($p1, PASSWORD_BCRYPT);

            $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ? LIMIT 1");
            $stmt->bind_param("si", $hash, $uid);

            if (!$stmt->execute()) {
                $err = "No se pudo actualizar la contraseña.";
                $step = 3;
            } else {
                unset(
                    $_SESSION['rec_user_id'],
                    $_SESSION['rec_username'],
                    $_SESSION['rec_question_id'],
                    $_SESSION['rec_question_text'],
                    $_SESSION['rec_verified']
                );
                $msg = "Contraseña actualizada correctamente. Ya puedes iniciar sesión.";
                $step = 1;
            }
        }
    }
}

$csrf = make_csrf();
$questionText = $_SESSION['rec_question_text'] ?? '';
$usernameRec  = $_SESSION['rec_username'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Recuperación de contraseña</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{
      min-height:100vh;
      background: radial-gradient(1200px 800px at 20% 10%, #e8f1ff 0%, #f7fbff 40%, #ffffff 100%);
      display:flex; align-items:center; justify-content:center;
      padding:24px;
    }
    .card-recovery{
      width:100%; max-width:520px;
      border:0; border-radius:18px;
      box-shadow: 0 18px 45px rgba(10,79,163,.12);
      overflow:hidden;
    }
    .topbar{
      padding:18px 22px;
      background: linear-gradient(90deg, #0a4fa3 0%, #0d6efd 100%);
      color:#fff;
    }
    .topbar h1{ font-size:18px; margin:0; font-weight:700; letter-spacing:.2px; }
    .topbar p{ margin:4px 0 0; opacity:.92; font-size:13px; }
    .badge-step{
      background: rgba(255,255,255,.18);
      border: 1px solid rgba(255,255,255,.25);
      font-weight:600;
    }
    .content{ padding:22px; }
    .hint{ font-size:12.5px; color:#5b6b80; }
    .btn-primary{ background:#0a4fa3; border-color:#0a4fa3; }
    .btn-primary:hover{ background:#083f83; border-color:#083f83; }
    .link-soft{ color:#0a4fa3; text-decoration:none; font-weight:600; }
    .link-soft:hover{ text-decoration:underline; }
  </style>
</head>
<body>
  <div class="card card-recovery">
    <div class="topbar d-flex align-items-center justify-content-between">
      <div>
        <h1>Recuperación de contraseña</h1>
        <p>SIDB_CC · Courban</p>
      </div>
      <span class="badge badge-step rounded-pill px-3 py-2">Paso <?php echo (int)$step; ?>/3</span>
    </div>

    <div class="content">
      <?php if ($msg): ?><div class="alert alert-success py-2"><?php echo h($msg); ?></div><?php endif; ?>
      <?php if ($err): ?><div class="alert alert-danger py-2"><?php echo h($err); ?></div><?php endif; ?>

      <?php if ($step === 1): ?>
        <form method="POST" class="mt-2" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
          <input type="hidden" name="action" value="find_user">

          <div class="mb-3">
            <label class="form-label fw-semibold">Usuario</label>
            <input type="text" name="usuario" class="form-control" placeholder="Ingresa tu usuario" required autocomplete="off">
            <div class="hint mt-2">Se mostrará tu pregunta de seguridad asociada.</div>
          </div>

          <button class="btn btn-primary w-100">Continuar</button>

          <div class="text-center mt-3">
            <a class="link-soft" href="Login.php">Volver a iniciar sesión</a>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($step === 2): ?>
        <div class="mb-3">
          <div class="hint">Usuario:</div>
          <div class="fw-semibold"><?php echo h($usernameRec); ?></div>
        </div>

        <form method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
          <input type="hidden" name="action" value="verify_answer">

          <div class="mb-3">
            <label class="form-label fw-semibold">Pregunta de seguridad</label>
            <div class="p-3 rounded-3" style="background:#e8f1ff;border:1px solid #bcd0ff;">
              <?php echo h($questionText); ?>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Respuesta</label>
            <!-- Anti-autofill sin cambiar UI -->
            <input type="text" name="respuesta" class="form-control" placeholder="Ingresa tu respuesta"
                   autocomplete="off" autocapitalize="off" spellcheck="false"
                   readonly onfocus="this.removeAttribute('readonly');"
                   required>
          </div>

          <button class="btn btn-primary w-100">Verificar</button>

          <div class="text-center mt-3">
            <a class="link-soft" href="RecoverPass.php?reset=1">Empezar de nuevo</a>
          </div>
        </form>
      <?php endif; ?>

      <?php if ($step === 3): ?>
        <form method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
          <input type="hidden" name="action" value="reset_password">

          <div class="mb-3">
            <label class="form-label fw-semibold">Nueva contraseña</label>
            <div class="input-group">
              <input type="password" id="password1" name="password1" class="form-control"
                     placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>
              <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password1', this)">
                👁
              </button>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Confirmar contraseña</label>
            <div class="input-group">
              <input type="password" id="password2" name="password2" class="form-control"
                     placeholder="Repite la contraseña" autocomplete="new-password" required>
              <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password2', this)">
                👁
              </button>
            </div>
            <div class="hint mt-2">Tip: usa letras, números y un símbolo.</div>
          </div>

          <button class="btn btn-primary w-100">Actualizar contraseña</button>

          <div class="text-center mt-3">
            <a class="link-soft" href="RecoverPass.php?reset=1">Cancelar</a>
          </div>
        </form>
      <?php endif; ?>

    </div>
  </div>

<script>
function togglePassword(inputId, btn){
  const input = document.getElementById(inputId);
  if (!input) return;

  if (input.type === "password") {
    input.type = "text";
    btn.textContent = "🙈";
  } else {
    input.type = "password";
    btn.textContent = "👁";
  }
}
</script>

</body>
</html>
