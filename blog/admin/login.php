<?php
require __DIR__ . '/../includes/bootstrap.php';

require_guest();

if (!admin_exists()) {
    flash('info', 'Create an admin account first.');
    redirect(admin_url('setup.php'));
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $ipHash = client_ip_hash();
    $remaining = login_attempts_remaining($ipHash);
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($remaining <= 0) {
        $error = 'Too many attempts. Try again in ' . LOGIN_WINDOW_MINUTES . ' minutes.';
    } elseif (admin_verify($username, $password)) {
        clear_login_failures($ipHash);
        login_admin($username);
        flash('success', 'Welcome back.');
        redirect(admin_url('index.php'));
    } else {
        record_login_failure($ipHash);
        $error = 'Wrong username or password.';
    }
}

auth_header('Admin login');
?>
<div class="auth-card">
    <h1 class="h3 text-theme">Blog admin</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input class="form-control" id="username" name="username" required autocomplete="username" value="<?= e((string) ($_POST['username'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-outline-light" type="submit">Log in</button>
    </form>

    <p class="blog-meta mt-3 mb-0"><a href="<?= e(blog_url('')) ?>">Back to the blog</a></p>
</div>
<?php auth_footer(); ?>
