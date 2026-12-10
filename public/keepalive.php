<?php

declare(strict_types=1);

/**
 * Lightweight session keep-alive endpoint for active users.
 * Prevents unexpected session expiry and Render Free Tier spin-down while typing in forms.
 */

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/auth.php';

initSession();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_id'] <= 0) {
    http_response_code(401);
    exit;
}

http_response_code(204);
exit;
