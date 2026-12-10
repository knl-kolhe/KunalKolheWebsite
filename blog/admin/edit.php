<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$id = isset($_GET['id']) ? (string) $_GET['id'] : '';
$existing = $id !== '' ? post_by_id($id) : null;

if ($id !== '' && $existing === null) {
    http_response_code(404);
    admin_header('Post not found');
    ?>
    <div class="blog-card">
        <p>That post does not exist.</p>
        <p class="mb-0"><a href="<?= e(admin_url('index.php')) ?>">Back to the dashboard</a></p>
    </div>
    <?php
    admin_footer();
    exit;
}

$form = [
    'title' => (string) ($existing['title'] ?? ''),
    'slug' => (string) ($existing['slug'] ?? ''),
    'excerpt' => (string) ($existing['excerpt'] ?? ''),
    'content' => (string) ($existing['content'] ?? ''),
    'status' => (string) ($existing['status'] ?? 'draft'),
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();

    $form['title'] = trim((string) ($_POST['title'] ?? ''));
    $form['slug'] = trim((string) ($_POST['slug'] ?? ''));
    $form['excerpt'] = trim((string) ($_POST['excerpt'] ?? ''));
    $form['content'] = trim((string) ($_POST['content'] ?? ''));
    $form['status'] = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

    if ($form['title'] === '') {
        $errors[] = 'A title is required.';
    }
    if (strlen($form['title']) > 200) {
        $errors[] = 'The title must be 200 characters or fewer.';
    }
    if ($form['content'] === '') {
        $errors[] = 'Some content is required.';
    }
    if (strlen($form['excerpt']) > 500) {
        $errors[] = 'The excerpt must be 500 characters or fewer.';
    }

    if ($errors === []) {
        $posts = posts_all();
        $slug = unique_slug(
            $form['slug'] !== '' ? $form['slug'] : $form['title'],
            $posts,
            (string) ($existing['id'] ?? '')
        );
        $timestamp = now();

        if ($existing !== null) {
            $post = $existing;
            $post['title'] = $form['title'];
            $post['slug'] = $slug;
            $post['excerpt'] = $form['excerpt'];
            $post['content'] = $form['content'];
            $post['status'] = $form['status'];
            $post['updated_at'] = $timestamp;
            if ($form['status'] === 'published' && empty($post['published_at'])) {
                $post['published_at'] = $timestamp;
            }
        } else {
            $post = [
                'id' => bin2hex(random_bytes(8)),
                'title' => $form['title'],
                'slug' => $slug,
                'excerpt' => $form['excerpt'],
                'content' => $form['content'],
                'status' => $form['status'],
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
                'published_at' => $form['status'] === 'published' ? $timestamp : null,
            ];
        }

        save_post($post);
        flash('success', $existing !== null ? 'Post updated.' : 'Post created.');
        redirect(admin_url('index.php'));
    }
}

$formAction = admin_url('edit.php' . ($existing !== null ? '?id=' . rawurlencode((string) $existing['id']) : ''));

admin_header($existing !== null ? 'Edit post' : 'New post');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h3 text-theme mb-0"><?= $existing !== null ? 'Edit post' : 'New post' ?></h1>
    <a class="btn btn-outline-light btn-sm" href="<?= e(admin_url('index.php')) ?>">Back to dashboard</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="blog-card">
    <form method="post" action="<?= e($formAction) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="title">Title</label>
            <input class="form-control" id="title" name="title" maxlength="200" required value="<?= e($form['title']) ?>">
        </div>
        <div class="form-group">
            <label for="slug">Slug <span class="blog-meta">(optional; generated from the title)</span></label>
            <input class="form-control" id="slug" name="slug" maxlength="200" value="<?= e($form['slug']) ?>">
        </div>
        <div class="form-group">
            <label for="excerpt">Excerpt <span class="blog-meta">(optional; shown on the blog index)</span></label>
            <textarea class="form-control" id="excerpt" name="excerpt" rows="2" maxlength="500"><?= e($form['excerpt']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="content">Content <span class="blog-meta">(Markdown: headings, **bold**, *italic*, lists, links, `code`)</span></label>
            <textarea class="form-control" id="content" name="content" rows="18" required><?= e($form['content']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select class="form-control" id="status" name="status">
                <option value="draft" <?= $form['status'] !== 'published' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>>Published</option>
            </select>
        </div>
        <button class="btn btn-outline-light" type="submit"><?= $existing !== null ? 'Save changes' : 'Create post' ?></button>
    </form>
</div>

<?php if ($existing !== null): ?>
    <div class="blog-card">
        <h2 class="h6 text-theme">Danger zone</h2>
        <form method="post" action="<?= e(admin_url('action.php')) ?>" onsubmit="return confirm('Delete this post?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_post">
            <input type="hidden" name="id" value="<?= e((string) $existing['id']) ?>">
            <button class="btn btn-outline-danger btn-sm" type="submit">Delete this post</button>
        </form>
    </div>
<?php endif; ?>
<?php admin_footer(); ?>
