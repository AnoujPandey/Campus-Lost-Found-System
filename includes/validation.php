<?php
declare(strict_types=1);

// Common Form Validation Functions

// Validate account ID
function validate_account_id(string $accountId): bool
{
    return strlen($accountId) >= 3
        && strlen($accountId) <= 30
        && preg_match('/^[A-Za-z0-9_-]+$/D', $accountId) === 1;
}

// Validate full name
function validate_full_name(string $fullName): bool
{
    return mb_strlen($fullName) >= 2
        && mb_strlen($fullName) <= 100;
}

// Validate email address
function validate_email(string $email): bool
{
    return strlen($email) <= 150
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate optional phone number
function validate_phone(string $phone): bool
{
    return $phone === '' || mb_strlen($phone) <= 30;
}

//  Validate password
function validate_password(string $password): bool
{
    return strlen($password) >= 8
        && strlen($password) <= 72
        && !str_contains($password, "\0")
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

// Validate password confirmation
function validate_confirm_password(
    string $password,
    string $confirmPassword
): bool {
    return $password === $confirmPassword;
}

//  Validate login identifier
function validate_login_identifier(string $identifier): bool
{
    return validate_account_id($identifier)
        || validate_email($identifier);
}
?>