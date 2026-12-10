<?php
declare(strict_types=1);

function layout_head(string $title, bool $noindex = false, string $pageClass = ''): void
{
    ?>
<!DOCTYPE html>
<html lang="en"<?= $pageClass !== '' ? ' class="' . e($pageClass) . '"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · <?= e(SITE_NAME) ?></title>
    <?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php else: ?>
    <meta name="description" content="<?= e(BLOG_TAGLINE) ?>">
    <?php endif; ?>
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(site_url('logo/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(site_url('logo/favicon-32x32.png')) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(site_url('logo/favicon-16x16.png')) ?>">
    <link rel="manifest" href="<?= e(site_url('manifest.webmanifest')) ?>">
    <link rel="mask-icon" href="<?= e(site_url('logo/safari-pinned-tab.svg')) ?>" color="#5bbad5">
    <meta name="msapplication-TileColor" content="#da532c">
    <meta name="msapplication-config" content="<?= e(site_url('logo/browserconfig.xml')) ?>">
    <meta name="theme-color" content="#ffffff">
    <link rel="stylesheet" href="<?= e(site_url('css/stylesheet.css')) ?>">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="<?= e(blog_url('style.css')) ?>">
</head>
<body<?= $pageClass !== '' ? ' class="' . e($pageClass) . '"' : '' ?>>
    <?php
}

function layout_scripts(bool $includeNavbar = false): void
{
    ?>
    <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.0/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/js/bootstrap.min.js"></script>
    <script src="<?= e(blog_url('blog.js')) ?>"></script>
    <?php if ($includeNavbar): ?>
    <script src="<?= e(site_url('js/navbar.js')) ?>"></script>
    <?php endif; ?>
</body>
</html>
    <?php
}

function blog_header(string $title): void
{
    layout_head($title, false, 'blog-public');
    ?>
<nav class="navbar navbar-expand-md navbar-dark fixed-top py-3">
    <div class="container">
        <a class="navbar-brand text-uppercase font-weight-bold" href="<?= e(site_url('index.html')) ?>"><?= e(SITE_NAME) ?></a>
        <button type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation" class="navbar-toggler navbar-toggler-right"><i class="fa fa-bars" style="color: #ffffff;"></i></button>
        <div id="navbarSupportedContent" class="collapse navbar-collapse">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item"><a class="nav-link text-uppercase" href="<?= e(site_url('index.html')) ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link text-uppercase" href="<?= e(site_url('resume.html')) ?>">Resume</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-uppercase" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        Projects
                    </a>
                    <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <a class="dropdown-item" href="http://ijaecs.iraj.in/paper_detail.php?paper_id=16297">Simplifying Online Transaction Resarch Paper</a>
                        <a class="dropdown-item" href="https://www.ijresm.com/Vol.2_2019/Vol2_Iss4_April19/IJRESM_V2_I4_132.pdf">OCR to reach credit/debit card from camera</a>
                    </div>
                </li>
                <li class="nav-item"><a class="nav-link text-uppercase" href="https://www.github.com/knl-kolhe" target="_blank" rel="noopener">GitHub</a></li>
                <li class="nav-item active font-weight-bold"><a class="nav-link text-uppercase" href="<?= e(blog_url('')) ?>">Blog</a></li>
                <li class="nav-item"><a class="nav-link text-uppercase" href="https://www.linkedin.com/in/kunal-kolhe-2560b3176/" target="_blank" rel="noopener">LinkedIn</a></li>
                <li class="nav-item"><a class="nav-link text-uppercase" href="mailto:knl.kolhe@gmail.com" target="_blank">Email</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="blog-main container">
    <?php render_flashes(); ?>
    <?php
}

function blog_footer(): void
{
    ?>
</main>
<footer class="page-footer font-small blue" style="background-color: #000;">
    <div class="footer-copyright text-center text-theme py-3">Website Design by
        <a href="<?= e(site_url('index.html')) ?>"><?= e(SITE_NAME) ?></a>
        <?php if (is_admin()): ?> · <a href="<?= e(admin_url('index.php')) ?>">Admin</a><?php endif; ?>
    </div>
</footer>
    <?php
    layout_scripts(true);
}

function auth_header(string $title): void
{
    layout_head($title, true);
    ?>
<main class="blog-main container auth-main">
    <div class="text-center mb-4">
        <a class="navbar-brand text-uppercase font-weight-bold" href="<?= e(site_url('index.html')) ?>"><?= e(SITE_NAME) ?></a>
        <div class="blog-meta">Blog admin</div>
    </div>
    <?php render_flashes(); ?>
    <?php
}

function auth_footer(): void
{
    ?>
</main>
    <?php
    layout_scripts();
}

function admin_header(string $title): void
{
    layout_head($title, true);
    ?>
<nav class="navbar navbar-expand-md navbar-dark fixed-top py-3 blog-navbar">
    <div class="container">
        <a class="navbar-brand text-uppercase font-weight-bold" href="<?= e(admin_url('index.php')) ?>">Blog admin</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav ml-auto">
                <li class="nav-item"><a class="nav-link text-uppercase" href="<?= e(admin_url('index.php')) ?>">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link text-uppercase" href="<?= e(admin_url('edit.php')) ?>">New post</a></li>
                <li class="nav-item"><a class="nav-link text-uppercase" href="<?= e(blog_url('')) ?>">View blog</a></li>
                <li class="nav-item">
                    <form method="post" action="<?= e(admin_url('action.php')) ?>" class="form-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="btn btn-link nav-link text-uppercase">Log out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main class="blog-main container admin-main">
    <?php render_flashes(); ?>
    <?php
}

function admin_footer(): void
{
    ?>
</main>
    <?php
    layout_scripts();
}
