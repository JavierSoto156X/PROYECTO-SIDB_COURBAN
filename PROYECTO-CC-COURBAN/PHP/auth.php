<?php
// PHP/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void
{
    if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {

        
        $current = basename($_SERVER['PHP_SELF'] ?? '');
        if ($current !== 'Login.php') {
            header("Location: Login.php");
            exit;
        }
    }
}

function require_role(array $allowed_roles): void
{
    require_login();

    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, $allowed_roles, true)) {
        http_response_code(403);
        echo "Acceso denegado.";
        exit;
    }
}
