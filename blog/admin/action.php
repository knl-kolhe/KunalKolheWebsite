<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
require_post();
verify_csrf();

$action = (string) ($_POST['action'] ?? '');
$id = (string) ($_POST['id'] ?? '');

switch ($action) {
    case 'logout':
        logout_admin();
        flash('success', 'You are logged out.');
        redirect(admin_url('login.php'));

    case 'delete_post':
        if ($id === '') {
            flash('error', 'Missing post id.');
            redirect(admin_url('index.php'));
        }
        delete_post_data($id);
        flash('success', 'Post deleted.');
        redirect(admin_url('index.php'));

    default:
        http_response_code(400);
        exit('Unknown action.');
}
