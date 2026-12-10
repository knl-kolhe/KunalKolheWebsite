<?php
if (!defined('BLOG_BASE')) {
    http_response_code(403);
    exit('Forbidden.');
}

$contactReturn = $contactReturn ?? (blog_url('') . '#contact');
$oldContact = $_SESSION['old_contact'] ?? [];
if (!is_array($oldContact)) {
    $oldContact = [];
}
unset($_SESSION['old_contact']);
?>
<section class="blog-card" id="contact">
    <h2 class="h4 text-theme">Contact</h2>
    <p class="blog-meta">
        Have a question or want to say hello? Send a message to
        <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>.
    </p>

    <?php render_contact_flashes(); ?>

    <form method="post" action="<?= e(blog_url('contact.php')) ?>" class="blog-form">
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="<?= e($contactReturn) ?>">
        <div class="form-group">
            <label for="contact-name">Name</label>
            <input class="form-control" id="contact-name" name="name" maxlength="60" required value="<?= e((string) ($oldContact['name'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="contact-email">Email</label>
            <input class="form-control" id="contact-email" name="email" type="email" maxlength="120" required value="<?= e((string) ($oldContact['email'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="contact-message">Message</label>
            <textarea class="form-control" id="contact-message" name="message" rows="6" maxlength="3000" required><?= e((string) ($oldContact['message'] ?? '')) ?></textarea>
        </div>
        <div class="blog-honeypot" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <button type="submit" class="btn btn-outline-light">Send message</button>
    </form>
</section>
