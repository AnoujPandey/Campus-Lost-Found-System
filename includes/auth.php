<?php
declare(strict_types=1);

// Authentication and Session Management.

function start_auth_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    // Apply cookie protections before PHP creates the session cookie.
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== ''
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

function login_user(PDO $pdo, string $email, string $password): bool
{
    start_auth_session();

    $sql = "SELECT users.user_id, users.full_name, users.email,
                   users.password_hash, roles.role_name
            FROM users
            JOIN roles ON users.role_id = roles.role_id
            WHERE users.email = :email AND users.is_active = 1";

    $statement = $pdo->prepare($sql);
    $statement->execute(['email' => $email]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role_name'];

    return true;
}

function is_logged_in(): bool
{
    start_auth_session();
    return isset($_SESSION['user_id']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'user_id' => (int) $_SESSION['user_id'],
        'full_name' => (string) ($_SESSION['full_name'] ?? ''),
        'email' => (string) ($_SESSION['email'] ?? ''),
        'role' => (string) ($_SESSION['role'] ?? '')
    ];
}

function require_login(string $login_page = 'login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $login_page);
        exit;
    }
}

// Legacy session-role helper. New protected workflows should use
// claim_require(PDO ...) so account status and role are rechecked in DB.
function require_role(string $required_role): void
{
    require_login();

    if (($_SESSION['role'] ?? null) !== $required_role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function logout_user(): void
{
    start_auth_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax'
        ]);
    }

    session_destroy();
}
