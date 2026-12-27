<?php
declare(strict_types=1);
use App\Core\Auth;
$currentUser = Auth::user();
$flashMessages = pull_flash();
$resolvedTitle = !empty($pageTitleOverride)
    ? (string)$pageTitleOverride
    : (!empty($title) ? $title . ' — ' . config('app_name') : (string)config('app_name'));
$resolvedDesc = (string)($metaDescription ?? lang('home_meta_description'));
$resolvedRobots = (string)($robotsMeta ?? '');
$resolvedCanonical = (string)($canonicalUrl ?? '');
?>
<!DOCTYPE html>
<html lang="<?= e(lang('_html_lang', 'ru')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($resolvedTitle) ?></title>
    <meta name="description" content="<?= e($resolvedDesc) ?>">
    <?php if ($resolvedRobots !== ''): ?>
        <meta name="robots" content="<?= e($resolvedRobots) ?>">
    <?php endif; ?>
    <?php if ($resolvedCanonical !== ''): ?>
        <link rel="canonical" href="<?= e($resolvedCanonical) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($resolvedTitle) ?>">
    <meta property="og:description" content="<?= e($resolvedDesc) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/">
            <i class="bi bi-box-seam text-success me-1"></i><?= e(config('app_name')) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="/"><?= e(lang('home')) ?></a></li>
                <li class="nav-item"><a class="nav-link" href="/servers"><?= e(lang('servers_catalog')) ?></a></li>
                <?php if ($currentUser): ?>
                    <li class="nav-item"><a class="nav-link" href="/submit"><?= e(lang('submit_server')) ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="/premium"><?= e(lang('purchase_highlight')) ?></a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($currentUser): ?>
                    <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= e(lang('admin')) ?></a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/admin/tags"><?= e(lang('seo_tags_management')) ?></a></li>
                                <li><a class="dropdown-item" href="/admin/payments"><?= e(lang('payments_management')) ?></a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item"><span class="nav-link text-white-50"><?= e($currentUser['username']) ?></span></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="/logout"><?= e(lang('logout')) ?></a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="/login"><?= e(lang('login')) ?></a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm ms-lg-2 mt-1" href="/register"><?= e(lang('register')) ?></a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">
    <?php foreach ($flashMessages as $type => $msg): ?>
        <?php $bsType = $type === 'error' ? 'danger' : ($type === 'info' ? 'info' : 'success'); ?>
        <div class="alert alert-<?= e($bsType) ?> alert-dismissible fade show" role="alert">
            <?= e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="bg-dark text-white-50 py-3 mt-auto">
    <div class="container d-flex flex-wrap justify-content-between align-items-center small">
        <span>&copy; <?= gmdate('Y') ?> <?= e(config('app_name')) ?></span>
        <div class="d-flex gap-3">
            <a href="?language=ru" class="link-light text-decoration-none">Русский</a>
            <a href="?language=en" class="link-light text-decoration-none">English</a>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('click', (ev) => {
  const btn = ev.target.closest('.js-copy-ip');
  if (!btn) return;
  const addr = btn.getAttribute('data-address') || '';
  if (!addr || !navigator.clipboard) return;
  navigator.clipboard.writeText(addr).then(() => {
    const oldText = btn.textContent;
    btn.textContent = btn.getAttribute('data-copied') || 'OK';
    setTimeout(() => { btn.textContent = oldText; }, 1600);
  });
});
</script>
</body>
</html>
