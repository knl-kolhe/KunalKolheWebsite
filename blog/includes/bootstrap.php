<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

const DATA_DIR = __DIR__ . '/../data';

if (BLOG_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('kunal_blog');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BLOG_BASE . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/layout.php';

set_exception_handler(function (Throwable $error): void {
    error_log('[blog] ' . $error->getMessage());
    http_response_code(500);
    $message = BLOG_DEBUG ? $error->getMessage() : 'Something went wrong. Please try again later.';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Blog error</title></head>';
    echo '<body style="font-family:Verdana,sans-serif;padding:2rem;background:#111;color:#eee">';
    echo '<h1>Blog error</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a style="color:#afdfc9" href="' . htmlspecialchars(blog_url(''), ENT_QUOTES, 'UTF-8') . '">Back to the blog</a></p>';
    echo '</body></html>';
});
