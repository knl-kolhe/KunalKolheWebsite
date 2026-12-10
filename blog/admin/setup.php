<?php
require __DIR__ . '/../includes/bootstrap.php';

if (admin_exists()) {
    flash('info', 'The blog is already set up.');
    redirect(admin_url('login.php'));
}

require_guest();

$keyError = '';
$error = '';
$key = setup_key_get();

if ($key === null) {
    try {
        setup_key_create();
    } catch (Throwable $exception) {
        $keyError = 'Could not create the setup key. Check that blog/data exists and is writable.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $submittedKey = trim((string) ($_POST['setup_key'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($keyError !== '') {
        $error = $keyError;
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $username)) {
        $error = 'Username must be 3-32 characters using letters, numbers, or underscores.';
    } elseif (strlen($password) < 10) {
        $error = 'Password must be at least 10 characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'The passwords do not match.';
    } else {
        $currentKey = setup_key_get();
        if ($currentKey === null || !hash_equals($currentKey, $submittedKey)) {
            $error = 'That setup key is not correct. Open blog/data/setup-key.php to read it.';
        } else {
            try {
                admin_create($username, $password);
                setup_key_delete();
                login_admin($username);
                flash('success', 'Admin account created. You are now logged in.');
                redirect(admin_url('index.php'));
            } catch (Throwable $exception) {
                $error = 'Could not create the admin account. Check that blog/data is writable.';
            }
        }
    }
}

auth_header('Set up the blog');
?>
<div class="auth-card">
    <h1 class="h3 text-theme">Set up the blog</h1>
    <p>Create your admin account. This page works only once.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($keyError !== ''): ?>
        <div class="alert alert-danger"><?= e($keyError) ?></div>
    <?php else: ?>
        <div class="alert alert-info">
            <p class="mb-1"><strong>Setup key file:</strong> <code>blog/data/setup-key.php</code></p>
            <p class="mb-0">Open that file in Hostinger File Manager and copy the key into the field below.</p>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="setup_key">Setup key</label>
                <input class="form-control" id="setup_key" name="setup_key" required autocomplete="off">
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input class="form-control" id="username" name="username" maxlength="32" required value="<?= e((string) ($_POST['username'] ?? 'admin')) ?>">
            </div>
            <div class="form-group">
                <label for="password">Password <span class="blog-meta">(10+ characters)</span></label>
                <input class="form-control" id="password" name="password" type="password" required autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="confirm">Confirm password</label>
                <input class="form-control" id="confirm" name="confirm" type="password" required autocomplete="new-password">
            </div>
            <button class="btn btn-outline-light" type="submit">Create admin account</button>
        </form>
    <?php endif; ?>

    <p class="blog-meta mt-3 mb-0">After setup this page disables itself. You can leave it in place; a Git deployment will restore it if deleted.</p>
</div>
<?php auth_footer(); ?>
