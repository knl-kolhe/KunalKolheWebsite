<?php
require __DIR__ . '/includes/bootstrap.php';

$posts = posts_published();
$contactReturn = blog_url('') . '#contact';

blog_header('Blog');
?>
<header class="blog-hero text-center">
    <h1 class="text-theme"><?= e(BLOG_TITLE) ?></h1>
    <p class="blog-tagline"><?= e(BLOG_TAGLINE) ?></p>
    <div class="blog-share justify-content-center mt-3">
        <button type="button" class="btn btn-outline-light btn-sm" data-share-url="<?= e(absolute_url(blog_url(''))) ?>" data-share-title="<?= e(BLOG_TITLE) ?>">
            <i class="fa fa-link"></i> Share this blog
        </button>
        <span class="blog-meta" data-share-status role="status" aria-live="polite"></span>
    </div>
</header>

<?php if ($posts === []): ?>
    <div class="blog-card text-center">
        <p class="mb-2">No posts yet.</p>
        <?php if (is_admin()): ?>
            <a class="btn btn-outline-light btn-sm" href="<?= e(admin_url('edit.php')) ?>">Write the first post</a>
        <?php else: ?>
            <p class="blog-meta mb-0">Check back soon.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php foreach ($posts as $post): ?>
        <?php
        $slug = (string) ($post['slug'] ?? '');
        $title = (string) ($post['title'] ?? 'Untitled');
        $date = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
        $body = (string) (($post['excerpt'] ?? '') !== '' ? $post['excerpt'] : ($post['content'] ?? ''));
        ?>
        <article class="blog-card">
            <h2 class="blog-title"><a href="<?= e(post_url($slug)) ?>"><?= e($title) ?></a></h2>
            <p class="blog-meta"><?= e(format_date($date)) ?></p>
            <p class="blog-excerpt"><?= e(excerpt($body)) ?></p>
            <a class="btn btn-outline-light btn-sm" href="<?= e(post_url($slug)) ?>">Read more <i class="fa fa-arrow-right"></i></a>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/contact-form.php'; ?>
<?php blog_footer(); ?>
