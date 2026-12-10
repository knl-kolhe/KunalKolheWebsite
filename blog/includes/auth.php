<?php
declare(strict_types=1);

function current_admin(): ?array
{
    $username = $_SESSION['admin_username'] ?? null;
    if (!is_string($username) || $username === '') {
        return null;
    }

    $admin = admin_get();
    if ($admin === null || !hash_equals((string) $admin['username'], $username)) {
        unset($_SESSION['admin_username']);
        return null;
    }

    return $admin;
}

function is_admin(): bool
{
    return current_admin() !== null;
}

function require_admin(): void
{
    if (is_admin()) {
        return;
    }

    flash('error', 'Please log in to manage the blog.');
    redirect(admin_url('login.php'));
}

function require_guest(): void
{
    if (is_admin()) {
        redirect(admin_url('index.php'));
    }
}

function login_admin(string $username): void
{
    session_regenerate_id(true);
    $_SESSION['admin_username'] = $username;
    unset($_SESSION['csrf']);
}

function logout_admin(): void
{
    unset($_SESSION['admin_username']);
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
}
