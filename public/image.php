<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/claim-access.php';

header('X-Content-Type-Options: nosniff');

$filename = $_GET['file'] ?? '';

// Validate the filename
if (!is_string($filename)) {
    http_response_code(400);
    exit('Invalid image.');
}

// Approved demonstration photographs
$demoImages = [
    'backpack.jpeg',
    'earbuds.jpeg',
    'id.jpeg',
    'keys.jpeg',
    'phone.jpeg',
    'wallet.jpeg',
    'demo-overdue-umbrella.jpeg',
    'demo-overdue-bottle.jpeg',
    'demo-overdue-glasses.jpeg',
    'demo-overdue-notebook.jpeg'
];

// Determine the image location
if (in_array($filename, $demoImages, true)) {
    $baseDirectory = __DIR__ . '/assets/images';
    $databasePath = 'assets/images/' . $filename;

} elseif (
    preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)
) {
    $baseDirectory = __DIR__ . '/../uploads/items';
    $databasePath = 'uploads/items/' . $filename;

} else {
    http_response_code(400);
    exit('Invalid image.');
}

// Verify the current user's account and permissions
$viewer = current_user();
$userId = 0;
$isStaff = false;

if ($viewer) {
    try {
        $actor = claim_actor(
            $pdo,
            (int) $viewer['user_id']
        );

        $userId = (int) $actor['user_id'];

        $isStaff = in_array(
            $actor['role_name'],
            ['staff', 'admin'],
            true
        );

    } catch (DomainException $e) {
        // Treat inactive or invalid accounts as guests
        $userId = 0;
        $isStaff = false;
    }
}

// Release session lock before serving the image
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// Verify that the viewer may access this photograph
$sql = "SELECT 1
        FROM items i
        WHERE i.image_path = ?
          AND (
              i.item_status = 'active'
              OR ? = 1
              OR i.user_id = ?
              OR (
                  i.item_type = 'found'
                  AND i.item_status IN ('claimed', 'returned')
                  AND EXISTS (
                      SELECT 1
                      FROM claims c
                      WHERE c.item_id = i.item_id
                        AND c.claimant_id = ?
                        AND c.claim_status = 'approved'
                  )
              )
          )
        LIMIT 1";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $databasePath,
    $isStaff ? 1 : 0,
    $userId,
    $userId
]);

// Hide missing and unauthorized images
if (!$stmt->fetchColumn()) {
    http_response_code(404);
    exit('Image not found.');
}

// Resolve the actual file location
$directory = realpath($baseDirectory);
$path = realpath($baseDirectory . '/' . $filename);

// Prevent directory traversal
if (
    !$directory ||
    !$path ||
    !str_starts_with($path, $directory . DIRECTORY_SEPARATOR) ||
    !is_file($path) ||
    !is_readable($path)
) {
    http_response_code(404);
    exit('Image not found.');
}

// Verify the actual file type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path);

$allowedTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

if (!in_array($mime, $allowedTypes, true)) {
    http_response_code(415);
    exit('Unsupported image.');
}

// Prevent cached photographs from bypassing authorization
header('Content-Type: ' . $mime);
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

readfile($path);
exit;