<?php
declare(strict_types=1);

// Secure Logout
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// Start secure session
start_auth_session();

//Verify POST request and CSRF token
require_csrf();

//Destroy authentication session
logout_user();

// Redirect to login page
header('Location: login.php?logged_out=1');
exit;
