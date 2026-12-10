<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();

$posts = posts_all();
$publishedCount = count(array_filter(
    $posts,
    fn(array $post): bool => ($post['status'] ?? 'draft') === 'published'
));
$draftCount = count($posts) - $publishedCount;

admin_header('Dashboard');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h3 text-theme mb-0">Dashboard</h1>
    <a class="btn btn-outline-light btn-sm" href="<?= e(admin_url('edit.php')) ?>"><i class="fa fa-plus"></i> New post</a>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="blog-card stat-card">
            <div class="stat-number"><?= count($posts) ?></div>
            <div>Posts</div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="blog-card stat-card">
            <div class="stat-number"><?= $publishedCount ?></div>
            <div>Published</div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="blog-card stat-card">
            <div class="stat-number"><?= $draftCount ?></div>
            <div>Drafts</div>
        </div>
    </div>
</div>

<div class="blog-card">
    <h2 class="h5 text-theme">Posts</h2>
    <?php if ($posts === []): ?>
        <p class="mb-0">No posts yet. <a href="<?= e(admin_url('edit.php')) ?>">Write the first one</a>.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark table-sm admin-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                        <?php $postId = (string) ($post['id'] ?? ''); ?>
                        <tr>
                            <td>
                                <a href="<?= e(post_url((string) ($post['slug'] ?? ''))) ?>"><?= e((string) ($post['title'] ?? 'Untitled')) ?></a>
                            </td>
                            <td>
                                <span class="badge <?= ($post['status'] ?? '') === 'published' ? 'badge-success' : 'badge-secondary' ?>">
                                    <?= e((string) ($post['status'] ?? 'draft')) ?>
                                </span>
                            </td>
                            <td><?= e(format_date((string) ($post['created_at'] ?? ''))) ?></td>
                            <td class="admin-actions">
                                <a class="btn btn-outline-light btn-sm" href="<?= e(admin_url('edit.php?id=' . rawurlencode($postId))) ?>">Edit</a>
                                <form method="post" action="<?= e(admin_url('action.php')) ?>" class="d-inline" onsubmit="return confirm('Delete this post?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_post">
                                    <input type="hidden" name="id" value="<?= e($postId) ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="blog-card">
    <h2 class="h5 text-theme">Contact messages</h2>
    <p class="mb-0">Messages from the blog contact form are emailed directly to <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>.</p>
</div>
<?php admin_footer(); ?>
