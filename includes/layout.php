<?php

declare(strict_types=1);

function layout_header(string $title, string $active = ''): void
{
    $appName = env('APP_NAME', 'Bhatti Export Documents');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="<?= asset_url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= e(base_url('index.php')) ?>"><?= e($appName) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item">
                    <a class="btn btn-sm btn-light text-primary d-inline-flex align-items-center gap-1 my-1 my-lg-0 fw-semibold shadow-sm" href="<?= e(base_url('priceCalculator/index.php')) ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="16" y1="14" x2="16" y2="14.01"/><line x1="12" y1="14" x2="12" y2="14.01"/><line x1="8" y1="14" x2="8" y2="14.01"/><line x1="16" y1="18" x2="16" y2="18.01"/><line x1="12" y1="18" x2="12" y2="18.01"/><line x1="8" y1="18" x2="8" y2="18.01"/></svg>
                        Calculator
                    </a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-sm btn-light text-primary d-inline-flex align-items-center gap-1 my-1 my-lg-0 fw-semibold shadow-sm" href="<?= e(base_url('quotationMaker/index.html')) ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                        Quotation Maker
                    </a>
                </li>
                <?php if (App\Auth::check()): ?>
                    <li class="nav-item"><span class="nav-link small opacity-75"><?= e(App\Auth::userName() ?: App\Auth::userEmail()) ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(base_url('settings.php')) ?>">Settings</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(base_url('logout.php')) ?>">Logout</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php
    $success = flash('success');
    $error = flash('error');
    if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif;
    if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif;
}

function layout_footer(bool $withSuggest = false): void
{
    ?>
</main>
<footer class="text-center text-muted small py-4 border-top">
    &copy; <?= date('Y') ?> Bhatti Export Documents
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="<?= asset_url('assets/js/app.js') ?>"></script>
<?php if ($withSuggest): ?>
<script>
window.SUGGEST_ACCOUNT_ID = <?= (int) ($_SESSION['account_id'] ?? 0) ?>;
window.SUGGEST_API = <?= json_encode(base_url('api/suggestions.php')) ?>;
</script>
<?php endif; ?>
</body>
</html>
    <?php
}
