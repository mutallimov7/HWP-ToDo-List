<?php
// Included at the top of every page
require_once __DIR__ . '/../config/db.inc.php';

// errors: shown on localhost, hidden (but logged) on the remote server
ini_set('display_errors', IS_LOCAL ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Asia/Baku');

// session cookie: not readable by JavaScript, not sent by other sites
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1'); // the server refuses session ids it did not create
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();

// load classes/ClassName.php the first time a class is used
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/functions.php';

// every page needs a login, except login.php and logout.php (they define PUBLIC_PAGE)
if (!defined('PUBLIC_PAGE') && empty($_SESSION['user'])) {
    redirect('login.php');
}
