<?php
// layout_top.php
if (session_status() === PHP_SESSION_NONE) session_start();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$title    = $title    ?? 'SIDB_CC';
$subtitle = $subtitle ?? 'Courban';
$rol      = trim($_SESSION['rol'] ?? '');
$username = trim($_SESSION['username'] ?? '');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo h($title); ?></title>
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
    .hint{ font-size:12.5px; color:#5b6b80; }
  </style>
</head>

<body>
<div class="container-fluid" style="max-width:1100px;">
  <div class="card cardx">
    <div class="topbar d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h1><?php echo h($title); ?></h1>
        <p><?php echo h($subtitle); ?></p>
      </div>

      <div class="d-flex align-items-center gap-2">
        <?php if ($username || $rol): ?>
          <div class="pill">Usuario: <?php echo h($username); ?> · Rol: <?php echo h($rol); ?></div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['logged_in'])): ?>
          <a class="btn btn-light btn-sm" href="Dashboard.php">Dashboard</a>
          <a class="btn btn-outline-light btn-sm" href="logout.php">Cerrar sesión</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="content">
