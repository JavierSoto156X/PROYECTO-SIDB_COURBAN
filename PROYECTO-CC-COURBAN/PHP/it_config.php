<?php
// Configuración y funciones comunes del módulo Listados IT.
// Copiar este archivo dentro de la carpeta PHP del proyecto.

if (!defined('IT_CRYPTO_KEY')) {
    // Cambiar esta clave por una cadena propia antes de usar el sistema en producción.
    // Debe mantenerse igual para poder leer datos sensibles ya guardados.
    define('IT_CRYPTO_KEY', 'CAMBIAR_ESTA_CLAVE_LISTADOS_IT_SIDB_CC_2026');
}

function it_h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function it_can_edit(): bool {
    $rol = $_SESSION['rol'] ?? '';
    return in_array($rol, ['Administrador','Técnico'], true);
}

function it_can_view_sensitive(): bool {
    // Por seguridad, las claves solo las ve Administrador.
    // Si el Técnico también debe verlas, agregar 'Técnico' al arreglo.
    $rol = $_SESSION['rol'] ?? '';
    return in_array($rol, ['Administrador'], true);
}

function it_encrypt_value(?string $plain): ?string {
    if ($plain === null || $plain === '') return $plain;
    if (str_starts_with($plain, 'enc:')) return $plain;

    $key = hash('sha256', IT_CRYPTO_KEY, true);
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) return $plain;

    return 'enc:' . base64_encode($iv . $cipher);
}

function it_decrypt_value(?string $stored): ?string {
    if ($stored === null || $stored === '') return $stored;
    if (!str_starts_with($stored, 'enc:')) return $stored;

    $raw = base64_decode(substr($stored, 4), true);
    if ($raw === false || strlen($raw) < 17) return '';

    $iv = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    $key = hash('sha256', IT_CRYPTO_KEY, true);
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

    return $plain === false ? '' : $plain;
}

function it_display_value(?string $stored, int $es_sensible): string {
    if ($es_sensible === 1 && !it_can_view_sensitive()) {
        return '********';
    }
    $value = $es_sensible === 1 ? it_decrypt_value($stored) : $stored;
    return (string)($value ?? '');
}

function it_log(mysqli $conn, string $accion, string $descripcion, string $tabla = 'listados_it'): void {
    $usuario_id = (int)($_SESSION['user_id'] ?? 0);
    if ($usuario_id <= 0) return;

    $stmt = $conn->prepare("INSERT INTO logs (usuario_id, accion, descripcion, tabla_afectada) VALUES (?, ?, ?, ?)");
    if (!$stmt) return;
    $stmt->bind_param('isss', $usuario_id, $accion, $descripcion, $tabla);
    $stmt->execute();
    $stmt->close();
}

function it_redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function it_get_modulo(mysqli $conn, int $id_modulo): ?array {
    $stmt = $conn->prepare("SELECT * FROM it_modulos WHERE id_modulo = ? LIMIT 1");
    $stmt->bind_param('i', $id_modulo);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function it_get_registro(mysqli $conn, int $id_registro): ?array {
    $stmt = $conn->prepare("SELECT r.*, m.nombre_modulo FROM it_registros r INNER JOIN it_modulos m ON r.modulo_id=m.id_modulo WHERE r.id_registro=? LIMIT 1");
    $stmt->bind_param('i', $id_registro);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
