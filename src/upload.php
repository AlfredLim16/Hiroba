<?php

declare(strict_types=1);

/**
 * Hiroba Image Upload Validation, GD Re-encoding, and EXIF Stripping Module
 * Guarantees zero malware execution, strips GPS geolocation coordinates,
 * and maintains strict 2MB and dimension bounds.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Normalize and validate a relative upload path (e.g., "avatars/abc123.png").
 */
function normalizeUploadRelativePath(string $path): ?string
{
    $clean = str_replace('\\', '/', trim($path));
    $clean = ltrim($clean, '/');
    if (str_starts_with($clean, 'uploads/')) {
        $clean = substr($clean, 8);
    }

    if ($clean === '' || str_contains($clean, '..')) {
        return null;
    }

    if (!preg_match('/^[a-zA-Z0-9_\/-]+\.(jpg|jpeg|png|webp)$/i', $clean)) {
        return null;
    }

    return $clean;
}

/**
 * Ensure the uploaded_files BLOB mirror table exists (safe runtime guard).
 */
function ensureUploadedFilesTable(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS uploaded_files (
            relative_path VARCHAR(255) NOT NULL PRIMARY KEY,
            mime_type VARCHAR(50) NOT NULL,
            file_data MEDIUMBLOB NOT NULL,
            file_size INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ');
    $ensured = true;
}

/**
 * Mirror a saved image file into the database BLOB table for persistence across redeploys.
 */
function mirrorUploadToDb(string $relativePath, string $mimeType, string $fullFilePath): void
{
    $cleanRel = normalizeUploadRelativePath($relativePath);
    if ($cleanRel === null || !is_file($fullFilePath)) {
        return;
    }

    $bytes = @file_get_contents($fullFilePath);
    if ($bytes === false) {
        return;
    }

    try {
        $pdo = getDbConnection();
        ensureUploadedFilesTable($pdo);

        $stmt = $pdo->prepare('
            INSERT INTO uploaded_files (relative_path, mime_type, file_data, file_size)
            VALUES (:path, :mime, :data, :size)
            ON DUPLICATE KEY UPDATE
                mime_type = VALUES(mime_type),
                file_data = VALUES(file_data),
                file_size = VALUES(file_size),
                updated_at = NOW()
        ');
        $stmt->bindValue(':path', $cleanRel, PDO::PARAM_STR);
        $stmt->bindValue(':mime', $mimeType, PDO::PARAM_STR);
        $stmt->bindValue(':data', $bytes, PDO::PARAM_LOB);
        $stmt->bindValue(':size', strlen($bytes), PDO::PARAM_INT);
        $stmt->execute();
    } catch (Throwable $e) {
        error_log('[Hiroba Upload Mirror] Failed to mirror upload to DB: ' . $e->getMessage());
    }
}

/**
 * Restore a missing upload file from the database BLOB mirror back to local disk.
 *
 * @return array{mime_type: string, file_data: string, file_size: int, full_path: string}|null
 */
function restoreUploadFromDb(string $relativePath): ?array
{
    $cleanRel = normalizeUploadRelativePath($relativePath);
    if ($cleanRel === null) {
        return null;
    }

    try {
        $pdo = getDbConnection();
        ensureUploadedFilesTable($pdo);

        $stmt = $pdo->prepare('
            SELECT mime_type, file_data, file_size
            FROM uploaded_files
            WHERE relative_path = :path
            LIMIT 1
        ');
        $stmt->execute([':path' => $cleanRel]);
        $row = $stmt->fetch();

        if (!$row || !isset($row['file_data'])) {
            return null;
        }

        $data = is_resource($row['file_data']) ? (string)stream_get_contents($row['file_data']) : (string)$row['file_data'];
        $fullPath = UPLOAD_PATH . '/' . $cleanRel;
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if (is_dir($dir) && is_writable($dir)) {
            @file_put_contents($fullPath, $data, LOCK_EX);
            @chmod($fullPath, 0644);
        }

        return [
            'mime_type' => (string)$row['mime_type'],
            'file_data' => $data,
            'file_size' => strlen($data),
            'full_path' => $fullPath
        ];
    } catch (Throwable $e) {
        error_log('[Hiroba Upload Restore] Failed to restore upload from DB: ' . $e->getMessage());
        return null;
    }
}

/**
 * Check whether an uploaded asset exists either on local disk or in the database BLOB mirror.
 */
function uploadExists(?string $webPath): bool
{
    if ($webPath === null || trim($webPath) === '') {
        return false;
    }

    $trimmed = ltrim(str_replace('\\', '/', trim($webPath)), '/');
    if (is_file(PUBLIC_PATH . '/' . $trimmed)) {
        return true;
    }

    if (!str_starts_with($trimmed, 'uploads/')) {
        return false;
    }

    $cleanRel = normalizeUploadRelativePath($trimmed);
    if ($cleanRel === null) {
        return false;
    }

    static $dbPresenceCache = [];
    if (array_key_exists($cleanRel, $dbPresenceCache)) {
        return $dbPresenceCache[$cleanRel];
    }

    try {
        $pdo = getDbConnection();
        ensureUploadedFilesTable($pdo);

        $stmt = $pdo->prepare('SELECT 1 FROM uploaded_files WHERE relative_path = :path LIMIT 1');
        $stmt->execute([':path' => $cleanRel]);
        $exists = (bool)$stmt->fetchColumn();
        $dbPresenceCache[$cleanRel] = $exists;
        return $exists;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Validate an uploaded image file against size, MIME type, and dimension rules.
 *
 * @param array<string, mixed> $file Element from $_FILES array
 * @return array{valid: bool, mime?: string, width?: int, height?: int, error?: string}
 */
function validateImageUpload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['valid' => false, 'error' => 'Invalid file upload parameters.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['valid' => false, 'error' => 'The uploaded file exceeds the 2 MB size limit.'];
        case UPLOAD_ERR_NO_FILE:
            return ['valid' => false, 'error' => 'No file was selected for upload.'];
        default:
            return ['valid' => false, 'error' => 'An unexpected file transfer error occurred.'];
    }

    if ((int)$file['size'] > MAX_UPLOAD_SIZE) {
        return ['valid' => false, 'error' => 'File size must not exceed 2 MB.'];
    }

    $tmpPath = (string)$file['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        return ['valid' => false, 'error' => 'Unauthorized upload source detected.'];
    }

    // Inspect actual image byte headers
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false) {
        return ['valid' => false, 'error' => 'The uploaded file is not a valid image.'];
    }

    $width = $imageInfo[0];
    $height = $imageInfo[1];
    $mimeType = $imageInfo['mime'];

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['valid' => false, 'error' => 'Only JPEG, PNG, and WebP images are permitted.'];
    }

    if ($width > 4000 || $height > 4000) {
        return ['valid' => false, 'error' => 'Image dimensions must not exceed 4000×4000 pixels.'];
    }

    if ($width < 50 || $height < 50) {
        return ['valid' => false, 'error' => 'Image dimensions are too small (minimum 50×50 pixels).'];
    }

    return [
        'valid' => true,
        'mime' => $mimeType,
        'width' => $width,
        'height' => $height
    ];
}

/**
 * Re-rasterize image via GD memory buffer to purge EXIF/GPS metadata and save to uploads.
 *
 * @param array<string, mixed> $file
 * @param string $subDirectory (e.g., 'avatars', 'ids', 'services')
 * @param int $maxDimension Maximum width/height bounding box (default 1200px)
 * @return array{success: bool, path?: string, error?: string}
 */
function processAndSaveImage(array $file, string $subDirectory = '', int $maxDimension = 1200): array
{
    $validation = validateImageUpload($file);
    if (!$validation['valid']) {
        return [
            'success' => false,
            'error' => $validation['error'] ?? 'Image validation failed.'
        ];
    }

    $tmpPath = (string)$file['tmp_name'];
    $mimeType = (string)$validation['mime'];
    $origWidth = (int)$validation['width'];
    $origHeight = (int)$validation['height'];

    // Load source into GD memory
    $sourceImage = null;
    switch ($mimeType) {
        case 'image/jpeg':
            $sourceImage = @imagecreatefromjpeg($tmpPath);
            break;
        case 'image/png':
            $sourceImage = @imagecreatefrompng($tmpPath);
            break;
        case 'image/webp':
            $sourceImage = @imagecreatefromwebp($tmpPath);
            break;
    }

    if (!$sourceImage) {
        return [
            'success' => false,
            'error' => 'Unable to decode image data into memory.'
        ];
    }

    // Calculate proportional downscaling if exceeds max dimension
    $targetWidth = $origWidth;
    $targetHeight = $origHeight;

    if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
        if ($origWidth >= $origHeight) {
            $targetWidth = $maxDimension;
            $targetHeight = (int)round(($origHeight / $origWidth) * $maxDimension);
        } else {
            $targetHeight = $maxDimension;
            $targetWidth = (int)round(($origWidth / $origHeight) * $maxDimension);
        }
    }

    // Create fresh destination canvas (strips 100% of EXIF, GPS, and camera metadata)
    $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
    if (!$canvas) {
        imagedestroy($sourceImage);
        return [
            'success' => false,
            'error' => 'Failed to initialize graphics memory canvas.'
        ];
    }

    // Preserve transparency for PNG and WebP
    if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
    } else {
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);
    }

    // Copy resampled pixels
    imagecopyresampled(
        $canvas,
        $sourceImage,
        0,
        0,
        0,
        0,
        $targetWidth,
        $targetHeight,
        $origWidth,
        $origHeight
    );

    // Prepare target directory
    $cleanSub = trim($subDirectory, '/\\');
    $destDir = UPLOAD_PATH . ($cleanSub !== '' ? '/' . $cleanSub : '');

    if (!is_dir($destDir)) {
        if (!mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            imagedestroy($sourceImage);
            imagedestroy($canvas);
            return [
                'success' => false,
                'error' => 'Destination upload directory cannot be created.'
            ];
        }
    }

    // Generate non-enumerable cryptographic filename
    $ext = ($mimeType === 'image/png') ? 'png' : (($mimeType === 'image/webp') ? 'webp' : 'jpg');
    $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetFilePath = $destDir . '/' . $fileName;

    // Save newly synthesized image from memory to disk
    $saved = false;
    if ($ext === 'png') {
        $saved = imagepng($canvas, $targetFilePath, 8);
    } elseif ($ext === 'webp') {
        $saved = imagewebp($canvas, $targetFilePath, 88);
    } else {
        $saved = imagejpeg($canvas, $targetFilePath, 88);
    }

    // Free memory handles
    imagedestroy($sourceImage);
    imagedestroy($canvas);

    if (!$saved || !file_exists($targetFilePath)) {
        return [
            'success' => false,
            'error' => 'Failed to write processed image file to storage.'
        ];
    }

    @chmod($targetFilePath, 0644);

    $relativeStoragePath = ($cleanSub !== '' ? $cleanSub . '/' : '') . $fileName;

    // Mirror processed image bytes into database BLOB storage for ephemeral hosts (e.g., Render)
    mirrorUploadToDb($relativeStoragePath, $mimeType, $targetFilePath);

    return [
        'success' => true,
        'path' => $relativeStoragePath
    ];
}

/**
 * Remove an uploaded image from storage while preventing directory traversal attacks.
 */
function deleteUploadedImage(string $relativePath): bool
{
    $cleanRel = normalizeUploadRelativePath($relativePath);
    if ($cleanRel === null) {
        return false;
    }

    $deleted = false;
    $fullPath = UPLOAD_PATH . '/' . $cleanRel;
    if (file_exists($fullPath) && is_file($fullPath)) {
        $deleted = @unlink($fullPath);
    }

    try {
        $pdo = getDbConnection();
        ensureUploadedFilesTable($pdo);
        $stmt = $pdo->prepare('DELETE FROM uploaded_files WHERE relative_path = :path');
        $stmt->execute([':path' => $cleanRel]);
        if ($stmt->rowCount() > 0) {
            $deleted = true;
        }
    } catch (Throwable $e) {
        error_log('[Hiroba Upload Delete] Failed to delete mirrored upload from DB: ' . $e->getMessage());
    }

    return $deleted;
}

/**
 * Compatibility wrapper returning web-accessible 'uploads/...' path and 'message' key.
 *
 * @param array<string, mixed> $file
 * @param string $subDirectory
 * @param int $maxDimension
 * @return array{success: bool, path?: string, message?: string}
 */
function processImageUpload(array $file, string $subDirectory = '', int $maxDimension = 1200): array
{
    $result = processAndSaveImage($file, $subDirectory, $maxDimension);

    if (!$result['success']) {
        return [
            'success' => false,
            'message' => $result['error'] ?? 'Image upload failed.'
        ];
    }

    return [
        'success' => true,
        'path' => 'uploads/' . ltrim((string)$result['path'], '/')
    ];
}
