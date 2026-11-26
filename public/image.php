<?php

declare(strict_types=1);

$filename = $_GET['file'] ?? '';

if (!is_string($filename)) {
    http_response_code(400);
    exit('Invalid image.');
}

// Approved original demonstration images
$demoImages = [
    'backpack.jpeg',
    'earbuds.jpeg',
    'keys.jpeg',
    'phone.jpeg'
];

// Determine the correct image directory
if (in_array($filename, $demoImages, true)) {

    $baseDirectory = __DIR__ . '/assets/images';

} elseif (preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {

    $baseDirectory = __DIR__ . '/../uploads/items';

} else {

    http_response_code(400);
    exit('Invalid image.');
}

// Resolve the directory and file paths
$directory = realpath($baseDirectory);
$path = realpath($baseDirectory . '/' . $filename);

// Prevent invalid paths and directory traversal
if (
    !$directory ||
    !$path ||
    !str_starts_with($path, $directory . DIRECTORY_SEPARATOR) ||
    !is_file($path)
) {
    http_response_code(404);
    exit('Image not found.');
}

// Verify actual image format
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

// Serve the image
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');

readfile($path);
exit;