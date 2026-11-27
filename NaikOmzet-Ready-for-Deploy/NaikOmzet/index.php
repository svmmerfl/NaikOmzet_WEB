<?php

/**
 * Root entry point for Laragon / Apache when DocumentRoot points to project root.
 * Forwards execution to Laravel's public/index.php front controller.
 */

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'
);

// Serve existing static files from public/ directly when using PHP built-in server
if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri) && is_file(__DIR__.'/public'.$uri)) {
    return false;
}

require_once __DIR__.'/public/index.php';
