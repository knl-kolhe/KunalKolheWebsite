<?php
declare(strict_types=1);

/**
 * Flat-file data storage.
 *
 * Data is written as small PHP files containing base64-encoded JSON:
 *   <?php return base64_decode('...');
 *
 * This keeps the data directory from exposing raw JSON even if the web
 * server ignores .htaccess: requesting one of these files executes PHP and
 * produces no output.
 */

function data_file(string $name): string
{
    $allowed = ['posts', 'admin', 'setup-key', 'login-attempts', 'contact-attempts'];
    if (!in_array($name, $allowed, true)) {
        throw new InvalidArgumentException('Unknown data store: ' . $name);
    }
    return DATA_DIR . '/' . $name . '.php';
}

function ensure_data_dir(): void
{
    if (!is_dir(DATA_DIR)) {
        @mkdir(DATA_DIR, 0755, true);
    }
    if (!is_dir(DATA_DIR)) {
        throw new RuntimeException('Blog data directory is missing and could not be created: ' . DATA_DIR);
    }
    if (!is_writable(DATA_DIR)) {
        throw new RuntimeException('Blog data directory is not writable: ' . DATA_DIR);
    }

    $htaccess = DATA_DIR . '/.htaccess';
    if (!is_file($htaccess)) {
        $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n";
        @file_put_contents($htaccess, $rules);
    }
}

function store_read(string $name, array $default = []): array
{
    $file = data_file($name);
    if (!is_file($file)) {
        return $default;
    }

    $source = file_get_contents($file);
    if ($source === false) {
        return $default;
    }

    if (!preg_match('~base64_decode\(\'([A-Za-z0-9+/=]+)\'\)~', $source, $matches)) {
        return $default;
    }

    $json = base64_decode($matches[1], true);
    if ($json === false) {
        return $default;
    }

    $data = json_decode($json, true);
    return is_array($data) ? $data : $default;
}

function store_write(string $name, array $data): void
{
    ensure_data_dir();

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('Could not encode blog data.');
    }

    $contents = "<?php return base64_decode('" . base64_encode($json) . "');\n";
    $file = data_file($name);
    $tmp = $file . '.tmp.' . bin2hex(random_bytes(6));

    if (file_put_contents($tmp, $contents, LOCK_EX) === false) {
        throw new RuntimeException('Could not write blog data.');
    }
    @chmod($tmp, 0644);

    if (!rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Could not save blog data.');
    }
}

function store_update(string $name, callable $mutator, array $default = []): array
{
    ensure_data_dir();

    $lockPath = DATA_DIR . '/.' . $name . '.lock';
    $lock = fopen($lockPath, 'c');
    if ($lock === false) {
        throw new RuntimeException('Could not open the blog data lock.');
    }
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        throw new RuntimeException('Could not lock the blog data.');
    }

    try {
        $data = store_read($name, $default);
        $data = $mutator($data);
        store_write($name, $data);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    return $data;
}

/* -------------------------------------------------------------------------
 * Posts
 * ---------------------------------------------------------------------- */

function posts_all(): array
{
    $posts = store_read('posts', []);
    usort($posts, function (array $a, array $b): int {
        return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
    });
    return $posts;
}

function posts_published(): array
{
    $posts = array_values(array_filter(
        posts_all(),
        fn(array $post): bool => ($post['status'] ?? 'draft') === 'published'
    ));

    usort($posts, function (array $a, array $b): int {
        $aDate = (string) ($a['published_at'] ?? $a['created_at'] ?? '');
        $bDate = (string) ($b['published_at'] ?? $b['created_at'] ?? '');
        return strcmp($bDate, $aDate);
    });

    return $posts;
}

function post_by_id(string $id): ?array
{
    foreach (posts_all() as $post) {
        if (($post['id'] ?? '') === $id) {
            return $post;
        }
    }
    return null;
}

function post_by_slug(string $slug): ?array
{
    foreach (posts_all() as $post) {
        if (($post['slug'] ?? '') === $slug) {
            return $post;
        }
    }
    return null;
}

function save_post(array $post): void
{
    store_update('posts', function (array $posts) use ($post): array {
        foreach ($posts as $index => $existing) {
            if (($existing['id'] ?? '') === ($post['id'] ?? '')) {
                $posts[$index] = $post;
                return $posts;
            }
        }
        $posts[] = $post;
        return $posts;
    });
}

function delete_post_data(string $id): void
{
    store_update('posts', fn(array $posts): array => array_values(array_filter(
        $posts,
        fn(array $post): bool => ($post['id'] ?? '') !== $id
    )));
}

/* -------------------------------------------------------------------------
 * Admin account
 * ---------------------------------------------------------------------- */

function admin_get(): ?array
{
    $admin = store_read('admin', []);
    if (!isset($admin['username'], $admin['password_hash'])) {
        return null;
    }
    return $admin;
}

function admin_exists(): bool
{
    return admin_get() !== null;
}

function admin_create(string $username, string $password): void
{
    store_write('admin', [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'created_at' => now(),
    ]);
}

function admin_verify(string $username, string $password): bool
{
    $admin = admin_get();
    if ($admin === null) {
        return false;
    }
    return hash_equals((string) $admin['username'], $username)
        && password_verify($password, (string) $admin['password_hash']);
}

/* -------------------------------------------------------------------------
 * First-run setup key
 * ---------------------------------------------------------------------- */

function setup_key_file(): string
{
    return data_file('setup-key');
}

function setup_key_get(): ?string
{
    $file = setup_key_file();
    if (!is_file($file)) {
        return null;
    }
    $source = file_get_contents($file);
    if ($source === false) {
        return null;
    }
    if (!preg_match("~return '([a-f0-9]{32,})';~", $source, $matches)) {
        return null;
    }
    return $matches[1];
}

function setup_key_create(): string
{
    ensure_data_dir();

    $key = bin2hex(random_bytes(16));
    $file = setup_key_file();
    $tmp = $file . '.tmp.' . bin2hex(random_bytes(6));

    if (file_put_contents($tmp, "<?php return '" . $key . "';\n", LOCK_EX) === false) {
        throw new RuntimeException('Could not create the setup key.');
    }
    @chmod($tmp, 0644);

    if (!rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Could not save the setup key.');
    }

    return $key;
}

function setup_key_delete(): void
{
    @unlink(setup_key_file());
}

/* -------------------------------------------------------------------------
 * Login throttling
 * ---------------------------------------------------------------------- */

function login_attempts_for(string $ipHash): array
{
    $all = store_read('login-attempts', []);
    $times = $all[$ipHash] ?? [];
    if (!is_array($times)) {
        return [];
    }
    $cutoff = time() - (LOGIN_WINDOW_MINUTES * 60);
    return array_values(array_filter(
        $times,
        fn($timestamp): bool => is_int($timestamp) && $timestamp >= $cutoff
    ));
}

function login_attempts_remaining(string $ipHash): int
{
    return max(0, LOGIN_MAX_ATTEMPTS - count(login_attempts_for($ipHash)));
}

function record_login_failure(string $ipHash): void
{
    store_update('login-attempts', function (array $all) use ($ipHash): array {
        $cutoff = time() - (LOGIN_WINDOW_MINUTES * 60);
        foreach ($all as $key => $times) {
            if (!is_array($times)) {
                unset($all[$key]);
                continue;
            }
            $all[$key] = array_values(array_filter(
                $times,
                fn($timestamp): bool => is_int($timestamp) && $timestamp >= $cutoff
            ));
            if ($all[$key] === []) {
                unset($all[$key]);
            }
        }
        $all[$ipHash][] = time();
        return $all;
    });
}

function clear_login_failures(string $ipHash): void
{
    store_update('login-attempts', function (array $all) use ($ipHash): array {
        unset($all[$ipHash]);
        return $all;
    });
}

/* -------------------------------------------------------------------------
 * Contact form throttling
 * ---------------------------------------------------------------------- */

function contact_attempts_for(string $ipHash): array
{
    $all = store_read('contact-attempts', []);
    $times = $all[$ipHash] ?? [];
    if (!is_array($times)) {
        return [];
    }
    $cutoff = time() - (CONTACT_WINDOW_MINUTES * 60);
    return array_values(array_filter(
        $times,
        fn($timestamp): bool => is_int($timestamp) && $timestamp >= $cutoff
    ));
}

function contact_allowed(string $ipHash): bool
{
    return count(contact_attempts_for($ipHash)) < CONTACT_MAX_PER_WINDOW;
}

function record_contact_attempt(string $ipHash): void
{
    store_update('contact-attempts', function (array $all) use ($ipHash): array {
        $cutoff = time() - (CONTACT_WINDOW_MINUTES * 60);
        foreach ($all as $key => $times) {
            if (!is_array($times)) {
                unset($all[$key]);
                continue;
            }
            $all[$key] = array_values(array_filter(
                $times,
                fn($timestamp): bool => is_int($timestamp) && $timestamp >= $cutoff
            ));
            if ($all[$key] === []) {
                unset($all[$key]);
            }
        }
        $all[$ipHash][] = time();
        return $all;
    });
}
