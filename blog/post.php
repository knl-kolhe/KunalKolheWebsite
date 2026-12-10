<?php
require __DIR__ . '/includes/bootstrap.php';

$slug = isset($_GET['slug']) ? (string) $_GET['slug'] : '';
$post = $slug !== '' ? post_by_slug($slug) : null;
$isPublished = $post !== null && ($post['status'] ?? 'draft') === 'published';

if ($post === null || (!$isPublished && !is_admin())) {
    http_response_code(404);
    blog_header('Post not found');
    ?>
    <div class="blog-card">
        <h1 class="blog-post-title">Post not found</h1>
        <p>That post does not exist or is not published.</p>
        <p class="mb-0"><a href="<?= e(blog_url('')) ?>">Back to all posts</a></p>
    </div>
    <?php
    blog_footer();
    exit;
}

$title = (string) ($post['title'] ?? 'Untitled');
$postUrl = post_url($slug);
$contactReturn = $postUrl . '#contact';

blog_header($title);
?>
<article class="blog-card blog-post">
    <p class="blog-meta">
        <a href="<?= e(blog_url('')) ?>"><i class="fa fa-arrow-left"></i> All posts</a>
        <span class="blog-meta-sep">·</span> <?= e(format_date((string) ($post['published_at'] ?? $post['created_at'] ?? ''))) ?>
        <?php if (!$isPublished): ?>
            <span class="blog-meta-sep">·</span> <span class="badge badge-warning">Draft preview</span>
        <?php endif; ?>
    </p>
    <h1 class="blog-post-title"><?= e($title) ?></h1>
    <div class="blog-content"><?= render_markdown((string) ($post['content'] ?? '')) ?></div>
</article>

<?php if ($isPublished): ?>
    <div class="blog-card blog-share">
        <button type="button" class="btn btn-outline-light btn-sm" data-share-url="<?= e(absolute_url($postUrl)) ?>" data-share-title="<?= e($title) ?>">
            <i class="fa fa-link"></i> Share this post
        </button>
        <span class="blog-meta" data-share-status role="status" aria-live="polite"></span>
    </div>

    <?php require __DIR__ . '/includes/contact-form.php'; ?>
<?php else: ?>
    <div class="blog-card">
        <p class="mb-0">This is a draft preview. Sharing and the contact form appear once the post is published.</p>
    </div>
<?php endif; ?>
<?php blog_footer(); ?>
