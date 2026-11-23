<?php
// CSRF Protection Functions

// Start a session if one is not already active
function csrf_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Generate or retrieve the CSRF token
function csrf_token(): string
{
    csrf_start_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Validate a submitted CSRF token
function verify_csrf_token($token): bool
{
    csrf_start_session();

    if (!is_string($token)) {
        return false;
    }

    if (empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

// Generate a hidden CSRF form field
function csrf_field(): string
{
    $token = htmlspecialchars(
        csrf_token(),
        ENT_QUOTES,
        'UTF-8'
    );

    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}