<?php
define('PUBLIC_PAGE', true);
require __DIR__ . '/includes/bootstrap.php';

// already signed in
if (!empty($_SESSION['user'])) {
    redirect('index.php');
}

$username = 'demo';   // the demo account is filled in, so one click is enough
$password = 'demo';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim(str_param($_POST['username'] ?? null));
    $password = str_param($_POST['password'] ?? null);

    $user = User::authenticate($username, $password);
    if ($user !== null) {
        session_regenerate_id(true);   // new session id after the login (against session fixation)
        $_SESSION['user'] = ['id' => $user->id, 'name' => $user->username];
        flash('success', 'Welcome, ' . $user->username . '!');
        redirect('index.php');
    }
    $error = 'Wrong username or password.';
}

$pageTitle = 'Sign in';
$authPage  = true;
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <section class="auth-card" aria-labelledby="login-title">
        <div class="auth-brand">
            <span class="brand-mark" aria-hidden="true">✓</span>
            <span>Task Manager</span>
        </div>
        <h1 id="login-title">Sign in</h1>
        <p class="lead">Welcome back! Manage your tasks in one place.</p>

        <?php if ($error !== '') { ?>
            <div class="flash flash-error" role="alert"><span><?= h($error) ?></span></div>
        <?php } ?>

        <form method="post" class="auth-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= h($username) ?>"
                       autocomplete="username" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" value="<?= h($password) ?>"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block" autofocus>Sign in</button>
        </form>

        <p class="demo-hint">Demo account: <strong>demo</strong> / <strong>demo</strong> (already filled in).</p>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
