<?php
/*
 * Copy this file to config/db.php and set your local MySQL credentials.
 * config/db.php is intentionally ignored by Git so passwords are never committed.
 */
$host = '127.0.0.1';
$port = '3306';
$dbname = 'campus_lost_found';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check config/db.php and confirm MySQL is running.');
}
