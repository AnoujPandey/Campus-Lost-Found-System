<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Start a secure session
function csrf_start_session(): void
{
    start_auth_session();
}

// Generate or retrieve CSRF token
function csrf_token(): string
{
    csrf_start_session();

    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }
    return $_SESSION['csrf_token'];
}

//  Verify submitted CSRF token
function verify_csrf_token($token): bool
{
    csrf_start_session();

    if (!is_string($token) || $token === '') {
        return false;
    }

    if (empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}

// Generate hidden CSRF form field
function csrf_field(): string
{
    $token = htmlspecialchars(
        csrf_token(),
        ENT_QUOTES,
        'UTF-8'
    );

    return '<input type="hidden" name="csrf_token" value="'
        . $token . '">';
}

// Regenerate CSRF token
function regenerate_csrf_token(): void
{
    csrf_start_session();

    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );
}

// Require a valid POST request
function require_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        http_response_code(405);
        exit('Method not allowed.');
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {

        http_response_code(403);
        exit('Invalid CSRF token.');
    }
}