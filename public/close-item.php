<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../models/Item.php';
require_login('login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400); exit('Invalid request.');
}
$id = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || !(new Item($pdo))->closeOwned((int)$id, (int)current_user()['user_id'])) {
    http_response_code(403); exit('You cannot close this item.');
}
header('Location: listings.php?closed=1'); exit;
