<?php
// Authentication and Session Management

// 1. Start or resume a session
function start_auth_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $cookieParams = session_get_cookie_params();
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => $cookieParams['lifetime'],
            'path' => $cookieParams['path'],
            'domain' => $cookieParams['domain'],
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

// 2. Check user credentials
function login_user(PDO $pdo, string $email, string $password): bool
{
    start_auth_session();

    // Find the user and their role
    $sql = "SELECT users.user_id,
                   users.full_name,
                   users.email,
                   users.password_hash,
                   roles.role_name
            FROM users
            JOIN roles ON users.role_id = roles.role_id
            WHERE users.email = :email
              AND users.is_active = 1";

    $statement = $pdo->prepare($sql);
    $statement->execute(['email' => $email]);

    $user = $statement->fetch();

    // Check whether the user exists
    if (!$user) {
        return false;
    }

    // Verify the entered password
    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    // Generate a new session ID for security
    session_regenerate_id(true);

    // Store user information in the session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role_name'];

    return true;
}

// 3. Check login status
function is_logged_in(): bool
{
    start_auth_session();

    return isset($_SESSION['user_id']);
}

// 4. Get current user information
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'user_id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

// 5. Require login before accessing a page
function require_login(string $login_page = 'login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $login_page);
        exit;
    }
}

// 6. Restrict access based on user role
function require_role(string $required_role): void
{
    require_login();

    if ($_SESSION['role'] !== $required_role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

// 7. Log out the current user
function logout_user(): void
{
    start_auth_session();

    // Clear session data
    $_SESSION = [];

    // Remove the session cookie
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

    // Destroy the session
    session_destroy();
}