<?php
declare(strict_types=1);

require_once __DIR__ . '/validation.php';

// Start a secure session
function start_auth_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS'])
                && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        session_start();
    }
}

// Get the database connection
function auth_database(): PDO
{
    global $pdo;

    if (!($pdo instanceof PDO)) {
        require_once __DIR__ . '/../config/db.php';
    }

    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Database unavailable.');
    }
    return $pdo;
}

// Store account information in the session
function store_auth_user(array $user): void
{
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['student_id'] = $user['student_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role_name'];
    $_SESSION['role_name'] = $user['role_name'];
}

// Login using account ID or email
function login_user(
    PDO $pdo,
    string $identifier,
    string $password
): bool {
    start_auth_session();

    $identifier = trim($identifier);

    if (!validate_login_identifier($identifier)
        || $password === ''
        || strlen($password) > 72
        || str_contains($password, "\0")) {
        return false;
    }

    $sql = "SELECT users.user_id,
                   users.student_id,
                   users.full_name,
                   users.email,
                   users.password_hash,
                   roles.role_name
            FROM users
            JOIN roles
                ON users.role_id = roles.role_id
            WHERE (
                users.email = :email
                OR users.student_id = :account_id
            )
            AND users.is_active = 1";

    $statement = $pdo->prepare($sql);

    $statement->execute([
        'email' => $identifier,
        'account_id' => $identifier
    ]);

    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    if (!in_array(
        $user['role_name'],
        ['user', 'staff', 'admin'],
        true
    )) {
        return false;
    }

    // Prevent session fixation
    if (!session_regenerate_id(true)) {
        return false;
    }

    // Remove previous session information
    $_SESSION = [];

    store_auth_user($user);
    return true;
}

// Revalidate account information from database
function refresh_auth_user(): ?array
{
    start_auth_session();

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $pdo = auth_database();

    $sql = "SELECT users.user_id,
                   users.student_id,
                   users.full_name,
                   users.email,
                   roles.role_name
            FROM users
            JOIN roles
                ON users.role_id = roles.role_id
            WHERE users.user_id = :user_id
              AND users.is_active = 1";

    $statement = $pdo->prepare($sql);

    $statement->execute([
        'user_id' => $_SESSION['user_id']
    ]);

    $user = $statement->fetch(PDO::FETCH_ASSOC);

    // Reject inactive, deleted or invalid accounts
    if (!$user || !in_array(
        $user['role_name'],
        ['user', 'staff', 'admin'],
        true
    )) {
        logout_user();

        return null;
    }

    // Refresh session with latest database information
    store_auth_user($user);

    return [
        'user_id' => (int) $user['user_id'],
        'student_id' => $user['student_id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role_name'],
        'role_name' => $user['role_name']
    ];
}

//  Check login status
function is_logged_in(): bool
{
    return refresh_auth_user() !== null;
}

//  Get current user information
function current_user(): ?array
{
    return refresh_auth_user();
}

//  Require authentication
function require_login(
    string $login_page = 'login.php'
): void {
    if (!is_logged_in()) {
        header('Location: ' . $login_page);
        exit;
    }
}

//  Require a specific role
function require_role(
    string $required_role,
    string $login_page = 'login.php'
): void {
    $user = current_user();

    if (!$user) {
        header('Location: ' . $login_page);
        exit;
    }

    if ($user['role'] !== $required_role) {
        http_response_code(403);
        exit('Access denied.');
    }
}

// Require student access
function require_student(
    string $login_page = 'login.php'
): void {
    require_role('user', $login_page);
}

//  Require staff or administrator access
function require_staff(
    string $login_page = '../login.php'
): void {
    $user = current_user();

    if (!$user) {
        header('Location: ' . $login_page);
        exit;
    }

    if (!in_array(
        $user['role'],
        ['staff', 'admin'],
        true
    )) {
        http_response_code(403);
        exit('Staff access required.');
    }
}

// Require administrator access
function require_admin(
    string $login_page = '../login.php'
): void {
    require_role('admin', $login_page);
}


// Get dashboard according to role
function auth_dashboard(string $role): string
{
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'staff' => 'staff/dashboard.php',
        'user'  => 'listings.php',
        default => 'login.php'
    };
}

// Redirect user to appropriate dashboard
function redirect_by_role(string $prefix = ''): void
{
    $user = current_user();

    $destination = $user
        ? auth_dashboard($user['role'])
        : 'login.php';

    header('Location: ' . $prefix . $destination);
    exit;
}


// Log out securely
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