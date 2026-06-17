<?php
session_start();

// Limpia datos de sesión
$_SESSION = [];

// Borra cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destruye sesión
session_destroy();

// Evita caché
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Redirección (mejor con ruta absoluta del mismo folder)
header("Location: Login.php");
exit;
