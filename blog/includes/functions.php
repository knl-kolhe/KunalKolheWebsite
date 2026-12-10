<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function blog_url(string $path = ''): string
{
    return BLOG_BASE . ($path === '' ? '/' : '/' . ltrim($path, '/'));
}

function site_url(string $path = ''): string
{
    $root = preg_replace('#/blog$#', '', BLOG_BASE);
    if (!is_string($root)) {
        $root = '';
    }
    return $root . '/' . ltrim($path, '/');
}

function post_url(string $slug): string
{
    return blog_url('post.php?slug=' . rawurlencode($slug));
}

function admin_url(string $path = ''): string
{
    return blog_url('admin/' . ltrim($path, '/'));
}

function absolute_url(string $path): string
{
    $scheme = is_https() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'kunalkolhe.com';
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
        $host = 'kunalkolhe.com';
    }
    return $scheme . '://' . $host . $path;
}

function redirect(string $url): void
{
    header('Location: ' . $url, true, 302);
    exit;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function now(): string
{
    return date('c');
}

function format_date(string $date): string
{
    $timestamp = strtotime($date);
    return $timestamp ? date('F j, Y', $timestamp) : '';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

function render_flashes(): void
{
    foreach (flashes() as $item) {
        $type = $item['type'] ?? 'info';
        $class = $type === 'success' ? 'alert-success' : ($type === 'error' ? 'alert-danger' : 'alert-info');
        echo '<div class="alert ' . $class . ' blog-alert">' . e((string) ($item['message'] ?? '')) . '</div>';
    }
}

function contact_flash(string $type, string $message): void
{
    $_SESSION['contact_flash'][] = ['type' => $type, 'message' => $message];
}

function contact_flashes(): array
{
    $items = $_SESSION['contact_flash'] ?? [];
    unset($_SESSION['contact_flash']);
    return is_array($items) ? $items : [];
}

function render_contact_flashes(): void
{
    foreach (contact_flashes() as $item) {
        $type = $item['type'] ?? 'info';
        $class = $type === 'success' ? 'alert-success' : ($type === 'error' ? 'alert-danger' : 'alert-info');
        echo '<div class="alert ' . $class . ' blog-alert">' . e((string) ($item['message'] ?? '')) . '</div>';
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Your session expired. Please go back and try again.');
    }
}

function same_origin_request(): bool
{
    $source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    if ($source === '') {
        return true;
    }
    $sourceHost = parse_url($source, PHP_URL_HOST);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $host = preg_replace('/:\d+$/', '', $host);
    return is_string($sourceHost) && is_string($host) && strcasecmp($sourceHost, $host) === 0;
}

function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'post-' . time();
}

function unique_slug(string $base, array $posts, string $excludeId = ''): string
{
    $slug = slugify($base);
    $candidate = $slug;
    $suffix = 2;

    while (true) {
        $taken = false;
        foreach ($posts as $post) {
            if (($post['id'] ?? '') !== $excludeId && ($post['slug'] ?? '') === $candidate) {
                $taken = true;
                break;
            }
        }
        if (!$taken) {
            return $candidate;
        }
        $candidate = $slug . '-' . $suffix++;
    }
}

function text_length(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    return strlen($text);
}

function str_limit(string $text, int $limit): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $limit, 'UTF-8');
    }
    return substr($text, 0, $limit);
}

function plain_text(string $markdown): string
{
    $text = preg_replace('/```.*?```/s', ' ', $markdown) ?? $markdown;
    $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', $text) ?? $text;
    $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $text) ?? $text;
    $text = preg_replace('/[#>*_`~\-]+/', ' ', $text) ?? $text;
    $text = preg_replace('/\s+/', ' ', $text) ?? $text;
    return trim($text);
}

function excerpt(string $markdown, int $length = 220): string
{
    $text = plain_text($markdown);
    if (text_length($text) <= $length) {
        return $text;
    }
    return rtrim(str_limit($text, $length)) . '…';
}

function client_ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return hash('sha256', (string) $ip);
}

function safe_contact_return(string $value): string
{
    $default = blog_url('') . '#contact';
    if ($value === '') {
        return $default;
    }
    if (strpos($value, BLOG_BASE . '/') !== 0) {
        return $default;
    }
    if (strpos($value, '..') !== false || strpos($value, '\\') !== false) {
        return $default;
    }
    if (strpos($value, "\n") !== false || strpos($value, "\r") !== false) {
        return $default;
    }
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $value)) {
        return $default;
    }
    return $value;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
}
