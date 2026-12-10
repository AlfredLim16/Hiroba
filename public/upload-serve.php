<?php

declare(strict_types=1);

/**
 * Hiroba Persistent Upload Server & Auto-Restore Endpoint
 * Serves uploaded images from local disk when present, or restores them from the
 * Aiven database BLOB mirror (`uploaded_files`) after Render Free Tier disk resets.
 */

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/upload.php';

$requestedFile = (string)($_GET['file'] ?? '');
$cleanRel = normalizeUploadRelativePath($requestedFile);

if ($cleanRel === null) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Invalid file path.';
    exit;
}

$fullPath = UPLOAD_PATH . '/' . $cleanRel;

$mimeByExt = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];

// 1. Fast path: Serve directly if already cached on local disk
if (is_file($fullPath) && is_readable($fullPath)) {
    $ext = strtolower((string)pathinfo($fullPath, PATHINFO_EXTENSION));
    $mime = $mimeByExt[$ext] ?? 'application/octet-stream';
    $size = filesize($fullPath);

    header('Content-Type: ' . $mime);
    if ($size !== false) {
        header('Content-Length: ' . $size);
    }
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=31536000, immutable');
    readfile($fullPath);
    exit;
}

// 2. Auto-restore path: Fetch from database BLOB mirror and re-cache on disk
$restored = restoreUploadFromDb($cleanRel);
if ($restored === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Image not found.';
    exit;
}

$mime = $restored['mime_type'] !== '' ? $restored['mime_type'] : 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . $restored['file_size']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
echo $restored['file_data'];
exit;
