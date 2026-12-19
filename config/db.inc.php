<?php
// Database settings: one block for localhost, one for Alwaysdata.
// Local = PHP built-in server (php -S) or a server on this machine.
// (not based on the Host header, which the visitor can choose)
define('IS_LOCAL', PHP_SAPI === 'cli-server'
    || in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true));

if (IS_LOCAL) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'pw_user');
    define('DB_PASS', 'XXXXX');
    define('DB_NAME', 'hwp_todo');
} else {
    define('DB_HOST', 'mysql-eldar.alwaysdata.net');
    define('DB_USER', 'eldar_pw');
    define('DB_PASS', 'XXXXX');
    define('DB_NAME', 'eldar_todo');
}
