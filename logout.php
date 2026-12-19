<?php
// Sign out (POST only, with the CSRF token)
define('PUBLIC_PAGE', true);
require __DIR__ . '/includes/bootstrap.php';
require_post();

$_SESSION = [];                 // forget the user, the filters, the token...
session_regenerate_id(true);
flash('success', 'You are signed out.');
redirect('login.php');
