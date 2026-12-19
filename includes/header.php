<?php
/** @var string $pageTitle  @var string $activePage */
$navItems = [
    'dashboard' => ['index.php', 'Dashboard'],
    'tasks'     => ['tasks.php', 'Tasks'],
    'new'       => ['task_form.php', 'New task'],
    'stats'     => ['stats.php', 'Statistics'],
    'settings'  => ['settings.php', 'Categories & tags'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Personal task manager - PHP and MySQL">
    <title><?= h($pageTitle) ?> · Task Manager</title>
    <script>document.documentElement.classList.add('js');</script>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23166088'/%3E%3Cpath d='M9 16.5l5 5 9-11' stroke='white' stroke-width='3.5' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= !empty($authPage) ? 'auth-page' : '' ?>">
<a class="skip-link" href="#main">Skip to main content</a>

<?php if (empty($authPage)) { ?>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">✓</span>
            <span>Task Manager</span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">
            <span class="nav-toggle-bar" aria-hidden="true"></span>
            <span class="visually-hidden">Menu</span>
        </button>
        <nav id="main-nav" class="main-nav" aria-label="Main">
            <ul>
                <?php foreach ($navItems as $key => [$url, $label]) { ?>
                    <li>
                        <a href="<?= $url ?>"<?= $key === $activePage ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
                    </li>
                <?php } ?>
                <li class="user-box">
                    <form method="post" action="logout.php">
                        <?= csrf_field() ?>
                        <span class="user-name"><?= h($_SESSION['user']['name'] ?? '') ?></span>
                        <button type="submit" class="btn-signout">Sign out</button>
                    </form>
                </li>
            </ul>
        </nav>
    </div>
</header>
<?php } ?>

<main id="main" class="container" tabindex="-1">
    <?php foreach (take_flashes() as $flash) { ?>
        <div class="flash flash-<?= h($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
            <span><?= h($flash['message']) ?></span>
            <button type="button" class="flash-close" aria-label="Close message">×</button>
        </div>
    <?php } ?>
